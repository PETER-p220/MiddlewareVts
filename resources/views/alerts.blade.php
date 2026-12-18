@extends('layout')
@section('title', 'Alerts')
@section('subtitle', 'Tamper, power, speed and configuration alerts across the fleet')

@section('actions')
    <form method="post" action="{{ route('alerts.ack-all') }}">@csrf<button class="ghost">Acknowledge all open</button></form>
@endsection

@section('content')
@php
    $items = $alerts->getCollection();
    $cnt = fn ($s) => $items->where('severity', $s)->count();
@endphp
<div class="card">
    <div class="card-head">
        <h2>Alert history <span class="hint" id="alert-count">{{ $alerts->total() }} total</span></h2>
        <div class="toolbar">
            <div class="seg" id="sev-filter">
                <button type="button" class="on" data-f="all">All<small>{{ $items->count() }}</small></button>
                <button type="button" data-f="critical">Critical<small>{{ $cnt('critical') }}</small></button>
                <button type="button" data-f="warning">Warning<small>{{ $cnt('warning') }}</small></button>
                <button type="button" data-f="info">Info<small>{{ $cnt('info') }}</small></button>
            </div>
            <div class="seg" id="open-filter">
                <button type="button" class="on" data-o="all">Any</button>
                <button type="button" data-o="1">Open</button>
                <button type="button" data-o="0">Acknowledged</button>
            </div>
            <div class="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" id="aq" placeholder="Search alerts">
            </div>
        </div>
    </div>
    @include('partials.alert-table', ['alerts' => $alerts, 'tableId' => 'alert-table'])
    @if($alerts->hasPages())
        <div class="pager">
            <span class="sub">Page {{ $alerts->currentPage() }} of {{ $alerts->lastPage() }}</span>
            <span class="toolbar">
                @if($alerts->previousPageUrl())<a class="btn ghost sm" href="{{ $alerts->previousPageUrl() }}">← Previous</a>@endif
                @if($alerts->nextPageUrl())<a class="btn ghost sm" href="{{ $alerts->nextPageUrl() }}">Next →</a>@endif
            </span>
        </div>
    @endif
</div>

<script>
(function () {
    const rows = [...document.querySelectorAll('#alert-table tbody tr[data-row]')];
    if (!rows.length) return;
    const none = document.querySelector('#alert-table tr.no-match'), q = document.getElementById('aq');
    let sev = 'all', open = 'all';
    function apply() {
        const term = q.value.trim().toLowerCase();
        let n = 0;
        rows.forEach(r => {
            const ok = (sev === 'all' || r.dataset.sev === sev) && (open === 'all' || r.dataset.open === open) &&
                (!term || r.dataset.search.includes(term));
            r.style.display = ok ? '' : 'none'; if (ok) n++;
        });
        none.style.display = n ? 'none' : '';
        document.querySelectorAll('#sev-filter button').forEach(b => b.classList.toggle('on', b.dataset.f === sev));
        document.querySelectorAll('#open-filter button').forEach(b => b.classList.toggle('on', b.dataset.o === open));
    }
    document.querySelectorAll('#sev-filter button').forEach(b => b.addEventListener('click', () => { sev = b.dataset.f; apply(); }));
    document.querySelectorAll('#open-filter button').forEach(b => b.addEventListener('click', () => { open = b.dataset.o; apply(); }));
    q.addEventListener('input', apply);
})();
</script>
@endsection
