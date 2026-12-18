<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Device;
use App\Services\DeviceReporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceReporterTest extends TestCase
{
    use RefreshDatabase;

    private function reporter(): DeviceReporter
    {
        return app(DeviceReporter::class);
    }

    private function rec(array $io = [], int $speed = 0): array
    {
        return [
            'timestamp_ms' => (int) (microtime(true) * 1000),
            'lat' => -6.79, 'lng' => 39.2, 'speed' => $speed, 'io' => $io,
        ];
    }

    public function test_unknown_imei_is_rejected_and_alerted(): void
    {
        $this->assertNull($this->reporter()->connect('999999999999999', '1.2.3.4'));
        $this->assertDatabaseHas('alerts', ['type' => 'unknown_device', 'imei' => '999999999999999']);
    }

    public function test_records_update_state_and_raise_tamper_alerts(): void
    {
        $device = Device::create(['imei' => '354002392421978', 'name' => 'Truck 1']);
        $this->assertNotNull($this->reporter()->connect($device->imei, '10.0.0.1'));

        $this->reporter()->records($device, [$this->rec([239 => 1, 66 => 24100, 67 => 4100], 50)]);
        $device->refresh();
        $this->assertTrue($device->isOnline());
        $this->assertTrue($device->ignition);
        $this->assertSame(24100, $device->external_voltage);
        $this->assertSame(0, Alert::count());

        $this->reporter()->records($device, [$this->rec([252 => 1, 66 => 0, 318 => 1], 120)]);
        $types = Alert::pluck('type')->sort()->values()->all();
        $this->assertSame(['gnss_jamming', 'overspeed', 'power_unplugged'], $types);
    }

    public function test_repeated_alerts_are_suppressed_by_cooldown(): void
    {
        $device = Device::create(['imei' => '354002392421978']);
        $this->reporter()->records($device, [$this->rec([], 150)]);
        $this->reporter()->records($device, [$this->rec([], 160)]);
        $this->assertSame(1, Alert::where('type', 'overspeed')->count());
    }

    public function test_offline_detection_and_recovery(): void
    {
        $device = Device::create(['imei' => '354002392421978']);
        $this->reporter()->records($device, [$this->rec()]);

        $this->travel(30)->minutes();
        $this->assertSame(1, $this->reporter()->checkOffline());
        $this->assertSame(0, $this->reporter()->checkOffline()); // not flagged twice
        $this->assertDatabaseHas('alerts', ['type' => 'device_offline', 'device_id' => $device->id]);

        $this->reporter()->records($device->fresh(), [$this->rec()]);
        $this->assertDatabaseHas('alerts', ['type' => 'device_online']);
        $this->assertTrue($device->fresh()->isOnline());
    }

    public function test_config_change_against_baseline_is_detected(): void
    {
        $device = Device::create(['imei' => '354002392421978']);
        $r = $this->reporter();

        $r->commandResponse($device, 'Ver:04.00.00.Rev.13 Hw:FMB130');
        $r->commandResponse($device->fresh(), 'Param ID:2004 Value:41.59.57.137 Param ID:2005 Value:12000');
        $device->refresh();
        $this->assertSame('no_baseline', $device->configStatus());

        $device->update(['baseline' => $device->currentConfig()]);
        $this->assertSame('ok', $device->fresh()->configStatus());
        $this->assertSame(0, Alert::count());

        // Someone repoints the server
        $r->commandResponse($device->fresh(), 'Param ID:2004 Value:evil.example.com');
        $this->assertSame('changed', $device->fresh()->configStatus());
        $alert = Alert::where('type', 'config_changed')->first();
        $this->assertNotNull($alert);
        $this->assertStringContainsString('evil.example.com', $alert->message);

        // Firmware swap
        $r->commandResponse($device->fresh(), 'Ver:99.0.0 Hw:FMB130');
        $this->assertDatabaseHas('alerts', ['type' => 'firmware_changed']);
    }
}
