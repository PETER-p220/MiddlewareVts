@php
    $sev = ['critical' => 'red', 'warning' => 'amber', 'info' => 'blue'];
    $sevRank = ['critical' => 3, 'warning' => 2, 'info' => 1];
    $showVehicle = $showVehicle ?? true;
    $tableId = $tableId ?? 'alert-table';
    $cols = $showVehicle ? 5 : 4;
@endphp
<div class="table-wrap">
    <table class="data stack" id="{{ $tableId }}" data-sortable>
        <thead>
            <tr>
                <th data-sort="num">Alert</th>
                @if($showVehicle)<th data-sort="text">Vehicle</th>@endif
                <th>Details</th>
                <th data-sort="num">Raised</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse($alerts as $a)
            <tr class="sev-{{ $a->severity }} {{ $a->acknowledged_at ? 'acked' : '' }}" data-row
                data-sev="{{ $a->severity }}" data-open="{{ $a->acknowledged_at ? 0 : 1 }}"
                data-search="{{ strtolower($a->type.' '.$a->message.' '.$a->imei.' '.($a->device?->label() ?? '')) }}">
                <td class="nw first" data-label="Alert" data-v="{{ $sevRank[$a->severity] ?? 0 }}">
                    <span class="badge dot {{ $sev[$a->severity] ?? 'grey' }}">{{ ucfirst(str_replace('_', ' ', $a->type)) }}</span>
                </td>
                @if($showVehicle)
                <td data-label="Vehicle" data-v="{{ strtolower($a->device?->label() ?? $a->imei) }}">
                    @if($a->device)
                        <a class="main" href="{{ route('devices.show', $a->device) }}">{{ $a->device->label() }}</a>
                        <div class="sub mono">{{ $a->device->imei }}</div>
                    @else
                        <span class="main mono">{{ $a->imei }}</span>
                        <div class="sub">Unregistered tracker</div>
                    @endif
                </td>
                @endif
                <td data-label="Details" style="max-width:560px;color:var(--ink-2)">{{ $a->message }}</td>
                <td class="nw" data-label="Raised" data-v="{{ $a->created_at->timestamp }}">
                    <div class="main num">{{ $a->created_at->format('H:i:s') }}</div>
                    <div class="sub" title="{{ $a->created_at->diffForHumans() }}">{{ $a->created_at->format('d M Y') }}</div>
                </td>
                <td class="r nw" data-label="">
                    @if($a->acknowledged_at)
                        <span class="badge grey">✓ Acknowledged</span>
                    @else
                        <form class="inline" method="post" action="{{ route('alerts.ack', $a) }}">@csrf<button class="ghost sm">Acknowledge</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $cols }}" class="empty">✓ All clear. No alerts to show.</td></tr>
        @endforelse
            <tr class="no-match" style="display:none"><td colspan="{{ $cols }}" class="empty">No alerts match your filter.</td></tr>
        </tbody>
    </table>
</div>
