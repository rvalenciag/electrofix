@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación de la bitácora" class="flex items-center gap-1">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="inline-flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-300">
                ‹
            </span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                rel="prev"
                aria-label="Página anterior"
                class="inline-flex size-8 items-center justify-center rounded-md border border-slate-300 text-slate-600 hover:bg-slate-50"
            >
                ‹
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-disabled="true" class="px-2 text-slate-400">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span
                            aria-current="page"
                            class="inline-flex size-8 items-center justify-center rounded-md bg-blue-600 text-xs font-semibold text-white"
                        >
                            {{ $page }}
                        </span>
                    @else
                        <a
                            href="{{ $url }}"
                            aria-label="Ir a la página {{ $page }}"
                            class="inline-flex size-8 items-center justify-center rounded-md border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        >
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a
                href="{{ $paginator->nextPageUrl() }}"
                rel="next"
                aria-label="Página siguiente"
                class="inline-flex size-8 items-center justify-center rounded-md border border-slate-300 text-slate-600 hover:bg-slate-50"
            >
                ›
            </a>
        @else
            <span aria-disabled="true" class="inline-flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-300">
                ›
            </span>
        @endif
    </nav>
@endif
