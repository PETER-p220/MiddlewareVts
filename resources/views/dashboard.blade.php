@extends('layout', ['refresh' => 15])
@section('title', 'Fleet overview')
@section('subtitle', 'Live status of every registered tracker. Updates every 15 seconds.')

@section('content')
@php
    $total = $devices->count();
    $offline = $total - $online;
    $changed = $devices->filter(fn ($d) => $d->configStatus() === 'changed')->count();
    $critical = $alerts->where('severity', 'critical')->count();
    $pct = $total ? round($online / $total * 100) : 0;
    $attnCount = $devices->filter(fn ($d) => $d->open_alerts > 0 || $d->configStatus() === 'changed')->count();
@endphp

<div class="strip">
    <div class="cell">
        <span class="ico slate"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.7a1 1 0 0 0-.2-.6l-3.3-4.1a1 1 0 0 0-.8-.4H14"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg></span>
        <div>
            <div class="lbl">Registered</div>
            <div class="val num">{{ $total }}</div>
            <div class="note">trackers in your fleet</div>
        </div>
    </div>
    <div class="cell">
        <span class="ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5a10 10 0 0 1 14 0"/><path d="M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19.5" r="1"/></svg></span>
        <div>
            <div class="lbl">Online</div>
            <div class="val num ok">{{ $online }}</div>
            <div class="note">{{ $pct }}% · reporting within {{ config('fleetwatch.offline_after_minutes') }} min</div>
        </div>
        <div class="bar"><b style="width: {{ $pct }}%"></b></div>
    </div>
    <div class="cell">
        <span class="ico red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 2 20 20"/><path d="M8.5 16a5 5 0 0 1 7 0"/><path d="M2 8.8a15 15 0 0 1 4.2-2.6"/><path d="M10.7 5.1A15 15 0 0 1 22 8.8"/><path d="M5 12.9a10 10 0 0 1 5.2-2.8"/><circle cx="12" cy="19.5" r="1"/></svg></span>
        <div>
            <div class="lbl">Offline</div>
            <div class="val num {{ $offline ? 'bad' : '' }}">{{ $offline }}</div>
            <div class="note">{{ $offline ? 'silent, check power or tampering' : 'all trackers reporting' }}</div>
        </div>
    </div>
    <div class="cell">
        <span class="ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>
        <div>
            <div class="lbl">Open alerts</div>
            <div class="val num {{ $alerts->count() ? 'bad' : '' }}">{{ $alerts->count() }}</div>
            <div class="note">{{ $critical }} critical @if($changed)· {{ $changed }} config changed @endif</div>
        </div>
    </div>
</div>

@if($alerts->count())
<div class="card attention">
    <div class="card-head">
        <h2>Needs attention <span class="badge red count">{{ $alerts->count() }}</span></h2>
        <div class="toolbar">
            <a class="link" href="{{ route('alerts') }}">View all alerts →</a>
            <form method="post" action="{{ route('alerts.ack-all') }}">@csrf<button class="ghost sm">Acknowledge all</button></form>
        </div>
    </div>
    @include('partials.alert-feed', ['alerts' => $alerts->take(5)])
    @if($alerts->count() > 5)
        <div class="card-foot">+ {{ $alerts->count() - 5 }} more open alerts. <a class="link" href="{{ route('alerts') }}">See all</a></div>
    @endif
</div>
@endif

