@extends('layouts.panel')

@section('title', 'Resumen diario de ventas')
@section('panel_heading', 'Resumen diario de ventas')

@section('content')
    <div class="resumen-diario w-full">
        <p
            class="sr-only"
            role="status"
            aria-live="polite"
            data-resumen-estado
        ></p>
        <form
            method="GET"
            action="{{ route('vendedor.resumen-diario.index') }}"
            class="flex min-h-[61px] flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white py-2 pl-[15px] pr-[23px] shadow-[0_3px_11px_rgba(5,18,38,0.06)]"
            data-resumen-autosubmit
        >
            <label
                for="resumen-fecha"
                class="flex h-[43px] w-full max-w-[399px] min-w-0 items-center gap-2 rounded-lg border border-slate-300 px-3 text-xs font-medium text-slate-900"
            >
                <span class="shrink-0">
                    {{ $fechaSeleccionada === $fechaMaxima ? 'Jornada actual ·' : 'Jornada ·' }}
                </span>
                <input
                    id="resumen-fecha"
                    name="fecha"
                    type="date"
                    value="{{ $fechaSeleccionada }}"
                    max="{{ $fechaMaxima }}"
                    aria-label="Seleccionar fecha de jornada"
                    class="h-9 min-w-0 flex-1 border-0 bg-transparent p-0 text-xs text-slate-900 focus:outline-none focus:ring-0"
                    data-resumen-fecha
                >
            </label>
            <input
                type="hidden"
                name="por_pagina"
                value="{{ $porPagina }}"
            >
            <input
                type="hidden"
                name="buscar"
                value="{{ $buscar }}"
            >
            <button
                type="submit"
                class="no-js-only min-h-9 rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
            >
                Consultar
            </button>
            <span class="flex h-[27px] w-[218px] max-w-full items-center justify-center rounded-full bg-blue-50 px-3 text-center text-[11px] font-semibold text-blue-600">
                Solo operaciones POS
            </span>
        </form>

        <section
            aria-label="Indicadores de ventas de la jornada"
            class="mt-[22px] grid grid-cols-1 gap-[18px] sm:grid-cols-2 xl:grid-cols-4"
        >
            <article class="relative h-[120px] min-w-0 rounded-xl border border-slate-300 bg-white p-[15px] shadow-[0_4px_14px_rgba(5,18,38,0.09)]">
                <h2 class="pr-11 text-xs font-semibold text-slate-500">Total recaudado</h2>
                <span class="absolute right-4 top-3 flex size-[33px] items-center justify-center rounded-[9px] bg-blue-50">
                    <img
                        src="{{ asset('images/resumen-diario/total.svg') }}"
                        alt=""
                        width="19"
                        height="19"
                    >
                </span>
                <p class="mt-[10px] truncate text-[29px] font-bold leading-[34px] text-slate-900">
                    {{ $totalRecaudado }}
                </p>
                <p class="absolute bottom-[10px] left-[15px] text-[11px] font-medium text-blue-600">
                    Cobros POS del día
                </p>
            </article>

            <article class="relative h-[120px] min-w-0 rounded-xl border border-slate-300 bg-white p-[15px] shadow-[0_4px_14px_rgba(5,18,38,0.09)]">
                <h2 class="pr-11 text-xs font-semibold text-slate-500">Efectivo</h2>
                <span class="absolute right-4 top-3 flex size-[33px] items-center justify-center rounded-[9px] bg-emerald-50">
                    <img
                        src="{{ asset('images/resumen-diario/efectivo.svg') }}"
                        alt=""
                        width="19"
                        height="19"
                    >
                </span>
                <p class="mt-[10px] truncate text-[29px] font-bold leading-[34px] text-slate-900">
                    {{ $totalEfectivo }}
                </p>
                <p class="absolute bottom-[10px] left-[15px] text-[11px] font-medium text-green-700">
                    {{ $porcentajeEfectivoTexto }} % del total
                </p>
            </article>

            <article class="relative h-[120px] min-w-0 rounded-xl border border-slate-300 bg-white p-[15px] shadow-[0_4px_14px_rgba(5,18,38,0.09)]">
                <h2 class="pr-11 text-xs font-semibold text-slate-500">QR presencial</h2>
                <span class="absolute right-4 top-3 flex size-[33px] items-center justify-center rounded-[9px] bg-blue-50">
                    <img
                        src="{{ asset('images/resumen-diario/qr.svg') }}"
                        alt=""
                        width="19"
                        height="19"
                    >
                </span>
                <p class="mt-[10px] truncate text-[29px] font-bold leading-[34px] text-slate-900">
                    {{ $totalQr }}
                </p>
                <p class="absolute bottom-[10px] left-[15px] text-[11px] font-medium text-blue-600">
                    {{ $porcentajeQrTexto }} % del total
                </p>
            </article>

            <article class="relative h-[120px] min-w-0 rounded-xl border border-slate-300 bg-white p-[15px] shadow-[0_4px_14px_rgba(5,18,38,0.09)]">
                <h2 class="pr-11 text-xs font-semibold text-slate-500">Ventas registradas</h2>
                <span class="absolute right-4 top-3 flex size-[33px] items-center justify-center rounded-[9px] bg-slate-50">
                    <img
                        src="{{ asset('images/resumen-diario/ventas.svg') }}"
                        alt=""
                        width="19"
                        height="19"
                    >
                </span>
                <p class="mt-[10px] truncate text-[29px] font-bold leading-[34px] text-slate-900">
                    {{ number_format($cantidadVentas, 0, ',', '.') }}
                </p>
                <p class="absolute bottom-[10px] left-[15px] text-[11px] font-medium text-slate-500">
                    Operaciones POS
                </p>
            </article>
        </section>

        <section
            aria-labelledby="resumen-distribucion-titulo"
            class="mt-[21px] rounded-xl border border-slate-300 bg-white px-[19px] py-[16px] shadow-[0_4px_14px_rgba(5,18,38,0.09)]"
        >
            <h2
                id="resumen-distribucion-titulo"
                class="text-base font-bold leading-5 text-slate-900"
            >
                Distribución de cobros por método de pago
            </h2>
            <p class="mt-1 text-xs leading-4 text-slate-500">
                Efectivo y QR presencial
            </p>

            @if ($cantidadVentas > 0)
                <svg
                    viewBox="0 0 100 26"
                    preserveAspectRatio="none"
                    role="img"
                    aria-label="Efectivo {{ $porcentajeEfectivoTexto }} por ciento y QR presencial {{ $porcentajeQrTexto }} por ciento"
                    class="mt-[17px] block h-[26px] w-full overflow-hidden rounded-lg"
                >
                    <rect
                        x="0"
                        y="0"
                        width="{{ $porcentajeEfectivo }}"
                        height="26"
                        fill="#16a34a"
                    />
                    <rect
                        x="{{ $porcentajeEfectivo }}"
                        y="0"
                        width="{{ $porcentajeQr }}"
                        height="26"
                        fill="#2563eb"
                    />
                </svg>
            @else
                <p class="mt-[17px] flex h-[26px] items-center justify-center rounded-lg bg-slate-100 text-[11px] text-slate-500">
                    Todavía no hay cobros POS registrados para esta jornada.
                </p>
            @endif

            <div class="mt-[17px] grid gap-3 text-xs sm:grid-cols-2">
                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    <span
                        aria-hidden="true"
                        class="size-[11px] shrink-0 rounded-[3px] bg-green-600"
                    ></span>
                    <span class="font-semibold text-slate-900">Efectivo</span>
                    <span class="text-slate-500">
                        {{ $porcentajeEfectivoTexto }} % · {{ $totalEfectivo }}
                    </span>
                </div>
                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    <span
                        aria-hidden="true"
                        class="size-[11px] shrink-0 rounded-[3px] bg-blue-600"
                    ></span>
                    <span class="font-semibold text-slate-900">QR presencial</span>
                    <span class="text-slate-500">
                        {{ $porcentajeQrTexto }} % · {{ $totalQr }}
                    </span>
                </div>
            </div>
        </section>

        <section
            aria-labelledby="resumen-operaciones-titulo"
            class="mt-5 rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(5,18,38,0.09)]"
            data-resumen-operaciones
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2
                        id="resumen-operaciones-titulo"
                        class="text-base font-bold leading-5 text-slate-900"
                    >
                        Operaciones POS de la jornada
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $fecha->format('d/m/Y') }} · Todas las ventas confirmadas
                    </p>
                </div>
                <form
                    method="GET"
                    action="{{ route('vendedor.resumen-diario.index') }}"
                    class="flex w-full max-w-[473px] gap-2"
                    data-resumen-autosubmit
                >
                    <input
                        type="hidden"
                        name="fecha"
                        value="{{ $fechaSeleccionada }}"
                    >
                    <input
                        type="hidden"
                        name="por_pagina"
                        value="{{ $porPagina }}"
                    >
                    <label
                        for="resumen-buscar"
                        class="flex h-[45px] min-w-0 flex-1 items-center gap-3 rounded-[10px] border border-slate-300 px-3"
                    >
                        <img
                            src="{{ asset('images/iconos/buscar.svg') }}"
                            alt=""
                            width="21"
                            height="21"
                        >
                        <input
                            id="resumen-buscar"
                            name="buscar"
                            type="search"
                            value="{{ $buscar }}"
                            placeholder="Buscar por código de venta o cliente..."
                            autocomplete="off"
                            class="min-w-0 flex-1 border-0 bg-transparent text-xs text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-0"
                            data-resumen-buscar
                        >
                    </label>
                    <button
                        type="submit"
                        class="no-js-only min-h-9 rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        Buscar
                    </button>
                </form>
            </div>

            <div
                class="mt-[18px] overflow-x-auto rounded-lg"
                aria-busy="false"
                data-resumen-tabla
            >
                <table class="w-full min-w-[930px] table-fixed text-left">
                    <caption class="sr-only">
                        Ventas presenciales confirmadas durante la jornada
                        {{ $fecha->format('d/m/Y') }}
                    </caption>
                    <colgroup>
                        <col class="w-[8%]">
                        <col class="w-[13%]">
                        <col class="w-[20%]">
                        <col class="w-[17%]">
                        <col class="w-[15%]">
                        <col class="w-[13%]">
                        <col class="w-[14%]">
                    </colgroup>
                    <thead class="h-10 rounded-lg bg-slate-100 text-[11px] font-semibold text-slate-500">
                        <tr>
                            <th scope="col" class="px-3 sm:px-4">Hora</th>
                            <th scope="col" class="px-3 sm:px-4">Código de venta</th>
                            <th scope="col" class="px-3 sm:px-4">Cliente</th>
                            <th scope="col" class="px-3 sm:px-4">Vendedor</th>
                            <th scope="col" class="px-3 sm:px-4">Método de pago</th>
                            <th scope="col" class="px-3 sm:px-4">Total cobrado</th>
                            <th scope="col" class="px-3 sm:px-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs text-slate-900">
                        @forelse ($ventas as $venta)
                            <tr
                                @class([
                                    'h-10 border-b border-slate-200 last:border-b-0',
                                    'bg-white' => $loop->odd,
                                    'bg-slate-50' => $loop->even,
                                ])
                            >
                                <td class="px-3 sm:px-4">{{ $venta->hora_local }}</td>
                                <td class="truncate px-3 font-semibold sm:px-4">
                                    {{ $venta->codigo_venta }}
                                </td>
                                <td class="px-3 sm:px-4">
                                    @if ($venta->cliente_codigo)
                                        <span class="block truncate font-medium">
                                            {{ $venta->cliente_nombres }} {{ $venta->cliente_apellidos }}
                                        </span>
                                        <span class="block truncate text-[10px] text-slate-500">
                                            {{ $venta->cliente_codigo }}
                                        </span>
                                    @else
                                        <span class="text-slate-500">Sin asociar</span>
                                    @endif
                                </td>
                                <td class="truncate px-3 sm:px-4">
                                    {{ $venta->vendedor_nombres }} {{ $venta->vendedor_apellidos }}
                                </td>
                                <td class="px-3 sm:px-4">
                                    @if ($venta->metodo_pago === 'EFECTIVO')
                                        <span class="inline-flex min-h-[20px] min-w-[102px] items-center justify-center rounded-full bg-emerald-50 px-3 text-[11px] font-semibold text-green-700">
                                            Efectivo
                                        </span>
                                    @else
                                        <span class="inline-flex min-h-[20px] min-w-[147px] items-center justify-center rounded-full bg-blue-50 px-3 text-[11px] font-semibold text-blue-600">
                                            QR presencial
                                        </span>
                                    @endif
                                </td>
                                <td class="truncate px-3 font-semibold sm:px-4">
                                    {{ $venta->total_cobrado_formateado }}
                                </td>
                                <td class="px-3 sm:px-4">
                                    <a
                                        href="{{ route('vendedor.resumen-diario.ventas.show', $venta->id) }}"
                                        class="inline-flex h-[30px] w-[104px] items-center justify-center rounded-lg bg-blue-50 text-[11px] font-semibold text-blue-600 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                        data-resumen-detalle-url="{{ route('vendedor.resumen-diario.ventas.show', $venta->id) }}"
                                    >
                                        Ver detalle →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="7"
                                    class="px-4 py-10 text-center text-sm text-slate-500"
                                >
                                    @if ($buscar !== '')
                                        No se encontraron operaciones que coincidan con la búsqueda.
                                    @else
                                        Todavía no existen operaciones POS para esta jornada.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-4">
                <p class="text-xs text-slate-500">
                    @if ($ventas->total() > 0)
                        Mostrando {{ $ventas->firstItem() }}–{{ $ventas->lastItem() }}
                        de {{ $ventas->total() }} ventas
                    @else
                        Mostrando 0 ventas
                    @endif
                </p>

                <form
                    method="GET"
                    action="{{ route('vendedor.resumen-diario.index') }}"
                    class="flex flex-wrap items-center gap-2 text-xs text-slate-600"
                    data-resumen-autosubmit
                >
                    <input
                        type="hidden"
                        name="fecha"
                        value="{{ $fechaSeleccionada }}"
                    >
                    <input
                        type="hidden"
                        name="buscar"
                        value="{{ $buscar }}"
                    >
                    <label for="resumen-por-pagina">Filas por página</label>
                    <select
                        id="resumen-por-pagina"
                        name="por_pagina"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                        data-resumen-pagina
                    >
                        @foreach ([10, 15, 20] as $opcion)
                            <option
                                value="{{ $opcion }}"
                                @selected($porPagina === $opcion)
                            >
                                {{ $opcion }}
                            </option>
                        @endforeach
                    </select>
                    <button
                        type="submit"
                        class="no-js-only min-h-9 rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                    >
                        Aplicar
                    </button>
                </form>
            </div>

            @if ($ventas->hasPages())
                <nav
                    aria-label="Paginación de operaciones POS"
                    class="mt-4"
                >
                    {{ $ventas->links('pagination.electrofix', [
                        'nombreElementos' => 'operaciones POS',
                        'mostrarResumen' => false,
                        'clasesContenedor' => 'border-0 px-0 py-0 sm:justify-end',
                    ]) }}
                </nav>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/resumen-diario.js')
@endpush
