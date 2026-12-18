<?php

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;

class TrackerBaseline extends Command
{
    protected $signature = 'tracker:baseline {imei? : Only this device (default: all devices that have no baseline yet)} {--force : Overwrite an existing baseline}';

    protected $description = 'Approve what devices currently report as their known-good configuration';

    public function handle(): int
    {
        $query = Device::query();
        if ($imei = $this->argument('imei')) {
            $query->where('imei', $imei);
        } elseif (! $this->option('force')) {
            $query->whereNull('baseline');
        }

        $count = 0;
        foreach ($query->get() as $device) {
            $config = $device->currentConfig();
            if (! $config) {
                $this->warn("{$device->label()}: no data from the configuration probe yet - skipped.");

                continue;
            }
            $device->update(['baseline' => $config]);
            $device->alerts()->whereIn('type', ['config_changed', 'firmware_changed'])
                ->whereNull('acknowledged_at')->update(['acknowledged_at' => now()]);
            $this->info("{$device->label()}: baseline approved (".count($config).' values).');
            $count++;
        }

        $this->line("$count device(s) updated.");

        return self::SUCCESS;
    }
}
