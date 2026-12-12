@if ($paginator->hasPages())
    <nav aria-label="Paginación" class="flex flex-wrap items-center justify-between gap-3">
        @if ($showPageNumbers ?? true)
            <p class="text-xs font-medium text-slate-500">
                @if ($paginator->firstItem() !== null)
                    Mostrando del {{ $paginator->firstItem() }} al {{ $paginator->lastItem() }} de {{ $paginator->total() }} resultados
                @else
                    Mostrando {{ $paginator->count() }} de {{ $paginator->total() }} resultados
                @endif
            </p>
        @endif

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-400">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold theme-text-heading theme-focus-primary">Anterior</a>
            @endif

            @if ($showPageNumbers ?? true)
                <div class="hidden items-center gap-1.5 sm:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-hidden="true" class="px-2 text-xs text-slate-500">{{ $element }}</span>
                        @else
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" aria-label="Página {{ $page }}, actual" class="rounded-lg border theme-border-primary-soft theme-bg-primary-soft px-3 py-2 text-xs font-bold theme-text-primary-strong">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" aria-label="Ir a la página {{ $page }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold theme-text-heading theme-focus-primary">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </div>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold theme-text-heading theme-focus-primary">Siguiente</a>
            @else
                <span aria-disabled="true" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-400">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
