<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_lists_devices_and_alerts(): void
    {
        $d = Device::create(['imei' => '354002392421978', 'name' => 'Truck 1', 'last_seen_at' => now()]);
        Alert::create(['device_id' => $d->id, 'type' => 'power_unplugged', 'severity' => 'critical', 'message' => 'Cut!']);

        $this->get('/')->assertOk()->assertSee('Truck 1')->assertSee('Online')->assertSee('Cut!');
        $this->get('/devices/'.$d->id)->assertOk();
        $this->get('/alerts')->assertOk();
    }

    public function test_add_device_and_validation(): void
    {
        $this->post('/devices', ['imei' => '123', 'name' => 'x'])->assertSessionHasErrors('imei');
        $this->post('/devices', ['imei' => '354002392421978', 'name' => 'Truck 1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('devices', ['imei' => '354002392421978']);
    }

    public function test_approve_baseline_and_acknowledge(): void
    {
        $d = Device::create(['imei' => '354002392421978', 'firmware' => '1.0', 'params' => ['2004' => 'a.b']]);
        $a = Alert::create(['device_id' => $d->id, 'type' => 'config_changed', 'severity' => 'critical', 'message' => 'm']);

        $this->post("/devices/{$d->id}/baseline")->assertSessionHas('status');
        $this->assertSame(['firmware' => '1.0', 'param.2004' => 'a.b'], $d->fresh()->baseline);
        $this->assertNotNull($a->fresh()->acknowledged_at);
    }

    public function test_dashboard_requires_password_outside_local(): void
    {
        config(['fleetwatch.dashboard.password' => 'secret']);
        $this->get('/')->assertStatus(401);
        $this->withHeaders(['Authorization' => 'Basic '.base64_encode('admin:secret')])->get('/')->assertOk();
    }
}
