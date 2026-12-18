@if($paginator->hasPages())
    <div class="pager">
        <span>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        <span style="display:flex; gap:8px; align-items:center">
            <a class="btn btn-ghost btn-sm {{ $paginator->onFirstPage() ? 'disabled' : '' }}" href="{{ $paginator->previousPageUrl() ?? '#' }}">← Previous</a>
            <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            <a class="btn btn-ghost btn-sm {{ $paginator->hasMorePages() ? '' : 'disabled' }}" href="{{ $paginator->nextPageUrl() ?? '#' }}">Next →</a>
        </span>
    </div>
@endif
