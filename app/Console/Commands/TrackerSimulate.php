<?php

namespace App\Console\Commands;

use App\Teltonika\Avl;
use App\Teltonika\Reader;
use Illuminate\Console\Command;

class TrackerSimulate extends Command
{
    protected $signature = 'tracker:simulate
        {imei : 15-digit IMEI (must be registered in the dashboard)}
        {--host=127.0.0.1}
        {--port=}
        {--speed=0 : GPS speed km/h}
        {--unplug : Report an unplug event}
        {--jamming : Report GNSS jamming}
        {--firmware=04.00.00.Rev.13 : Firmware answered to getver}
        {--domain=41.59.57.137 : Server domain answered to getparam 2004}
        {--port-value=12000 : Server port answered to getparam 2005}';

    protected $description = 'Pretend to be an FMB130 (for testing the dashboard without hardware)';

    public function handle(): int
    {
        $port = (int) ($this->option('port') ?: config('fleetwatch.listen_port'));
        $sock = @stream_socket_client("tcp://{$this->option('host')}:$port", $e, $err, 5);
        if (! $sock) {
            $this->error("Cannot connect: $err");

            return self::FAILURE;
        }
        stream_set_timeout($sock, 3);

        $imei = $this->argument('imei');
        fwrite($sock, pack('n', strlen($imei)).$imei);
        if (fread($sock, 1) !== "\x01") {
            $this->error('Server rejected the IMEI.');

            return self::FAILURE;
        }
        $this->info('IMEI accepted.');

        $io = [239 => 1, 66 => $this->option('unplug') ? 0 : 24100, 67 => 4100];
        if ($this->option('unplug')) {
            $io[252] = 1;
        }
        if ($this->option('jamming')) {
            $io[318] = 2;
        }

        fwrite($sock, Avl::encodeCodec8([[
            'lat' => -6.7924, 'lng' => 39.2083,
            'speed' => (int) $this->option('speed'),
            'io' => $io,
        ]]));
        $ack = unpack('N', fread($sock, 4))[1] ?? 0;
        $this->info("Server acknowledged $ack record(s).");

        // Answer the probe commands the server sends after the first packet.
        $deadline = time() + 4;
        while (time() < $deadline) {
            $head = fread($sock, 8);
            if (strlen($head) < 8) {
                break;
            }
            $len = unpack('N', substr($head, 4, 4))[1];
            $rest = fread($sock, $len + 4);
            $parsed = Avl::parse($head.$rest);
            foreach ($parsed['responses'] as $cmd) {
                $text = trim($cmd['text']);
                $this->line("Server asked: $text");
                if (str_starts_with($text, 'getver')) {
                    $answer = 'Ver:'.$this->option('firmware').' GPS:AXN_5.1.7 Hw:FMB130 Mod:19';
                } elseif (str_starts_with($text, 'getparam')) {
                    $values = [
                        '2001' => 'internet', '2004' => $this->option('domain'),
                        '2005' => $this->option('port-value'), '2006' => '0',
                    ];
                    $ids = explode(';', trim(substr($text, 8)));
                    $answer = implode(' ', array_map(
                        fn ($id) => "Param ID:$id Value:".($values[$id] ?? ''), $ids
                    ));
                } else {
                    $answer = 'Unknown command';
                }
                fwrite($sock, Avl::encodeResponse($answer));
            }
        }

        fclose($sock);
        $this->info('Done.');

        return self::SUCCESS;
    }
}
