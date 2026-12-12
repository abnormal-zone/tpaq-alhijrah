@if ($paginator->hasPages())
<nav class="paginasi" aria-label="Halaman">
    @if (! $paginator->onFirstPage())
        <a href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
    @endif
    <span class="aktif">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
    @endif
</nav>
@endif
