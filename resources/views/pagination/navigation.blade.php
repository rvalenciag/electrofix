@php
    $dataPosPage = $dataPosPage ?? false;
    $ultimaPagina = $paginator->lastPage();
    $paginaActual = $paginator->currentPage();
    $paginasVisibles = [];

    if ($paginator->hasPages()) {
        if ($ultimaPagina <= 7) {
            $paginasVisibles = range(1, $ultimaPagina);
        } elseif ($paginaActual <= 2) {
            $paginasVisibles = [1, 2, 3, $ultimaPagina - 1, $ultimaPagina];
        } elseif ($paginaActual >= $ultimaPagina - 1) {
            $paginasVisibles = [1, 2, $ultimaPagina - 2, $ultimaPagina - 1, $ultimaPagina];
        } else {
            $paginasVisibles = [
                1,
                2,
                $paginaActual - 1,
                $paginaActual,
                $paginaActual + 1,
                $ultimaPagina - 1,
                $ultimaPagina,
            ];
        }

        $paginasVisibles = collect($paginasVisibles)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
@endphp

@if ($paginator->hasPages())
    <nav
        aria-label="Paginación de {{ $nombreElementos ?? 'registros' }}"
        class="flex items-center gap-0.5"
    >
        @if ($paginator->onFirstPage())
            <span
                aria-disabled="true"
                class="inline-flex size-7 items-center justify-center rounded-lg border border-slate-200 text-sm text-slate-300 sm:size-8"
            >
                ‹
            </span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                rel="prev"
                aria-label="Página anterior"
                @if ($dataPosPage) data-pos-page="{{ $paginaActual - 1 }}" @endif
                class="inline-flex size-7 items-center justify-center rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 sm:size-8"
            >
                ‹
            </a>
        @endif

        @foreach ($paginasVisibles as $indice => $page)
            @if ($indice > 0 && $page - $paginasVisibles[$indice - 1] > 1)
                <span aria-hidden="true" class="px-0.5 text-xs text-slate-400 sm:px-1">
                    …
                </span>
            @endif

            @if ($page === $paginaActual)
                <span
                    aria-current="page"
                    aria-label="Página {{ $page }}"
                    class="inline-flex size-7 items-center justify-center rounded-lg bg-blue-600 text-xs font-semibold text-white sm:size-8"
                >
                    {{ $page }}
                </span>
            @else
                <a
                    href="{{ $paginator->url($page) }}"
                    aria-label="Ir a la página {{ $page }}"
                    @if ($dataPosPage) data-pos-page="{{ $page }}" @endif
                    class="inline-flex size-7 items-center justify-center rounded-lg border border-slate-300 bg-white text-xs text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 sm:size-8"
                >
                    {{ $page }}
                </a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a
                href="{{ $paginator->nextPageUrl() }}"
                rel="next"
                aria-label="Página siguiente"
                @if ($dataPosPage) data-pos-page="{{ $paginaActual + 1 }}" @endif
                class="inline-flex size-7 items-center justify-center rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 sm:size-8"
            >
                ›
            </a>
        @else
            <span
                aria-disabled="true"
                class="inline-flex size-7 items-center justify-center rounded-lg border border-slate-200 text-sm text-slate-300 sm:size-8"
            >
                ›
            </span>
        @endif
    </nav>
@endif
