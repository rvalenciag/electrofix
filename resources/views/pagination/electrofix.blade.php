@php
    $nombreElementos = $nombreElementos ?? 'registros';
    $mostrarCantidadPorPagina = $mostrarCantidadPorPagina ?? false;
    $formularioFiltro = $formularioFiltro ?? null;
    $mostrarResumen = $mostrarResumen ?? true;
    $dataPosPage = $dataPosPage ?? false;
    $clasesContenedor = $clasesContenedor ?? '';
@endphp

<div class="{{ trim('flex flex-col gap-3 border-t border-slate-200 px-1 py-4 sm:flex-row sm:items-center sm:justify-between '.$clasesContenedor) }}">
    @if ($mostrarResumen)
        <p class="text-[11px] text-slate-500">
            Mostrando {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}
            de {{ $paginator->total() }} {{ $nombreElementos }}
        </p>
    @endif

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

        {{ $paginator->links('pagination.navigation', [
            'nombreElementos' => $nombreElementos,
            'dataPosPage' => $dataPosPage,
        ]) }}
    </div>
</div>
