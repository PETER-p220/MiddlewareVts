<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\Device;
use Illuminate\Database\Seeder;

/** Realistic sample fleet for previewing the dashboard: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $base = ['firmware' => '04.00.00.Rev.13', 'params' => ['2004' => '41.59.57.137', '2005' => '12000']];
        $cfg = ['firmware' => '04.00.00.Rev.13', 'param.2004' => '41.59.57.137', 'param.2005' => '12000'];

        $fleet = [
            ['354002392421978', 'Scania R450', 'T123 ABC', now()->subSeconds(20), 62, true, 24100, 4100, $cfg, $base],
            ['354002392421979', 'Isuzu FRR', 'T456 DEF', now()->subSeconds(45), 0, false, 24300, 4120, $cfg, $base],
            ['354002392421980', 'Toyota Hilux', 'T789 GHI', now()->subMinutes(2), 94, true, 12600, 4090, $cfg, $base],
            ['354002392421981', 'Fuso Canter', 'T321 JKL', now()->subHours(3), 0, false, 0, 3900, $cfg, $base],
            ['354002392421982', 'Volvo FH16', 'T654 MNO', now()->subMinutes(1), 71, true, 24000, 0, null, $base],
            ['354002392421983', 'Hino 500', 'T987 PQR', now()->subSeconds(10), 48, true, 24200, 4110,
                $cfg, ['firmware' => '99.0.0.Rev.1', 'params' => ['2004' => 'other-server.test', '2005' => '12000']]],
            ['354002392421984', 'Mitsubishi L200', 'T111 STU', null, null, null, null, null, null, []],
        ];

        foreach ($fleet as [$imei, $name, $plate, $seen, $speed, $ign, $ext, $bat, $baseline, $reported]) {
            $d = Device::updateOrCreate(['imei' => $imei], [
                'name' => $name, 'plate' => $plate, 'last_seen_at' => $seen, 'speed' => $speed,
                'ignition' => $ign, 'external_voltage' => $ext, 'battery_voltage' => $bat,
                'firmware' => $reported['firmware'] ?? null, 'params' => $reported['params'] ?? null,
                'baseline' => $baseline, 'config_checked_at' => $seen, 'connected' => $seen && $seen->gt(now()->subMinutes(5)),
                'last_ip' => $seen ? '41.59.'.rand(10, 99).'.'.rand(10, 250) : null,
                'offline_alerted' => $seen && $seen->lt(now()->subMinutes(10)),
            ]);

            if ($name === 'Fuso Canter') {
                Alert::create(['device_id' => $d->id, 'type' => 'power_unplugged', 'severity' => 'critical',
                    'message' => 'Vehicle power cut / tracker unplugged (recorded '.now()->subHours(3)->format('Y-m-d H:i:s').').']);
                Alert::create(['device_id' => $d->id, 'type' => 'device_offline', 'severity' => 'critical',
                    'message' => 'No data since '.now()->subHours(3)->format('Y-m-d H:i:s').'. Possible power cut, SIM removed, reflash/server change or no coverage.']);
            }
            if ($name === 'Hino 500') {
                Alert::create(['device_id' => $d->id, 'type' => 'firmware_changed', 'severity' => 'critical',
                    'message' => 'Configuration differs from approved baseline - firmware: expected "04.00.00.Rev.13" but device reports "99.0.0.Rev.1"']);
                Alert::create(['device_id' => $d->id, 'type' => 'config_changed', 'severity' => 'critical',
                    'message' => 'Configuration differs from approved baseline - param.2004: expected "41.59.57.137" but device reports "other-server.test"']);
            }
            if ($name === 'Toyota Hilux') {
                Alert::create(['device_id' => $d->id, 'type' => 'overspeed', 'severity' => 'warning',
                    'message' => 'Overspeed: 94 km/h (limit 80 km/h) at '.now()->subMinutes(2)->format('Y-m-d H:i:s').'.']);
            }
        }

        Alert::firstOrCreate(['type' => 'unknown_device', 'imei' => '111111111111111'], [
            'severity' => 'critical',
            'message' => 'Unregistered tracker 111111111111111 tried to connect from 41.59.20.7. Possible swapped or cloned unit.',
        ]);
    }
}