<div class="card">
    <div class="card-head">
        <h2>Devices <span class="hint" id="count-label"></span></h2>
        <div class="toolbar">
            <div class="seg" id="filters">
                <button type="button" class="on" data-f="all">All<small>{{ $total }}</small></button>
                <button type="button" data-f="online">Online<small>{{ $online }}</small></button>
                <button type="button" data-f="offline">Offline<small>{{ $offline }}</small></button>
                <button type="button" data-f="alert">Needs attention<small>{{ $attnCount }}</small></button>
            </div>
            <div class="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" id="q" placeholder="Search name, plate or IMEI">
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data stack" id="devices" data-sortable>
            <thead>
                <tr>
                    <th data-sort="text">Vehicle</th>
                    <th data-sort="num">Status</th>
                    <th data-sort="num">Speed</th>
                    <th data-sort="num">Power</th>
                    <th>Configuration</th>
                    <th class="r" data-sort="num">Alerts</th>
                </tr>
            </thead>
            <tbody>
            @forelse($devices as $d)
                @php
                    $isOnline = $d->isOnline();
                    $cfg = $d->configStatus();
                    $attention = $d->open_alerts > 0 || $cfg === 'changed';
                    $extBad = $d->external_voltage !== null && $d->external_voltage < config('fleetwatch.min_external_voltage_mv');
                    $batBad = $d->battery_voltage !== null && $d->battery_voltage < 1000;
                    $limit = max(1, (int) $d->speedLimit());
                    $over = $d->speed !== null && $d->speed > $limit;
                    $words = preg_split('/\s+/', trim($d->label()));
                    $initials = strtoupper(mb_substr($words[0], 0, 1).(isset($words[1]) ? mb_substr($words[1], 0, 1) : mb_substr($words[0], 1, 1)));
                    $hue = crc32($d->imei) % 360;
                @endphp
                <tr class="{{ $attention ? 'flag' : '' }}"
                    data-online="{{ $isOnline ? 1 : 0 }}" data-alert="{{ $attention ? 1 : 0 }}"
                    data-search="{{ strtolower($d->label().' '.$d->plate.' '.$d->imei) }}">
                    <td class="first" data-label="Vehicle" data-v="{{ strtolower($d->label()) }}">
                        <div class="veh">
                            <span class="avatar {{ $isOnline ? '' : 'off' }}" style="background:linear-gradient(135deg,hsl({{ $hue }} 70% 52%),hsl({{ ($hue + 40) % 360 }} 70% 42%))">{{ $initials }}</span>
                            <div>
                                <a class="main" href="{{ route('devices.show', $d) }}">{{ $d->label() }}</a>
                                <div class="sub">@if($d->plate && $d->name){{ $d->plate }} · @endif<span class="mono">{{ $d->imei }}</span></div>
                            </div>
                        </div>
                    </td>
                    <td class="nw" data-label="Status" data-v="{{ $isOnline ? 2 : ($d->last_seen_at ? 1 : 0) }}">
                        @if($isOnline)<span class="badge dot green">Online</span>
                        @elseif($d->last_seen_at)<span class="badge dot red">Offline</span>
                        @else<span class="badge dot grey">Never seen</span>@endif
                        <div class="sub" title="{{ $d->last_seen_at?->format('d M Y, H:i:s') }}">{{ $d->last_seen_at ? $d->last_seen_at->diffForHumans() : 'Waiting for first data' }}</div>
                    </td>
                    <td class="nw num" data-label="Speed" data-v="{{ $d->speed ?? -1 }}">
                        @if($d->speed !== null)
                            <span class="main {{ $over ? 'bad' : '' }}">{{ $d->speed }} km/h</span>
                            <div class="meter {{ $over ? 'over' : '' }}" title="Limit {{ $limit }} km/h"><b style="width: {{ min(100, round($d->speed / $limit * 100)) }}%"></b></div>
                            <div class="sub">Ignition {{ $d->ignition ? 'on' : 'off' }}</div>
                        @else <span class="sub">—</span> @endif
                    </td>
                    <td class="nw num" data-label="Power" data-v="{{ $d->external_voltage ?? -1 }}">
                        @if($d->external_voltage !== null)
                            <span class="chip {{ $extBad ? 'bad' : '' }}">⚡ {{ number_format($d->external_voltage / 1000, 1) }} V</span>
                            <div class="sub {{ $batBad ? 'bad' : '' }}">Backup {{ $batBad ? 'missing (0 V)' : number_format($d->battery_voltage / 1000, 2).' V' }}</div>
                        @else <span class="sub">—</span> @endif
                    </td>
                    <td class="nw" data-label="Configuration">
                        @switch($cfg)
                            @case('ok')<span class="badge dot green">Matches baseline</span>@break
                            @case('changed')<span class="badge dot red">Changed</span>@break
                            @case('no_baseline')<span class="badge dot amber">Needs approval</span>@break
                            @default<span class="badge dot grey">Not checked</span>
                        @endswitch
                        <div class="sub mono">{{ $d->firmware ?? 'firmware unknown' }}</div>
                    </td>
                    <td class="r" data-label="Alerts" data-v="{{ $d->open_alerts }}">
                        @if($d->open_alerts)<span class="badge red count">{{ $d->open_alerts }}</span>@else<span class="sub">None</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No devices yet. Register your first tracker below.</td></tr>
            @endforelse
                <tr class="no-match" id="no-match" style="display:none"><td colspan="6" class="empty">No devices match your filter.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Register a device</h2></div>
    <div class="card-body">
        <form method="post" action="{{ route('devices.store') }}">
            @csrf
            <div class="form-grid">
                <div><label>IMEI *</label><input name="imei" placeholder="15 digits" maxlength="15" value="{{ old('imei') }}" required></div>
                <div><label>Vehicle name</label><input name="name" placeholder="e.g. Truck 1" value="{{ old('name') }}"></div>
                <div><label>Plate number</label><input name="plate" placeholder="e.g. T123 ABC" value="{{ old('plate') }}"></div>
                <div><label>Speed limit (km/h)</label><input name="speed_limit" type="number" placeholder="Default {{ config('fleetwatch.overspeed_kmh') }}" value="{{ old('speed_limit') }}"></div>
                <div><button style="width:100%">Add device</button></div>
            </div>
        </form>
    </div>
    <div class="card-foot">Trackers must be registered before they can connect. Unknown IMEIs are rejected and raise a critical alert.</div>
</div>

<script>
(function () {
    const rows = [...document.querySelectorAll('#devices tbody tr[data-search]')];
    const q = document.getElementById('q'), label = document.getElementById('count-label'), none = document.getElementById('no-match');
    const chips = document.querySelectorAll('#filters button');
    let filter = sessionStorage.getItem('fw-filter') || 'all';
    q.value = sessionStorage.getItem('fw-q') || '';
    function apply() {
        const term = q.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach(r => {
            const ok = (!term || r.dataset.search.includes(term)) &&
                (filter === 'all' || (filter === 'online' && r.dataset.online === '1') ||
                 (filter === 'offline' && r.dataset.online === '0') || (filter === 'alert' && r.dataset.alert === '1'));
            r.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        label.textContent = rows.length ? `${shown} of ${rows.length}` : '';
        none.style.display = rows.length && !shown ? '' : 'none';
        chips.forEach(c => c.classList.toggle('on', c.dataset.f === filter));
        sessionStorage.setItem('fw-filter', filter); sessionStorage.setItem('fw-q', q.value);
    }
    chips.forEach(c => c.addEventListener('click', () => { filter = c.dataset.f; apply(); }));
    q.addEventListener('input', apply);
    apply();
})();
</script>
@endsection
