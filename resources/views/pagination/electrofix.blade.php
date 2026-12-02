@php
    $nombreElementos = $nombreElementos ?? 'registros';
    $mostrarCantidadPorPagina = $mostrarCantidadPorPagina ?? false;
    $formularioFiltro = $formularioFiltro ?? null;
@endphp

<div class="flex flex-col gap-3 border-t border-slate-200 px-1 py-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-[11px] text-slate-500">
        Mostrando {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}
        de {{ $paginator->total() }} {{ $nombreElementos }}
    </p>

    <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
        @if ($mostrarCantidadPorPagina)
            <div class="flex items-center gap-2">
                @if ($formularioFiltro)
                    <label
                        for="{{ $formularioFiltro }}-por-pagina"
                        class="flex items-center gap-3 text-[11px] text-slate-500"
                    >
                        <span>Por página</span>
                        <select
                            id="{{ $formularioFiltro }}-por-pagina"
                            name="por_pagina"
                            form="{{ $formularioFiltro }}"
                            data-admin-search-filter
                            class="h-[42px] w-[71px] rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-900"
                        >
                            @foreach ([10, 15, 20] as $cantidad)
                                <option
                                    value="{{ $cantidad }}"
                                    @selected($paginator->perPage() === $cantidad)
                                >
                                    {{ $cantidad }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <noscript>
                        <button
                            type="submit"
                            form="{{ $formularioFiltro }}"
                            data-catalogo-submit
                            class="inline-flex min-h-[42px] items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                        >
                            Aplicar
                        </button>
                    </noscript>
                @else
                    <label class="flex items-center gap-3 text-[11px] text-slate-500">
                        <span>Por página</span>
                        <select
                            aria-label="Cantidad fija por página"
                            disabled
                            class="h-[42px] w-[71px] rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-900 disabled:cursor-not-allowed disabled:opacity-100"
                        >
                            <option selected>{{ $paginator->perPage() }}</option>
                        </select>
                    </label>
                @endif
            </div>
        @endif

        @if ($paginator->hasPages())
            <nav aria-label="Paginación de {{ $nombreElementos }}" class="flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span
                        aria-disabled="true"
                        class="inline-flex size-[42px] items-center justify-center rounded-lg border border-slate-200 text-sm text-slate-300"
                    >
                        ‹
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        aria-label="Página anterior"
                        class="inline-flex size-[42px] items-center justify-center rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                    >
                        ‹
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span
                            aria-hidden="true"
                            class="inline-flex size-[42px] items-center justify-center rounded-lg border border-slate-300 bg-white text-xs text-slate-700"
                        >
                            …
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())
                                <span
                                    aria-current="page"
                                    aria-label="Página {{ $page }}"
                                    class="inline-flex size-[42px] items-center justify-center rounded-lg bg-blue-600 text-xs font-semibold text-white"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    aria-label="Ir a la página {{ $page }}"
                                    class="inline-flex size-[42px] items-center justify-center rounded-lg border border-slate-300 bg-white text-xs text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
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
                        class="inline-flex size-[42px] items-center justify-center rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                    >
                        ›
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        class="inline-flex size-[42px] items-center justify-center rounded-lg border border-slate-200 text-sm text-slate-300"
                    >
                        ›
                    </span>
                @endif
            </nav>
        @endif
    </div>
</div>
