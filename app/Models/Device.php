<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'connected' => 'boolean',
            'ignition' => 'boolean',
            'offline_alerted' => 'boolean',
            'last_seen_at' => 'datetime',
            'last_connected_at' => 'datetime',
            'last_disconnected_at' => 'datetime',
            'config_checked_at' => 'datetime',
            'params' => 'array',
            'baseline' => 'array',
        ];
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function label(): string
    {
        return $this->name ?: ($this->plate ?: $this->imei);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gt(now()->subMinutes(config('fleetwatch.offline_after_minutes')));
    }

    public function speedLimit(): int
    {
        return $this->speed_limit ?: config('fleetwatch.overspeed_kmh');
    }

    /** Flat map of everything we watch: ['firmware' => ..., 'param.2004' => ...] */
    public function currentConfig(): array
    {
        $out = [];
        if ($this->firmware !== null) {
            $out['firmware'] = $this->firmware;
        }
        foreach ($this->params ?? [] as $id => $value) {
            $out["param.$id"] = (string) $value;
        }

        return $out;
    }

    /**
     * Differences between the approved baseline and what the device last reported.
     * Returns [key => ['expected' => x, 'actual' => y]]. Empty when there is no baseline.
     */
    public function configDiff(): array
    {
        if (empty($this->baseline)) {
            return [];
        }

        $current = $this->currentConfig();
        $diff = [];
        foreach ($this->baseline as $key => $expected) {
            if (array_key_exists($key, $current) && (string) $current[$key] !== (string) $expected) {
                $diff[$key] = ['expected' => $expected, 'actual' => $current[$key]];
            }
        }

        return $diff;
    }

    /** ok | changed | no_baseline | unchecked */
    public function configStatus(): string
    {
        if (empty($this->baseline)) {
            return $this->config_checked_at ? 'no_baseline' : 'unchecked';
        }

        return $this->configDiff() ? 'changed' : 'ok';
    }
}
