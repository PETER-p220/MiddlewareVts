<?php

namespace App\Services;

use App\Models\Device;
use App\Teltonika\Avl;
use Throwable;

/**
 * Single-process, non-blocking TCP server for Teltonika trackers.
 *
 * Flow per connection:
 *  1. device sends IMEI  -> we answer 0x01 (accept) / 0x00 (reject)
 *  2. device sends AVL packets -> we answer with the number of records accepted
 *  3. after the first packet and then periodically, we send Codec 12 probe commands
 *     (getver / getparam ...) and compare the answers against the approved baseline.
 */
class TrackerServer
{
    /** @var resource|null */
    private $server = null;

    /** @var array<int, array> */
    private array $sessions = [];

    private bool $stop = false;

    /** @var callable */
    private $log;

    public function __construct(private readonly DeviceReporter $reporter) {}

    public function stop(): void
    {
        $this->stop = true;
    }

    public function run(string $host, int $port, callable $log): void
    {
        $this->log = $log;
        $this->server = @stream_socket_server("tcp://$host:$port", $errno, $err);
        if (! $this->server) {
            throw new \RuntimeException("Cannot listen on $host:$port - $err ($errno)");
        }
        stream_set_blocking($this->server, false);
        ($this->log)("Listening on $host:$port");

        while (! $this->stop) {
            $read = [$this->server];
            foreach ($this->sessions as $s) {
                $read[] = $s['stream'];
            }
            $write = $except = null;

            if (@stream_select($read, $write, $except, 1) === false) {
                continue;
            }

            foreach ($read as $stream) {
                if ($stream === $this->server) {
                    $this->accept();
                } else {
                    $this->readFrom((int) $stream);
                }
            }

            $this->tick();
        }

        foreach (array_keys($this->sessions) as $id) {
            $this->close($id);
        }
        fclose($this->server);
    }

    private function accept(): void
    {
        $stream = @stream_socket_accept($this->server, 0, $peer);
        if (! $stream) {
            return;
        }
        stream_set_blocking($stream, false);
        $this->sessions[(int) $stream] = [
            'stream' => $stream,
            'peer' => $peer,
            'ip' => explode(':', $peer)[0],
            'buffer' => '',
            'device' => null,
            'last_activity' => time(),
            'next_probe' => null,
        ];
        ($this->log)("Connection from $peer");
    }

    private function readFrom(int $id): void
    {
        $data = @fread($this->sessions[$id]['stream'], 65535);
        if ($data === '' || $data === false) {
            if (feof($this->sessions[$id]['stream'])) {
                $this->close($id);
            }

            return;
        }

        $this->sessions[$id]['buffer'] .= $data;
        $this->sessions[$id]['last_activity'] = time();

        try {
            $this->process($id);
        } catch (Throwable $e) {
            ($this->log)("Error from {$this->sessions[$id]['peer']}: {$e->getMessage()}");
            report($e);
            $this->close($id);
        }
    }

    private function process(int $id): void
    {
        while (isset($this->sessions[$id])) {
            $s = &$this->sessions[$id];
            $buf = $s['buffer'];

            if ($s['device'] === null) {
                // Handshake: 2-byte length + ASCII IMEI
                if (strlen($buf) < 2) {
                    return;
                }
                $len = unpack('n', $buf)[1];
                if ($len < 10 || $len > 20) {
                    $this->close($id); // not a tracker (scanner, browser, ...)

                    return;
                }
                if (strlen($buf) < 2 + $len) {
                    return;
                }
                $imei = substr($buf, 2, $len);
                $s['buffer'] = substr($buf, 2 + $len);

                $device = ctype_digit($imei) ? $this->reporter->connect($imei, $s['ip']) : null;
                if (! $device) {
                    $this->send($id, "\x00");
                    ($this->log)("Rejected $imei");
                    $this->close($id);

                    return;
                }
                $s['device'] = $device;
                $this->send($id, "\x01");
                ($this->log)("Accepted {$device->label()} ($imei)");

                continue;
            }

            // Data frame: 00000000 + length(4) + body + crc(4)
            if (strlen($buf) < 8) {
                return;
            }
            if (substr($buf, 0, 4) !== "\0\0\0\0") {
                $this->close($id);

                return;
            }
            $total = 8 + unpack('N', substr($buf, 4, 4))[1] + 4;
            if ($total > 1048576) {
                $this->close($id);

                return;
            }
            if (strlen($buf) < $total) {
                return;
            }

            $frame = substr($buf, 0, $total);
            $s['buffer'] = substr($buf, $total);
            $this->handleFrame($id, $frame);
        }
    }

    private function handleFrame(int $id, string $frame): void
    {
        $device = $this->sessions[$id]['device'];
        $packet = Avl::parse($frame); // throws on bad CRC -> no ACK -> device resends

        if ($packet['codec'] === Avl::CODEC_12) {
            foreach ($packet['responses'] as $resp) {
                if ($resp['type'] === 0x06) {
                    ($this->log)("{$device->label()} answered: ".trim($resp['text']));
                    $this->reporter->commandResponse($device, $resp['text']);
                    $device->refresh();
                }
            }

            return;
        }

        $this->reporter->records($device, $packet['records']);
        $this->send($id, pack('N', count($packet['records'])));
        ($this->log)("{$device->label()}: ".count($packet['records']).' record(s)');
        $device->refresh();

        if ($this->sessions[$id]['next_probe'] === null) {
            $this->probe($id);
        }
    }

    private function probe(int $id): void
    {
        $this->sessions[$id]['next_probe'] = time() + config('fleetwatch.probe_interval_minutes') * 60;
        foreach (config('fleetwatch.probe_commands') as $command) {
            $this->send($id, Avl::encodeCommand($command));
        }
    }

    private function tick(): void
    {
        $now = time();
        foreach ($this->sessions as $id => $s) {
            if ($now - $s['last_activity'] > config('fleetwatch.idle_timeout')) {
                ($this->log)("Idle timeout {$s['peer']}");
                $this->close($id);
            } elseif ($s['device'] && $s['next_probe'] !== null && $now >= $s['next_probe']) {
                $this->probe($id);
            }
        }
    }

    private function send(int $id, string $data): void
    {
        @fwrite($this->sessions[$id]['stream'], $data);
    }

    private function close(int $id): void
    {
        if (! isset($this->sessions[$id])) {
            return;
        }
        $device = $this->sessions[$id]['device'];
        if ($device instanceof Device) {
            $this->reporter->disconnect($device);
        }
        @fclose($this->sessions[$id]['stream']);
        unset($this->sessions[$id]);
    }
}
