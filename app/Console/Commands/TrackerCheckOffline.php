<?php

namespace App\Console\Commands;

use App\Services\DeviceReporter;
use Illuminate\Console\Command;

class TrackerCheckOffline extends Command
{
    protected $signature = 'tracker:check-offline';

    protected $description = 'Raise an alert for trackers that stopped reporting';

    public function handle(DeviceReporter $reporter): int
    {
        $n = $reporter->checkOffline();
        $this->info("$n device(s) newly flagged offline.");

        return self::SUCCESS;
    }
}
