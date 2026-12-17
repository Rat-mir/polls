@if($paginator->hasPages())
<div class="pagination">
    <span>Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }} · {{ $paginator->total() }} записей</span>
    <div>@if(!$paginator->onFirstPage())
        <a class="button secondary small" href="{{ $paginator->previousPageUrl() }}">← Назад</a>
        @endif @if($paginator->hasMorePages())
        <a class="button secondary small" href="{{ $paginator->nextPageUrl() }}">Далее →</a>
        @endif</div>
    </div>@endif
