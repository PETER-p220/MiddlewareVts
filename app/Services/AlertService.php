<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Device;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AlertService
{
    /**
     * Create an alert and push it out.
     *
     * Duplicate suppression:
     *  - $cooldownMinutes given: skip if same device+type was raised within that window.
     *  - $cooldownMinutes null: skip if an unacknowledged alert with the same type and message exists.
     */
    public function raise(
        ?Device $device,
        string $type,
        string $severity,
        string $message,
        array $data = [],
        ?int $cooldownMinutes = null,
        ?string $imei = null,
    ): ?Alert {
        $imei ??= $device?->imei;

        $query = Alert::query()->where('type', $type);
        $device ? $query->where('device_id', $device->id) : $query->where('imei', $imei);

        if ($cooldownMinutes !== null) {
            $query->where('created_at', '>=', now()->subMinutes($cooldownMinutes));
        } else {
            $query->whereNull('acknowledged_at')->where('message', $message);
        }

        if ($query->exists()) {
            return null;
        }

        $alert = Alert::create([
            'device_id' => $device?->id,
            'imei' => $imei,
            'type' => $type,
            'severity' => $severity,
            'message' => $message,
            'data' => $data ?: null,
        ]);

        Log::channel('single')->warning("[ALERT:$severity] $type - ".($device?->label() ?? $imei).": $message");
        $this->notify($alert, $device);

        return $alert;
    }

    private function notify(Alert $alert, ?Device $device): void
    {
        $token = config('fleetwatch.telegram.token');
        $chat = config('fleetwatch.telegram.chat_id');
        if (! $token || ! $chat) {
            return;
        }

        $icon = ['critical' => '🚨', 'warning' => '⚠️', 'info' => 'ℹ️'][$alert->severity] ?? '';
        $text = "$icon ".strtoupper($alert->severity)." - {$alert->type}\n"
            .'Vehicle: '.($device?->label() ?? $alert->imei)."\n"
            .$alert->message;

        try {
            Http::timeout(4)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chat,
                'text' => $text,
            ]);
        } catch (Throwable $e) {
            Log::warning('Telegram notification failed: '.$e->getMessage());
        }
    }
}
