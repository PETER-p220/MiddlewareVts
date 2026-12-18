<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $devices = Device::withCount(['alerts as open_alerts' => fn ($q) => $q->whereNull('acknowledged_at')])
            ->orderBy('name')->orderBy('imei')->get()
            // Problems first: attention needed, then offline, then healthy units.
            ->sortBy(fn (Device $d) => [
                ($d->open_alerts > 0 || $d->configStatus() === 'changed') ? 0 : 1,
                $d->isOnline() ? 1 : 0,
            ])->values();

        return view('dashboard', [
            'devices' => $devices,
            'online' => $devices->filter->isOnline()->count(),
            'alerts' => Alert::with('device')->whereNull('acknowledged_at')
                ->orderByRaw("case severity when 'critical' then 0 when 'warning' then 1 else 2 end")
                ->latest()->limit(50)->get(),
        ]);
    }

    public function show(Device $device): View
    {
        return view('device', [
            'device' => $device,
            'alerts' => $device->alerts()->latest()->limit(100)->get(),
        ]);
    }

    public function alerts(): View
    {
        return view('alerts', ['alerts' => Alert::with('device')->latest()->paginate(50)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'imei' => ['required', 'digits:15', 'unique:devices,imei'],
            'name' => ['nullable', 'string', 'max:100'],
            'plate' => ['nullable', 'string', 'max:30'],
            'speed_limit' => ['nullable', 'integer', 'between:20,250'],
        ]);
        Device::create($data);

        return back()->with('status', 'Device added.');
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $device->update($request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'plate' => ['nullable', 'string', 'max:30'],
            'speed_limit' => ['nullable', 'integer', 'between:20,250'],
        ]));

        return back()->with('status', 'Saved.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        $device->delete();

        return redirect()->route('dashboard')->with('status', 'Device removed.');
    }

    /** Approve what the device currently reports as the known-good configuration. */
    public function approveBaseline(Device $device): RedirectResponse
    {
        $config = $device->currentConfig();
        if (! $config) {
            return back()->withErrors('Nothing to approve yet: the device has not answered the configuration probe.');
        }

        $device->update(['baseline' => $config]);
        $device->alerts()->whereIn('type', ['config_changed', 'firmware_changed'])
            ->whereNull('acknowledged_at')->update(['acknowledged_at' => now()]);

        return back()->with('status', 'Current configuration approved as baseline.');
    }

    public function acknowledge(Alert $alert): RedirectResponse
    {
        $alert->update(['acknowledged_at' => now()]);

        return back();
    }

    public function acknowledgeAll(): RedirectResponse
    {
        Alert::whereNull('acknowledged_at')->update(['acknowledged_at' => now()]);

        return back();
    }
}
