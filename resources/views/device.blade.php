@extends('layout', ['refresh' => 30])
@section('title', $device->label())
@section('subtitle')
    <a href="{{ route('dashboard') }}">← All devices</a> &nbsp;·&nbsp; IMEI <span class="mono">{{ $device->imei }}</span>
@endsection
@section('actions')
    @if($device->isOnline())<span class="badge dot green">Online</span>
    @elseif($device->last_seen_at)<span class="badge dot red">Offline</span>
    @else<span class="badge dot grey">Never seen</span>@endif
@endsection

@section('content')
@php $cfg = $device->configStatus(); $diff = $device->configDiff(); $current = $device->currentConfig(); @endphp

<div class="card">
    <div class="card-head"><h2>Live status</h2></div>
    <div class="card-body">
        <div class="facts">
            <div><div class="k">Last data</div><div class="v">{{ $device->last_seen_at?->diffForHumans() ?? 'Never' }}</div></div>
            <div><div class="k">Connection</div><div class="v">{{ $device->connected ? 'Connected now' : 'Not connected' }}</div></div>
            <div><div class="k">Last IP</div><div class="v mono">{{ $device->last_ip ?? '—' }}</div></div>
            <div><div class="k">Speed</div><div class="v num">{{ $device->speed !== null ? $device->speed.' km/h' : '—' }}</div></div>
            <div><div class="k">Vehicle power</div><div class="v num">{{ $device->external_voltage !== null ? number_format($device->external_voltage / 1000, 1).' V' : '—' }}</div></div>
            <div><div class="k">Backup battery</div><div class="v num">{{ $device->battery_voltage !== null ? number_format($device->battery_voltage / 1000, 2).' V' : '—' }}</div></div>
            <div><div class="k">Location</div><div class="v">
                @if($device->lat)<a class="link" href="https://www.google.com/maps?q={{ $device->lat }},{{ $device->lng }}" target="_blank" rel="noopener">Open in Maps ↗</a>@else — @endif
            </div></div>
        </div>
    </div>
    <div class="card-foot">
        <form method="post" action="{{ route('devices.update', $device) }}">
            @csrf @method('PUT')
            <div class="form-grid">
                <div><label>Vehicle name</label><input name="name" value="{{ $device->name }}"></div>
                <div><label>Plate number</label><input name="plate" value="{{ $device->plate }}"></div>
                <div><label>Speed limit (km/h)</label><input name="speed_limit" type="number" placeholder="Default {{ config('fleetwatch.overspeed_kmh') }}" value="{{ $device->speed_limit }}"></div>
                <div><button class="ghost" style="width:100%">Save changes</button></div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Configuration integrity
            @switch($cfg)
                @case('ok')<span class="badge dot green">Matches baseline</span>@break
                @case('changed')<span class="badge dot red">Changed</span>@break
                @case('no_baseline')<span class="badge dot amber">Needs approval</span>@break
                @default<span class="badge dot grey">Not checked yet</span>
            @endswitch
        </h2>
        <span class="hint">Last probe: {{ $device->config_checked_at?->diffForHumans() ?? 'never' }}</span>
    </div>
    <div class="table-wrap">
        <table class="data stack">
            <thead><tr><th>Setting</th><th>Approved baseline</th><th>Device reports</th><th>Result</th></tr></thead>
            <tbody>
            @forelse($current as $key => $value)
                <tr class="{{ isset($diff[$key]) ? 'flag' : '' }}">
                    <td class="first" data-label="Setting"><code>{{ $key }}</code></td>
                    <td class="mono" data-label="Baseline">{{ $device->baseline[$key] ?? '—' }}</td>
                    <td class="mono {{ isset($diff[$key]) ? 'bad main' : '' }}" data-label="Device reports">{{ $value }}</td>
                    <td data-label="Result">
                        @if(isset($diff[$key]))<span class="badge dot red">Changed</span>
                        @elseif(!empty($device->baseline))<span class="badge dot green">Match</span>
                        @else<span class="sub">No baseline</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">The device has not answered the configuration probe yet. It is sent after the first data packet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-foot toolbar" style="justify-content:space-between">
        <span>Approve a baseline only after verifying the unit with Teltonika Configurator.</span>
        <form method="post" action="{{ route('devices.baseline', $device) }}" onsubmit="return confirm('Approve the current device configuration as the correct one?')">
            @csrf<button class="sm">Approve current configuration</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Alerts <span class="hint">{{ $alerts->count() }} recorded</span></h2></div>
    @include('partials.alert-table', ['alerts' => $alerts, 'showVehicle' => false])
</div>

<div class="card">
    <div class="card-head">
        <h2>Remove device <span class="hint">Deletes this tracker and its alert history</span></h2>
        <form method="post" action="{{ route('devices.destroy', $device) }}" onsubmit="return confirm('Remove this device and all its alerts?')">
            @csrf @method('DELETE')<button class="danger sm">Remove device</button>
        </form>
    </div>
</div>
@endsection
