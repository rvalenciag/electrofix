<div class="pos-pagination" data-pos-pagination>
    <p class="pos-pagination-summary">
        @if ($variantes->total() > 0)
            Mostrando {{ $variantes->firstItem() }}–{{ $variantes->lastItem() }}
            de {{ $variantes->total() }} productos
        @else
            No hay productos para mostrar
        @endif
    </p>

    @if ($variantes->lastPage() > 1)
        @php
            $paginaInicial = max(1, $variantes->currentPage() - 2);
            $paginaFinal = min($variantes->lastPage(), $variantes->currentPage() + 2);
        @endphp
        <nav aria-label="Paginación del catálogo" class="pos-pagination-controls">
            @if ($variantes->onFirstPage())
                <span class="pos-page-link" aria-disabled="true">Anterior</span>
            @else
                <a
                    class="pos-page-link"
                    href="{{ $variantes->previousPageUrl() }}"
                    data-pos-page="{{ $variantes->currentPage() - 1 }}"
                    aria-label="Página anterior"
                >Anterior</a>
            @endif

            @if ($paginaInicial > 1)
                <a
                    class="pos-page-link"
                    href="{{ $variantes->url(1) }}"
                    data-pos-page="1"
                    aria-label="Ir a la página 1"
                >1</a>
                @if ($paginaInicial > 2)
                    <span class="pos-page-link" aria-hidden="true">…</span>
                @endif
            @endif

            @foreach ($variantes->getUrlRange($paginaInicial, $paginaFinal) as $pagina => $url)
                @if ((int) $pagina === $variantes->currentPage())
                    <span
                        class="pos-page-link pos-page-link--active"
                        aria-current="page"
                    >{{ $pagina }}</span>
                @else
                    <a
                        class="pos-page-link"
                        href="{{ $url }}"
                        data-pos-page="{{ $pagina }}"
                        aria-label="Ir a la página {{ $pagina }}"
                    >{{ $pagina }}</a>
                @endif
            @endforeach

            @if ($paginaFinal < $variantes->lastPage())
                @if ($paginaFinal < $variantes->lastPage() - 1)
                    <span class="pos-page-link" aria-hidden="true">…</span>
                @endif
                <a
                    class="pos-page-link"
                    href="{{ $variantes->url($variantes->lastPage()) }}"
                    data-pos-page="{{ $variantes->lastPage() }}"
                    aria-label="Ir a la página {{ $variantes->lastPage() }}"
                >{{ $variantes->lastPage() }}</a>
            @endif

            @if ($variantes->hasMorePages())
                <a
                    class="pos-page-link"
                    href="{{ $variantes->nextPageUrl() }}"
                    data-pos-page="{{ $variantes->currentPage() + 1 }}"
                    aria-label="Página siguiente"
                >Siguiente</a>
            @else
                <span class="pos-page-link" aria-disabled="true">Siguiente</span>
            @endif
        </nav>
    @endif
</div>
