<?php

namespace App\Console\Commands;

use App\Services\TrackerServer;
use Illuminate\Console\Command;

class TrackerListen extends Command
{
    protected $signature = 'tracker:listen {--host= : Bind address} {--port= : TCP port}';

    protected $description = 'Run the TCP server that Teltonika trackers report to';

    public function handle(TrackerServer $server): int
    {
        $host = $this->option('host') ?: config('fleetwatch.listen_host');
        $port = (int) ($this->option('port') ?: config('fleetwatch.listen_port'));

        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, fn () => $server->stop());
            pcntl_signal(SIGINT, fn () => $server->stop());
        }

        $server->run($host, $port, fn (string $line) => $this->line('['.now()->format('H:i:s').'] '.$line));

        return self::SUCCESS;
    }
}
