@php $sev = ['critical' => 'red', 'warning' => 'amber', 'info' => 'blue']; @endphp
<ul class="feed">
    @foreach($alerts as $a)
        <li>
            <span class="badge dot {{ $sev[$a->severity] ?? 'grey' }}" style="min-width:150px">{{ ucfirst(str_replace('_', ' ', $a->type)) }}</span>
            <span class="who">
                @if($a->device)<a href="{{ route('devices.show', $a->device) }}">{{ $a->device->label() }}</a>@else<span class="mono">{{ $a->imei }}</span>@endif
            </span>
            <span class="msg" title="{{ $a->message }}">{{ $a->message }}</span>
            <span class="when">{{ $a->created_at->diffForHumans(null, true, true) }} ago</span>
            <form class="inline" method="post" action="{{ route('alerts.ack', $a) }}">@csrf<button class="ghost sm">Acknowledge</button></form>
        </li>
    @endforeach
</ul>
