<?php

namespace App\Services;

use App\Models\Device;
use App\Teltonika\ResponseParser;
use Carbon\Carbon;

/**
 * Turns raw device events (connect, AVL records, command answers) into
 * dashboard state and alerts. Independent of sockets so it can be tested.
 */
class DeviceReporter
{
    public function __construct(private readonly AlertService $alerts) {}

    /** Device opened a connection and sent its IMEI. Null = reject. */
    public function connect(string $imei, string $ip): ?Device
    {
        $device = Device::where('imei', $imei)->first();

        if (! $device) {
            if (! config('fleetwatch.auto_register')) {
                $this->alerts->raise(
                    null, 'unknown_device', 'critical',
                    "Unregistered tracker $imei tried to connect from $ip. Possible swapped or cloned unit.",
                    ['ip' => $ip], 30, $imei,
                );

                return null;
            }
            $device = Device::create(['imei' => $imei]);
        }

        $device->update([
            'connected' => true,
            'last_ip' => $ip,
            'last_connected_at' => now(),
        ]);

        return $device;
    }

    public function disconnect(Device $device): void
    {
        $device->update(['connected' => false, 'last_disconnected_at' => now()]);
    }

    /** @param array<int, array> $records parsed AVL records */
    public function records(Device $device, array $records): void
    {
        if (! $records) {
            return;
        }

        usort($records, fn ($a, $b) => $a['timestamp_ms'] <=> $b['timestamp_ms']);
        $io = config('fleetwatch.io');
        $cooldown = config('fleetwatch.alert_cooldown_minutes');
        $limit = $device->speedLimit();
        $minVoltage = config('fleetwatch.min_external_voltage_mv');

        foreach ($records as $rec) {
            $when = Carbon::createFromTimestampMs($rec['timestamp_ms'])->setTimezone(config('app.timezone'));
            $at = $when->format('Y-m-d H:i:s');
            $data = ['recorded_at' => $at, 'lat' => $rec['lat'], 'lng' => $rec['lng']];
            $values = $rec['io'];

            if (($values[$io['unplug']] ?? 0) == 1
                || (isset($values[$io['external_voltage']]) && $values[$io['external_voltage']] < $minVoltage)) {
                $this->alerts->raise($device, 'power_unplugged', 'critical',
                    "Vehicle power cut / tracker unplugged (recorded $at).", $data, $cooldown);
            }

            if (($values[$io['gnss_jamming']] ?? 0) > 0) {
                $this->alerts->raise($device, 'gnss_jamming', 'critical',
                    "GNSS jamming detected (recorded $at).", $data, $cooldown);
            }

            $speed = max($rec['speed'], $values[$io['overspeed']] ?? 0);
            if ($speed > $limit) {
                $this->alerts->raise($device, 'overspeed', 'warning',
                    "Overspeed: $speed km/h (limit $limit km/h) at $at.", $data + ['speed' => $speed], $cooldown);
            }
        }

        $last = end($records);
        $values = $last['io'];
        $update = [
            'last_seen_at' => now(),
            'lat' => $last['lat'],
            'lng' => $last['lng'],
            'speed' => $last['speed'],
        ];
        if (isset($values[$io['ignition']])) {
            $update['ignition'] = (bool) $values[$io['ignition']];
        }
        if (isset($values[$io['external_voltage']])) {
            $update['external_voltage'] = $values[$io['external_voltage']];
        }
        if (isset($values[$io['battery_voltage']])) {
            $update['battery_voltage'] = $values[$io['battery_voltage']];
        }

        $wasOffline = $device->offline_alerted;
        if ($wasOffline) {
            $update['offline_alerted'] = false;
        }
        $device->update($update);

        if ($wasOffline) {
            $this->alerts->raise($device, 'device_online', 'info', 'Tracker is back online.');
        }
    }

    /** Text answer to a getver / getparam command. */
    public function commandResponse(Device $device, string $text): void
    {
        $parsed = ResponseParser::parse($text);

        $update = ['config_checked_at' => now()];
        if ($parsed['firmware'] !== null) {
            $update['firmware'] = $parsed['firmware'];
        }
        if ($parsed['params']) {
            $update['params'] = array_replace($device->params ?? [], $parsed['params']);
        }
        $device->update($update);

        // Only judge the settings this answer actually carried.
        $carried = array_map(fn ($id) => "param.$id", array_keys($parsed['params']));
        if ($parsed['firmware'] !== null) {
            $carried[] = 'firmware';
        }
        $diff = array_intersect_key($device->fresh()->configDiff(), array_flip($carried));
        if (! $diff) {
            return;
        }

        $lines = [];
        foreach ($diff as $key => $d) {
            $lines[] = "$key: expected \"{$d['expected']}\" but device reports \"{$d['actual']}\"";
        }
        $this->alerts->raise(
            $device,
            isset($diff['firmware']) ? 'firmware_changed' : 'config_changed',
            'critical',
            'Configuration differs from approved baseline - '.implode('; ', $lines),
            ['diff' => $diff],
        );
    }

    /** Raise an alert for every device that has gone quiet. Returns how many were flagged. */
    public function checkOffline(): int
    {
        $threshold = config('fleetwatch.offline_after_minutes');
        $flagged = 0;

        Device::whereNotNull('last_seen_at')
            ->where('offline_alerted', false)
            ->where('last_seen_at', '<', now()->subMinutes($threshold))
            ->each(function (Device $device) use (&$flagged) {
                $device->update(['offline_alerted' => true]);
                $this->alerts->raise(
                    $device, 'device_offline', 'critical',
                    'No data since '.$device->last_seen_at->format('Y-m-d H:i:s')
                    .'. Possible power cut, SIM removed, reflash/server change or no coverage.',
                );
                $flagged++;
            });

        return $flagged;
    }
}
