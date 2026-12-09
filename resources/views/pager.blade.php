@if($paginator->hasPages())
<nav class="row pager" aria-label="Paginasi">
    @if($paginator->previousPageUrl())<a class="btn" rel="prev" href="{{ $paginator->previousPageUrl() }}">← Sebelumnya</a>@endif
    <small>Halaman {{ $paginator->currentPage() }}</small>
    @if($paginator->nextPageUrl())<a class="btn" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya →</a>@endif
</nav>
@endif