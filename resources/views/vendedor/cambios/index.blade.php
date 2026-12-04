@extends('layouts.panel')

@section('title', 'Registrar cambio de producto')
@section('panel_heading', 'Registrar cambio de producto')

@section('content')
    @php
        $codigoCompra = old('codigo_compra', $filtros['codigo_compra'] ?? '');
        $puedeConfirmar = $cambios !== []
            && collect($cambios)->every(fn ($cambio) => $cambio['reemplazo'] !== null);
        $dialogoCobro = (string) ($filtros['cobro'] ?? '') === '1'
            && $puedeConfirmar
            && $totalDiferenciaCentavos > 0;
        $errorDisponibilidad = $errors->has('disponibilidad');
    @endphp

    <div class="w-full space-y-5 pt-5" data-cambios>
        <x-ui.status />
        <x-ui.errors title="No se pudo registrar el cambio." />
        <p class="sr-only" role="status" aria-live="polite" data-cambios-estado></p>

        @if ($codigoCompra === '')
            <section
                aria-labelledby="cambios-listado-titulo"
                data-cambios-listado
            >
                <h2
                    id="cambios-listado-titulo"
                    class="text-2xl font-bold text-slate-900"
                >
                    Registrar cambio de producto
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Selecciona una compra del listado o búscala por pedido o cliente.
                </p>

                <div class="mt-7 overflow-hidden rounded-xl border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(8,18,38,0.09)] sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">
                                Compras registradas
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Compras recientes · todos los canales
                            </p>
                        </div>
                        <span class="text-xs text-slate-500">
                            {{ $compras->total() }} operaciones
                        </span>
                    </div>

                    <form
                        method="GET"
                        action="{{ route('vendedor.cambios.index') }}"
                        class="mt-4"
                        data-cambios-listado-form
                    >
                        <input
                            type="hidden"
                            name="por_pagina"
                            value="{{ $filtros['por_pagina'] ?? 10 }}"
                        >
                        <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_176px_191px]">
                            <label
                                for="buscar-compra-cambio"
                                class="relative block"
                            >
                                <span class="sr-only">Buscar por pedido o cliente</span>
                                <img
                                    src="{{ asset('images/cambios/buscar.svg') }}"
                                    alt=""
                                    width="18"
                                    height="18"
                                    class="pointer-events-none absolute left-3 top-3"
                                >
                                <input
                                    id="buscar-compra-cambio"
                                    name="buscar"
                                    type="search"
                                    value="{{ $filtros['buscar'] ?? '' }}"
                                    maxlength="120"
                                    placeholder="Buscar por número de pedido o cliente..."
                                    autocomplete="off"
                                    class="h-11 w-full rounded-lg border border-slate-300 pl-10 pr-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                            </label>

                            <label
                                for="filtro-canal-cambio"
                                class="sr-only"
                            >
                                Filtrar por canal
                            </label>
                            <select
                                id="filtro-canal-cambio"
                                name="canal"
                                class="h-11 rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                                <option value="todos" @selected(($filtros['canal'] ?? 'todos') === 'todos')>
                                    Canal: Todos
                                </option>
                                <option value="web" @selected(($filtros['canal'] ?? '') === 'web')>
                                    Canal: Pedido web
                                </option>
                                <option value="pos" @selected(($filtros['canal'] ?? '') === 'pos')>
                                    Canal: Venta POS
                                </option>
                            </select>

                            <label
                                for="filtro-estado-cambio"
                                class="sr-only"
                            >
                                Filtrar por estado
                            </label>
                            <select
                                id="filtro-estado-cambio"
                                name="estado"
                                class="h-11 rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                                <option value="todos" @selected(($filtros['estado'] ?? 'todos') === 'todos')>
                                    Estado: Todos
                                </option>
                                @foreach (\App\Services\Compras\GestionPedidosService::estados() as $estado => $etiqueta)
                                    <option
                                        value="{{ $estado }}"
                                        @selected(($filtros['estado'] ?? '') === $estado)
                                    >
                                        {{ $etiqueta }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <p class="mt-3 text-xs text-slate-500">
                            Se muestran compras web y ventas POS. Busca únicamente por pedido o cliente.
                        </p>
                        <button
                            type="submit"
                            data-cambios-listado-submit
                            class="mt-3 inline-flex min-h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                        >
                            Buscar compras
                        </button>
                    </form>

                    <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full min-w-[760px] text-left">
                            <caption class="sr-only">
                                Compras recientes y elegibilidad para cambio
                            </caption>
                            <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Compra / fecha</th>
                                    <th scope="col" class="px-4 py-3">Cliente</th>
                                    <th scope="col" class="px-4 py-3">Canal</th>
                                    <th scope="col" class="px-4 py-3">Estado</th>
                                    <th scope="col" class="px-4 py-3 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-xs">
                                @forelse ($compras as $operacion)
                                    @php
                                        $claseEstado = match ($operacion->estado) {
                                            'ENTREGADO' => 'bg-emerald-50 text-emerald-700',
                                            'DESPACHADO',
                                            'LISTO_PARA_RETIRO' => 'bg-amber-50 text-amber-700',
                                            'CANCELADO' => 'bg-red-50 text-red-700',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <tr class="odd:bg-white even:bg-slate-50">
                                        <th
                                            scope="row"
                                            class="px-4 py-3 font-semibold text-slate-900"
                                        >
                                            {{ $operacion->codigo_compra }}
                                            <span class="mt-1 block text-[11px] font-normal text-slate-500">
                                                {{ \Illuminate\Support\Carbon::parse($operacion->fecha_hora)->format('d/m/Y') }}
                                            </span>
                                        </th>
                                        <td class="px-4 py-3 text-slate-700">
                                            @if ($operacion->cliente_nombres || $operacion->cliente_apellidos)
                                                {{ trim(($operacion->cliente_nombres ?? '').' '.($operacion->cliente_apellidos ?? '')) }}
                                            @elseif ($operacion->codigo_cliente)
                                                Cliente {{ $operacion->codigo_cliente }}
                                            @else
                                                Sin cuenta vinculada
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ $operacion->canal }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex min-h-7 items-center rounded-full px-3 font-semibold {{ $claseEstado }}">
                                                {{ $operacion->etiqueta_estado }}
                                            </span>
                                            @if ($operacion->estado === 'ENTREGADO' && ! $operacion->puede_seleccionar)
                                                <span class="mt-1 block text-[10px] text-slate-500">
                                                    Pago incompleto
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if ($operacion->puede_seleccionar)
                                                <a
                                                    href="{{ route('vendedor.cambios.index', ['codigo_compra' => $operacion->codigo_compra]) }}"
                                                    class="inline-flex min-h-9 items-center justify-center rounded-lg bg-blue-600 px-4 font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                                                >
                                                    Seleccionar
                                                </a>
                                            @else
                                                <span class="inline-flex min-h-9 items-center justify-center rounded-lg bg-slate-100 px-4 font-semibold text-slate-500">
                                                    No disponible
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td
                                            colspan="5"
                                            class="px-4 py-10 text-center text-sm text-slate-500"
                                        >
                                            No se encontraron compras con esos criterios.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                            <p class="text-xs text-slate-500">
                                @if ($compras->total() > 0)
                                    Mostrando {{ $compras->firstItem() }}–{{ $compras->lastItem() }}
                                    de {{ $compras->total() }} operaciones
                                @else
                                    Sin operaciones para mostrar
                                @endif
                            </p>
                            <form
                                method="GET"
                                action="{{ route('vendedor.cambios.index') }}"
                                data-cambios-paginacion
                                class="flex items-center gap-2"
                            >
                                <input
                                    type="hidden"
                                    name="buscar"
                                    value="{{ $filtros['buscar'] ?? '' }}"
                                >
                                <input
                                    type="hidden"
                                    name="canal"
                                    value="{{ $filtros['canal'] ?? 'todos' }}"
                                >
                                <input
                                    type="hidden"
                                    name="estado"
                                    value="{{ $filtros['estado'] ?? 'todos' }}"
                                >
                                <label
                                    for="cambios-por-pagina"
                                    class="text-xs font-medium text-slate-600"
                                >
                                    Mostrar
                                </label>
                                <select
                                    id="cambios-por-pagina"
                                    name="por_pagina"
                                    data-cambios-por-pagina
                                    class="h-9 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                                    @foreach ([10, 15, 20] as $cantidadPorPagina)
                                        <option
                                            value="{{ $cantidadPorPagina }}"
                                            @selected((int) ($filtros['por_pagina'] ?? 10) === $cantidadPorPagina)
                                        >
                                            {{ $cantidadPorPagina }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="text-xs text-slate-600">por página</span>
                                <button
                                    type="submit"
                                    data-cambios-paginacion-submit
                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    Aplicar
                                </button>
                            </form>
                        </div>
                        <div data-cambios-paginacion>
                            {{ $compras->links('pagination.electrofix', [
                                'nombreElementos' => 'operaciones',
                                'mostrarResumen' => false,
                                'clasesContenedor' => 'border-0 px-0 py-0 sm:justify-end',
                            ]) }}
                        </div>
                    </div>

                    <p class="mt-4 rounded-lg bg-blue-50 px-4 py-3 text-xs text-blue-700">
                        Solo las compras en estado Entregado y pagadas completamente permiten registrar cambios.
                    </p>
                </div>
            </section>
        @else
            <p class="text-[13px] text-slate-500">
                Selecciona las unidades y sus productos de reemplazo.
            </p>

            <section
                aria-labelledby="cambios-compra-seleccionada-titulo"
                class="rounded-xl border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(8,18,38,0.09)] sm:p-6"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="cambios-compra-seleccionada-titulo" class="text-base font-bold text-slate-900">
                        Compra seleccionada
                    </h2>
                    <a
                        href="{{ route('vendedor.cambios.index') }}"
                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                    >
                        Cancelar
                    </a>
                </div>

                @if ($compra)
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs">
                        <span class="inline-flex min-h-7 items-center rounded-full bg-emerald-50 px-4 font-semibold text-emerald-700">
                            Compra encontrada
                        </span>
                        <span class="text-slate-500">
                            {{ $compra->modalidad }}
                            · {{ \Illuminate\Support\Carbon::parse($compra->fecha_hora)->format('d/m/Y') }}
                            · {{ $compra->codigo_compra }}
                        </span>
                        <span class="ml-auto text-slate-500">
                            {{ $lineas->count() }}
                            {{ $lineas->count() === 1 ? 'artículo diferente' : 'artículos diferentes' }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-slate-600">
                        @if (trim(($compra->cliente_nombres ?? '').' '.($compra->cliente_apellidos ?? '')) !== '')
                            Cliente: {{ trim($compra->cliente_nombres.' '.$compra->cliente_apellidos) }}
                            ·
                        @endif
                        Pagada completamente y entregada
                    </p>
                @else
                    <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900" role="status">
                        No se encontró una compra entregada y completamente pagada con ese código.
                    </p>
                @endif
            </section>
        @endif

        @if ($compra)
            <form
                id="configurar-cambios-form"
                method="GET"
                action="{{ route('vendedor.cambios.index') }}"
                data-cambios-configurar
            >
                <input type="hidden" name="codigo_compra" value="{{ $compra->codigo_compra }}">

                <section
                    aria-labelledby="cambios-articulos-titulo"
                    class="overflow-hidden rounded-xl border border-slate-300 bg-white shadow-[0_4px_14px_rgba(8,18,38,0.09)]"
                >
                    <div class="px-5 py-4">
                        <h2 id="cambios-articulos-titulo" class="text-base font-bold text-slate-900">
                            2. Artículos de esta compra
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Elige las unidades que deseas cambiar.
                        </p>
                    </div>

                    @if ($lineas->isEmpty())
                        <p class="px-5 pb-5 text-sm text-slate-600">
                            Esta compra ya no tiene unidades disponibles para cambiar.
                        </p>
                    @else
                        <div class="overflow-x-auto px-4 sm:px-5">
                            <table class="w-full min-w-[720px] border-separate border-spacing-0 text-left">
                                <caption class="sr-only">
                                    Artículos comprados, cantidades, precio unitario y unidades a cambiar
                                </caption>
                                <thead>
                                    <tr class="rounded-lg bg-slate-100 text-[11px] font-semibold text-slate-600">
                                        <th scope="col" class="rounded-l-lg px-3 py-3">Artículo comprado</th>
                                        <th scope="col" class="px-3 py-3">Compradas</th>
                                        <th scope="col" class="px-3 py-3">Precio/unidad</th>
                                        <th scope="col" class="rounded-r-lg px-3 py-3">A cambiar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($lineas as $linea)
                                        @php
                                            $cantidadSeleccionada = min(
                                                (int) ($filtros['unidades'][$linea->id_detalle] ?? 0),
                                                (int) $linea->unidades_disponibles_cambio,
                                            );
                                        @endphp
                                        <tr class="text-xs odd:bg-white even:bg-slate-50">
                                            <th scope="row" class="px-3 py-2 font-normal">
                                                <div class="min-w-64">
                                                    <div class="flex items-start gap-3">
                                                        <div class="flex size-[55px] shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-300 bg-white">
                                                            @if ($linea->imagen_url)
                                                                <img
                                                                    src="{{ $linea->imagen_url }}"
                                                                    alt=""
                                                                    class="size-full object-contain"
                                                                >
                                                            @else
                                                                <img
                                                                    src="{{ asset('images/cambios/articulo-generico.svg') }}"
                                                                    alt=""
                                                                    width="38"
                                                                    height="38"
                                                                >
                                                            @endif
                                                        </div>
                                                        <div class="min-w-0 flex-1">
                                                            <span class="block max-w-[440px] truncate font-semibold text-slate-900">
                                                                {{ $linea->producto_nombre }} — {{ $linea->variante_nombre }}
                                                            </span>
                                                            <span class="mt-1 block text-[11px] text-slate-500">
                                                                {{ $linea->codigo }}
                                                            </span>
                                                            @if ($linea->unidades_disponibles_cambio === 0)
                                                                <span class="mt-1 block text-[10px] font-semibold text-slate-500">
                                                                    Sin unidades elegibles
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    @foreach ($linea->cambios as $cambio)
                                                        @php
                                                            $diferenciaCambio = max(
                                                                0,
                                                                (float) $cambio->precio_reemplazo - (float) $linea->precio_unitario,
                                                            );
                                                            $idDetalleCambio = 'detalle-cambio-'.$linea->id_detalle.'-'.$cambio->id;
                                                        @endphp
                                                        <details class="group mt-3">
                                                            <summary class="flex cursor-pointer list-none flex-wrap items-center gap-2 rounded-md focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 [&::-webkit-details-marker]:hidden">
                                                                <span class="inline-flex min-h-7 items-center rounded-full bg-emerald-100 px-3 text-[11px] font-semibold text-emerald-800">
                                                                    Cambiado
                                                                    <span class="ml-1 transition-transform group-open:rotate-180" aria-hidden="true">⌄</span>
                                                                </span>
                                                                <span class="text-[11px] font-semibold text-blue-600 group-open:hidden">
                                                                    Ver detalle del cambio
                                                                </span>
                                                                <span class="hidden text-[11px] font-semibold text-blue-600 group-open:inline">
                                                                    Ocultar detalle
                                                                </span>
                                                            </summary>
                                                            <div
                                                                id="{{ $idDetalleCambio }}"
                                                                class="mt-2 flex min-w-0 items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3"
                                                            >
                                                                <div class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white">
                                                                    @if ($cambio->imagen)
                                                                        <img
                                                                            src="{{ $cambio->imagen }}"
                                                                            alt=""
                                                                            class="size-full object-contain"
                                                                        >
                                                                    @else
                                                                        <span class="text-center text-[9px] text-slate-400">
                                                                            Sin imagen
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <div class="min-w-0 flex-1">
                                                                    <p class="break-words text-xs font-semibold leading-5 text-slate-900">
                                                                        {{ $cambio->producto }} — {{ $cambio->variante }}
                                                                    </p>
                                                                    <p class="mt-1 text-[10px] text-slate-500">
                                                                        {{ $cambio->codigo }}
                                                                    </p>
                                                                    <p class="mt-1 text-[10px] font-medium text-blue-700">
                                                                        Diferencia abonada:
                                                                        Bs {{ number_format($diferenciaCambio, 2, ',', '.') }}
                                                                    </p>
                                                                </div>
                                                                <p class="shrink-0 text-right text-xs font-bold text-slate-900">
                                                                    Bs {{ number_format((float) $cambio->precio_reemplazo, 2, ',', '.') }}
                                                                </p>
                                                            </div>
                                                        </details>
                                                    @endforeach
                                                </div>
                                            </th>
                                            <td class="px-3 py-3 font-semibold text-slate-900">
                                                {{ $linea->cantidad }} ud.
                                            </td>
                                            <td class="px-3 py-3 text-slate-900">
                                                Bs {{ number_format((float) $linea->precio_unitario, 2, ',', '.') }}
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="flex h-10 w-36 items-center rounded-lg border border-slate-300">
                                                    <button
                                                        type="button"
                                                        aria-label="Reducir unidades de {{ $linea->variante_nombre }}"
                                                        data-cambios-restar
                                                        class="h-full w-10 rounded-l-lg bg-slate-50 text-lg text-slate-600 hover:bg-slate-100 disabled:text-slate-300"
                                                        @disabled($cantidadSeleccionada === 0)
                                                    >
                                                        −
                                                    </button>
                                                    <input
                                                        type="number"
                                                        name="unidades[{{ $linea->id_detalle }}]"
                                                        min="0"
                                                        max="{{ $linea->unidades_disponibles_cambio }}"
                                                        step="1"
                                                        value="{{ $cantidadSeleccionada }}"
                                                        aria-label="Unidades de {{ $linea->variante_nombre }} que se cambiarán"
                                                        data-cambios-cantidad
                                                        class="h-full min-w-0 flex-1 border-0 p-0 text-center text-xs font-semibold focus:outline-none focus:ring-0"
                                                    >
                                                    <button
                                                        type="button"
                                                        aria-label="Aumentar unidades de {{ $linea->variante_nombre }}"
                                                        data-cambios-sumar
                                                        class="h-full w-10 rounded-r-lg bg-slate-50 text-lg text-blue-600 hover:bg-slate-100 disabled:text-slate-300"
                                                        @disabled($cantidadSeleccionada >= $linea->unidades_disponibles_cambio)
                                                    >
                                                        +
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3">
                            <p class="text-xs font-semibold text-slate-900">Total de unidades seleccionadas</p>
                            <span class="inline-flex min-h-7 items-center rounded-full bg-blue-50 px-5 text-[11px] font-semibold text-blue-700">
                                {{ $totalUnidades }} {{ $totalUnidades === 1 ? 'unidad' : 'unidades' }}
                            </span>
                        </div>
                    @endif
                </section>

                @if ($cambios !== [])
                    <section class="mt-8" aria-labelledby="cambios-configurar-titulo">
                        <h2 id="cambios-configurar-titulo" class="text-xl font-bold text-slate-900">
                            3. Configurar cambios por unidad
                        </h2>
                        <div class="mt-5 space-y-3">
                            @foreach ($cambios as $indice => $cambio)
                                @php
                                    $original = $cambio['original'];
                                    $reemplazo = $cambio['reemplazo'];
                                    $candidatos = $variantesPorCambio[$cambio['clave']];
                                    $idResultados = 'resultados-reemplazo-'
                                        .str_replace(':', '-', $cambio['clave']);
                                @endphp
                                @if ($reemplazo)
                                    <input
                                        type="hidden"
                                        name="reemplazos[{{ $cambio['id_detalle_compra'] }}][{{ $cambio['unidad'] }}]"
                                        value="{{ $reemplazo->id }}"
                                    >
                                @endif
                                <article class="relative rounded-xl border border-slate-300 bg-white shadow-[0_4px_14px_rgba(8,18,38,0.09)]">
                                    <header class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-t-xl bg-slate-50 px-5 py-3">
                                        <h3 class="text-sm font-bold text-slate-900">
                                            Cambio #{{ $indice + 1 }}
                                        </h3>
                                        <p class="text-xs text-slate-500">
                                            {{ $original->producto_nombre }} — unidad
                                            {{ $cambio['unidad'] }} de {{ $original->cantidad }}
                                        </p>
                                        <span class="ml-auto inline-flex min-h-7 items-center rounded-full bg-blue-50 px-4 text-[11px] font-semibold text-blue-700">
                                            1 unidad
                                        </span>
                                    </header>

                                    <div class="grid gap-5 p-5 lg:grid-cols-[minmax(0,1fr)_1px_minmax(0,1.25fr)]">
                                        <div
                                            class="relative lg:col-start-3 lg:row-start-1"
                                            data-cambios-busqueda
                                        >
                                            <label
                                                for="buscar-reemplazo-{{ $cambio['clave'] }}"
                                                class="text-[11px] font-semibold text-slate-500"
                                            >
                                                Artículo de reemplazo
                                            </label>
                                            <div class="relative mt-2">
                                                <img
                                                    src="{{ asset('images/cambios/buscar.svg') }}"
                                                    alt=""
                                                    width="18"
                                                    height="18"
                                                    class="pointer-events-none absolute left-2.5 top-2.5"
                                                >
                                                <input
                                                    id="buscar-reemplazo-{{ $cambio['clave'] }}"
                                                    name="buscar_reemplazo[{{ $cambio['id_detalle_compra'] }}][{{ $cambio['unidad'] }}]"
                                                    type="search"
                                                    value="{{ $cambio['buscar'] }}"
                                                    maxlength="120"
                                                    placeholder="Buscar por nombre del producto..."
                                                    autocomplete="off"
                                                    aria-controls="{{ $idResultados }}"
                                                    aria-expanded="{{ $cambio['buscar'] !== '' && ! $reemplazo ? 'true' : 'false' }}"
                                                    data-cambios-url="{{ route('vendedor.cambios.reemplazos') }}"
                                                    data-cambios-codigo-compra="{{ $compra->codigo_compra }}"
                                                    data-cambios-detalle="{{ $cambio['id_detalle_compra'] }}"
                                                    data-cambios-unidad="{{ $cambio['unidad'] }}"
                                                    data-cambios-buscar
                                                    class="h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                <div
                                                    id="{{ $idResultados }}"
                                                    data-cambios-resultados
                                                    class="absolute left-0 right-0 top-full z-50 mt-1 max-h-72 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl"
                                                    @if ($cambio['buscar'] === '' || $reemplazo) hidden @endif
                                                >
                                                    <p
                                                        data-cambios-resultados-estado
                                                        role="status"
                                                        aria-live="polite"
                                                        class="px-3 py-2 text-[11px] text-slate-500"
                                                    ></p>
                                                    <div
                                                        data-cambios-resultados-lista
                                                        class="grid gap-1 p-1"
                                                    >
                                                        @if ($cambio['buscar'] !== '' && ! $reemplazo)
                                                            @forelse ($candidatos as $candidato)
                                                                <label
                                                                    class="flex items-center gap-2 rounded-lg border border-slate-200 p-2
                                                                        {{ $candidato->puede_seleccionar
                                                                            ? 'cursor-pointer hover:border-blue-400 hover:bg-blue-50/50'
                                                                            : 'cursor-not-allowed bg-slate-50 opacity-75' }}"
                                                                >
                                                                    <input
                                                                        type="radio"
                                                                        name="reemplazos[{{ $cambio['id_detalle_compra'] }}][{{ $cambio['unidad'] }}]"
                                                                        value="{{ $candidato->id }}"
                                                                        data-cambios-seleccionar
                                                                        data-cambios-producto-nombre="{{ $candidato->producto_nombre }}"
                                                                        data-cambios-nombre-variante="{{ $candidato->nombre }}"
                                                                        @disabled(! $candidato->puede_seleccionar)
                                                                        @checked((int) ($filtros['reemplazos'][$cambio['id_detalle_compra']][$cambio['unidad']] ?? 0) === (int) $candidato->id)
                                                                        class="size-4 shrink-0 accent-blue-600"
                                                                    >
                                                                    <span class="min-w-0 flex-1">
                                                                        <span class="block text-xs font-semibold leading-5 text-slate-900">
                                                                            {{ $candidato->producto_nombre ?: $candidato->nombre }}
                                                                            @if ($candidato->producto_nombre && $candidato->nombre)
                                                                                — {{ $candidato->nombre }}
                                                                            @endif
                                                                        </span>
                                                                        <span class="mt-1 block text-[10px] leading-4 text-slate-500">
                                                                            @if ($candidato->calidad)
                                                                                Calidad: {{ $candidato->calidad }}
                                                                            @endif
                                                                            @if ($candidato->modelo)
                                                                                · Modelo: {{ $candidato->modelo }}
                                                                            @endif
                                                                            · Código: {{ $candidato->codigo }}
                                                                        </span>
                                                                    </span>
                                                                    <span class="shrink-0 text-right">
                                                                        <span class="block text-xs font-semibold text-slate-900">
                                                                            Bs {{ number_format((float) $candidato->precio, 2, ',', '.') }}
                                                                        </span>
                                                                        <span class="mt-1 block text-[10px] text-emerald-700">
                                                                            {{ $candidato->unidades_disponibles }} disponibles
                                                                        </span>
                                                                        @unless ($candidato->puede_seleccionar)
                                                                            <span class="mt-1 block max-w-44 text-[10px] leading-4 text-amber-700">
                                                                                No disponible: precio inferior al producto original
                                                                            </span>
                                                                        @endunless
                                                                    </span>
                                                                </label>
                                                            @empty
                                                                <p class="rounded-lg bg-slate-50 p-3 text-[11px] text-slate-500">
                                                                    No hay productos activos y disponibles con ese nombre.
                                                                </p>
                                                            @endforelse
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <button
                                                type="submit"
                                                data-cambios-buscar-submit
                                                class="mt-2 inline-flex min-h-8 items-center justify-center rounded-lg border border-slate-300 px-3 text-[10px] font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Buscar artículo
                                            </button>
                                        </div>

                                        <div class="flex min-w-0 items-center gap-4 rounded-lg border border-slate-200 p-3 lg:col-start-1 lg:row-start-2">
                                            <div class="flex h-24 w-[102px] shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-300 bg-white">
                                                @if ($original->imagen_url)
                                                    <img
                                                        src="{{ $original->imagen_url }}"
                                                        alt=""
                                                        class="size-full object-contain"
                                                    >
                                                @else
                                                    <img
                                                        src="{{ asset('images/cambios/articulo-generico.svg') }}"
                                                        alt=""
                                                        width="38"
                                                        height="38"
                                                    >
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-[11px] font-semibold text-slate-500">Artículo original</p>
                                                <p class="mt-1 truncate text-xs font-semibold text-slate-900">
                                                    {{ $original->producto_nombre }} — {{ $original->variante_nombre }}
                                                </p>
                                                <p class="mt-1 text-[11px] text-slate-500">{{ $original->codigo }}</p>
                                                <p class="mt-3 text-xs font-medium text-slate-900">
                                                    Precio pagado: Bs {{ number_format((float) $original->precio_unitario, 2, ',', '.') }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="hidden bg-slate-200 lg:col-start-2 lg:row-start-2 lg:block"></div>

                                        <div class="flex min-w-0 items-center gap-4 rounded-lg border border-emerald-200 bg-emerald-50/60 p-3 lg:col-start-3 lg:row-start-2">
                                            <div class="flex h-24 w-[102px] shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-300 bg-white">
                                                @if ($reemplazo?->imagen_url)
                                                    <img
                                                        src="{{ $reemplazo->imagen_url }}"
                                                        alt=""
                                                        class="size-full object-contain"
                                                    >
                                                @else
                                                    <img
                                                        src="{{ asset('images/cambios/articulo-generico.svg') }}"
                                                        alt=""
                                                        width="38"
                                                        height="38"
                                                    >
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-[11px] font-semibold text-slate-500">
                                                    Artículo de reemplazo seleccionado
                                                </p>
                                                @if ($reemplazo)
                                                    <p class="mt-1 break-words text-xs font-semibold text-slate-900">
                                                        {{ $reemplazo->producto_nombre }} — {{ $reemplazo->nombre }}
                                                    </p>
                                                    <p class="mt-1 text-[11px] text-slate-500">
                                                        {{ $reemplazo->codigo }}
                                                    </p>
                                                    <p class="mt-3 text-xs font-medium text-slate-900">
                                                        Bs {{ number_format((float) $reemplazo->precio, 2, ',', '.') }}
                                                        · Disponible: {{ $reemplazo->unidades_disponibles }} unidades
                                                    </p>
                                                @else
                                                    <p class="mt-1 text-xs text-slate-500">
                                                        Selecciona un producto de la búsqueda.
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-span-full flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                            <fieldset class="flex flex-wrap items-center gap-2">
                                                <legend class="mr-1 text-xs font-semibold text-slate-900">
                                                    Condición devuelta:
                                                </legend>
                                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg border border-blue-600 bg-blue-50 px-4 text-[11px] font-semibold text-blue-700 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                                                    <input
                                                        type="radio"
                                                        name="condiciones[{{ $cambio['id_detalle_compra'] }}][{{ $cambio['unidad'] }}]"
                                                        value="APTO"
                                                        @checked($cambio['condicion'] === 'APTO')
                                                        class="accent-blue-600"
                                                    >
                                                    Apto
                                                </label>
                                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-4 text-[11px] font-semibold text-slate-600 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-700">
                                                    <input
                                                        type="radio"
                                                        name="condiciones[{{ $cambio['id_detalle_compra'] }}][{{ $cambio['unidad'] }}]"
                                                        value="DEFECTO_ORIGEN"
                                                        @checked($cambio['condicion'] === 'DEFECTO_ORIGEN')
                                                        class="accent-blue-600"
                                                    >
                                                    Defecto de origen
                                                </label>
                                            </fieldset>

                                            <p class="ml-auto text-xs font-semibold text-slate-500">
                                                Diferencia
                                                <strong class="ml-3 text-xl font-bold text-blue-600">
                                                    @if ($cambio['diferencia_centavos'] !== null)
                                                        {{ $cambio['diferencia_centavos'] === 0 ? 'Bs 0' : '+ Bs '.number_format($cambio['diferencia_centavos'] / 100, 2, ',', '.') }}
                                                    @else
                                                        —
                                                    @endif
                                                </strong>
                                            </p>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                    <button
                        type="submit"
                        data-cambios-actualizar
                        class="mt-3 inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Actualizar selección
                    </button>

                    <section class="mt-5 overflow-hidden rounded-xl border border-slate-300 bg-white shadow-[0_4px_14px_rgba(8,18,38,0.09)]">
                        <div class="p-5">
                            <h2 class="text-lg font-bold text-slate-900">4. Resumen de cambios</h2>
                            @if (! $puedeConfirmar)
                                <p class="mt-3 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                                    Busca y selecciona un artículo disponible por cada unidad para continuar.
                                </p>
                            @else
                                <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_266px]">
                                    <ul class="divide-y divide-slate-100">
                                        @foreach ($cambios as $indice => $cambio)
                                            <li class="flex flex-wrap justify-between gap-3 py-2 text-xs">
                                                <span class="font-medium text-slate-900">
                                                    #{{ $indice + 1 }} · {{ $cambio['original']->producto_nombre }}
                                                    ({{ $cambio['original']->variante_nombre }})
                                                    → {{ $cambio['reemplazo']->producto_nombre }}
                                                    ({{ $cambio['reemplazo']->nombre }})
                                                </span>
                                                <span class="font-semibold text-slate-900">
                                                    Bs {{ number_format($cambio['diferencia_centavos'] / 100, 2, ',', '.') }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <div class="rounded-xl border border-blue-600 bg-blue-50 p-4 text-blue-700">
                                        <p class="text-xs font-semibold">Total adicional</p>
                                        <p class="mt-1 text-3xl font-bold">
                                            Bs {{ number_format($totalDiferenciaCentavos / 100, 2, ',', '.') }}
                                        </p>
                                        <p class="mt-2 text-[11px] text-slate-500">
                                            {{ count($cambios) }} cambios · {{ $totalUnidades }} unidades
                                        </p>
                                    </div>
                                </div>
                            @endif

                            <div class="mt-5 flex items-start gap-3 rounded-lg bg-amber-50 p-3 text-[11px] text-amber-800">
                                <img
                                    src="{{ asset('images/cambios/advertencia.svg') }}"
                                    alt=""
                                    width="20"
                                    height="20"
                                    class="shrink-0"
                                >
                                <p>
                                    Solo cambios por valor igual o superior · Sin reembolsos ·
                                    No se aceptan daños causados por el cliente.
                                </p>
                            </div>

                            <div class="mt-5 flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                                <a
                                    href="{{ route('vendedor.cambios.index') }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-5 text-xs font-semibold text-slate-800 hover:bg-slate-50"
                                >
                                    Cancelar
                                </a>
                                @if ($puedeConfirmar && $totalDiferenciaCentavos > 0)
                                    <button
                                        type="submit"
                                        name="cobro"
                                        value="1"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                                    >
                                        Continuar al cobro
                                    </button>
                                @elseif ($puedeConfirmar)
                                    <button
                                        type="submit"
                                        form="confirmar-cambios-form"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                                    >
                                        Confirmar cambios
                                    </button>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif
            </form>

            @if ($puedeConfirmar)
                <form
                    id="confirmar-cambios-form"
                    method="POST"
                    action="{{ route('vendedor.cambios.store') }}"
                    data-cambios-confirmar
                    class="hidden"
                >
                    @csrf
                    <input type="hidden" name="codigo_compra" value="{{ $compra->codigo_compra }}">
                    <input type="hidden" name="nonce" value="{{ old('nonce', $nonce) }}">
                    @foreach ($cambios as $indice => $cambio)
                        <input
                            type="hidden"
                            name="cambios[{{ $indice }}][id_detalle_compra]"
                            value="{{ $cambio['id_detalle_compra'] }}"
                        >
                        <input
                            type="hidden"
                            name="cambios[{{ $indice }}][id_variante_reemplazo]"
                            value="{{ $cambio['reemplazo']->id }}"
                        >
                        <input
                            type="hidden"
                            name="cambios[{{ $indice }}][condicion_devuelto]"
                            value="{{ $cambio['condicion'] }}"
                        >
                    @endforeach
                </form>
            @endif
        @endif

        @if ($dialogoCobro)
            <dialog
                id="cobro-cambios-dialog"
                open
                data-open-on-load="true"
                aria-labelledby="cobro-cambios-titulo"
                class="fixed inset-0 z-50 m-auto max-h-[min(92vh,720px)] w-[calc(100%-2rem)] max-w-[432px] overflow-y-auto rounded-xl border-0 bg-white p-5 text-slate-900 shadow-2xl backdrop:bg-slate-900/50 sm:p-6"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="cobro-cambios-titulo" class="text-lg font-bold">
                            Cobrar diferencias de los cambios
                        </h2>
                        <p class="mt-1 text-[11px] text-slate-500">
                            {{ $compra->codigo_compra }} · {{ count($cambios) }} cambios · {{ $totalUnidades }} unidades
                        </p>
                    </div>
                    <button
                        type="button"
                        data-cerrar-dialogo
                        aria-label="Cerrar"
                        class="rounded p-1 text-xl leading-none text-slate-500 hover:bg-slate-100"
                    >
                        ×
                    </button>
                </div>

                <div class="mt-5 border-t border-slate-200 pt-3">
                    <h3 class="text-xs font-semibold">Resumen de diferencias</h3>
                    <ul class="mt-2 space-y-2">
                        @foreach ($cambios as $indice => $cambio)
                            @if ($cambio['diferencia_centavos'] > 0)
                                <li class="flex justify-between gap-3 text-[11px]">
                                    <span>
                                        Cambio #{{ $indice + 1 }} · {{ $cambio['original']->producto_nombre }}
                                        ({{ $cambio['original']->variante_nombre }})
                                        → {{ $cambio['reemplazo']->producto_nombre }}
                                        ({{ $cambio['reemplazo']->nombre }})
                                    </span>
                                    <strong class="shrink-0">
                                        Bs {{ number_format($cambio['diferencia_centavos'] / 100, 2, ',', '.') }}
                                    </strong>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                <div class="mt-4 rounded-lg border border-blue-600 bg-blue-50 p-3 text-blue-700">
                    <p class="text-[11px]">Total de diferencias</p>
                    <p class="mt-1 text-2xl font-bold">
                        Bs {{ number_format($totalDiferenciaCentavos / 100, 2, ',', '.') }}
                    </p>
                </div>

                <form
                    id="cobrar-cambios-form"
                    method="POST"
                    action="{{ route('vendedor.cambios.store') }}"
                    data-cambios-confirmar
                    class="mt-4"
                >
                    @csrf
                    <input type="hidden" name="codigo_compra" value="{{ $compra->codigo_compra }}">
                    <input type="hidden" name="nonce" value="{{ old('nonce', $nonce) }}">
                    @foreach ($cambios as $indice => $cambio)
                        <input
                            type="hidden"
                            name="cambios[{{ $indice }}][id_detalle_compra]"
                            value="{{ $cambio['id_detalle_compra'] }}"
                        >
                        <input
                            type="hidden"
                            name="cambios[{{ $indice }}][id_variante_reemplazo]"
                            value="{{ $cambio['reemplazo']->id }}"
                        >
                        <input
                            type="hidden"
                            name="cambios[{{ $indice }}][condicion_devuelto]"
                            value="{{ $cambio['condicion'] }}"
                        >
                    @endforeach

                    <fieldset>
                        <legend class="text-xs font-semibold">Método de pago</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            <label class="flex min-h-[58px] cursor-pointer items-center gap-3 rounded-lg border border-blue-600 bg-blue-50 p-3 has-[:checked]:ring-1 has-[:checked]:ring-blue-600">
                                <input
                                    type="radio"
                                    name="metodo_pago"
                                    value="EFECTIVO"
                                    checked
                                    class="accent-blue-600"
                                >
                                <span class="text-[11px] font-semibold">
                                    Efectivo
                                    <small class="mt-1 block font-normal text-slate-500">Seleccionado</small>
                                </span>
                            </label>
                            <label class="flex min-h-[58px] cursor-pointer items-center gap-3 rounded-lg border border-slate-300 p-3 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                                <input
                                    type="radio"
                                    name="metodo_pago"
                                    value="QR"
                                    class="accent-blue-600"
                                >
                                <span class="text-[11px] font-semibold">
                                    QR presencial
                                    <small class="mt-1 block font-normal text-slate-500">Seleccionar</small>
                                </span>
                            </label>
                        </div>
                    </fieldset>

                    <label class="mt-4 block text-[11px] font-semibold" for="monto-recibido-cambio">
                        Monto recibido (Bs)
                        <input
                            id="monto-recibido-cambio"
                            name="monto_recibido"
                            type="number"
                            inputmode="decimal"
                            min="0.01"
                            step="0.01"
                            value="{{ number_format($totalDiferenciaCentavos / 100, 2, '.', '') }}"
                            required
                            class="mt-2 h-10 w-full rounded-lg border border-slate-300 px-3 text-xs font-normal focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                        >
                    </label>

                    <label class="mt-4 block text-[11px] font-semibold" for="observacion-cambio">
                        Observación (opcional)
                        <textarea
                            id="observacion-cambio"
                            name="observacion"
                            maxlength="500"
                            rows="2"
                            placeholder="Información adicional sobre el cobro..."
                            class="mt-2 w-full resize-y rounded-lg border border-slate-300 px-3 py-2 text-xs font-normal focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                        ></textarea>
                    </label>

                    <label class="mt-3 flex items-center gap-2 rounded-lg bg-emerald-50 p-3 text-[10px] font-semibold text-emerald-700">
                        <input
                            type="checkbox"
                            name="pago_verificado"
                            value="1"
                            required
                            class="size-4 accent-emerald-600"
                        >
                        Verifica el cobro antes de confirmar los cambios.
                    </label>

                    <div class="mt-4 flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            data-cerrar-dialogo
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 text-[11px] font-semibold hover:bg-slate-50"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-4 text-[11px] font-semibold text-white hover:bg-blue-700"
                        >
                            Confirmar cobro y cambios
                        </button>
                    </div>
                </form>
            </dialog>
        @endif

        @if ($errorDisponibilidad)
            <dialog
                id="disponibilidad-cambios-dialog"
                open
                data-open-on-load="true"
                aria-labelledby="disponibilidad-cambios-titulo"
                class="fixed inset-0 z-50 m-auto w-[calc(100%-2rem)] max-w-[490px] rounded-xl border-0 bg-white p-6 text-slate-900 shadow-2xl backdrop:bg-slate-900/50"
            >
                <h2 id="disponibilidad-cambios-titulo" class="text-lg font-bold">
                    No hay disponibilidad suficiente
                </h2>
                <p class="mt-3 text-xs text-slate-500">
                    Selecciona otro artículo de reemplazo o revisa la cantidad disponible.
                </p>
                <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-950">
                    <p class="font-semibold">Producto seleccionado</p>
                    <p class="mt-2">{{ $errors->first('disponibilidad') }}</p>
                </div>
                <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        data-cerrar-dialogo
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-5 text-xs font-semibold hover:bg-slate-50"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        data-cerrar-dialogo
                        data-cambios-revisar
                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        Revisar cambios
                    </button>
                </div>
            </dialog>
        @endif
    </div>
@endsection

@push('scripts')
    @vite('resources/js/cambios.js')
@endpush
