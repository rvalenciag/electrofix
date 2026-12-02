@extends('layouts.panel')

@section('title', 'Inventario')
@section('panel_heading', 'Inventario')

@section('content')
    @php
        $filtrosActuales = array_filter([
            'buscar' => $filtros['buscar'] ?? null,
            'categoria' => $filtros['categoria'] ?? null,
            'estado' => ($filtros['estado'] ?? 'todos') !== 'todos'
                ? ($filtros['estado'] ?? null)
                : null,
            'orden' => ($filtros['orden'] ?? 'nombre') !== 'nombre'
                ? ($filtros['orden'] ?? null)
                : null,
            'por_pagina' => (int) ($filtros['por_pagina'] ?? 10) !== 10
                ? ($filtros['por_pagina'] ?? null)
                : null,
        ], fn ($valor) => $valor !== null && $valor !== '');
    @endphp

    <div class="w-full space-y-5 pt-5">
        @if (session('status'))
            <div
                role="status"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div
                role="alert"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                <p class="font-semibold">No se pudo registrar el movimiento.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p
            class="sr-only"
            role="status"
            aria-live="polite"
            data-inventario-estado
        ></p>

        <div data-inventario-listado>
            <section
                aria-label="Resumen del inventario"
                class="grid gap-4 md:grid-cols-3"
            >
                <article class="flex min-h-[115px] items-start justify-between rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                    <div>
                        <h2 class="text-[13px] font-semibold text-slate-500">Artículos registrados</h2>
                        <p class="mt-2 text-[31px] font-bold leading-none text-slate-900">
                            {{ $totalArticulos }}
                        </p>
                        <p class="mt-2 text-[11px] text-blue-700">Con o sin existencias</p>
                    </div>
                    <span class="flex size-8 items-center justify-center rounded-[9px] bg-blue-50">
                        <img
                            src="{{ asset('images/vendedor/inventario/articulos.svg') }}"
                            alt=""
                            width="18"
                            height="18"
                        >
                    </span>
                </article>

                <article class="flex min-h-[115px] items-start justify-between rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                    <div>
                        <h2 class="text-[13px] font-semibold text-slate-500">Stock bajo</h2>
                        <p class="mt-2 text-[31px] font-bold leading-none text-slate-900">
                            {{ $stockBajo }}
                        </p>
                        <p class="mt-2 text-[11px] text-amber-700">Disponibilidad ≤ mínimo configurado</p>
                    </div>
                    <span class="flex size-8 items-center justify-center rounded-[9px] bg-amber-50">
                        <img
                            src="{{ asset('images/vendedor/inventario/stock-bajo.svg') }}"
                            alt=""
                            width="18"
                            height="18"
                        >
                    </span>
                </article>

                <article class="flex min-h-[115px] items-start justify-between rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                    <div>
                        <h2 class="text-[13px] font-semibold text-slate-500">Agotados</h2>
                        <p class="mt-2 text-[31px] font-bold leading-none text-slate-900">
                            {{ $agotados }}
                        </p>
                        <p class="mt-2 text-[11px] text-red-600">Sin disponibilidad para nuevas ventas</p>
                    </div>
                    <span class="flex size-8 items-center justify-center rounded-[9px] bg-red-50">
                        <img
                            src="{{ asset('images/vendedor/inventario/agotados.svg') }}"
                            alt=""
                            width="18"
                            height="18"
                        >
                    </span>
                </article>
            </section>

            <form
                id="filtros-inventario-form"
                method="GET"
                action="{{ route('vendedor.inventario.index') }}"
                data-inventario-filtros
                class="mt-5 grid gap-3 rounded-xl border border-slate-300 bg-white p-4 md:grid-cols-2 xl:grid-cols-[minmax(240px,1fr)_190px_190px_190px_auto]"
            >
                <div class="relative">
                    <label
                        for="buscar-inventario"
                        class="sr-only"
                    >
                        Buscar artículo, nombre, modelo o código
                    </label>
                    <span class="pointer-events-none absolute left-3 top-3">
                        <img
                            src="{{ asset('images/vendedor/inventario/buscar.svg') }}"
                            alt=""
                            width="20"
                            height="20"
                        >
                    </span>
                    <input
                        id="buscar-inventario"
                        name="buscar"
                        type="search"
                        value="{{ $filtros['buscar'] ?? '' }}"
                        maxlength="160"
                        placeholder="Buscar artículo, nombre o código..."
                        data-inventario-buscar
                        class="h-11 w-full rounded-lg border border-slate-300 py-2 pl-11 pr-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>

                <div>
                    <label
                        for="filtro-estado-inventario"
                        class="sr-only"
                    >
                        Filtrar por estado del inventario
                    </label>
                    <select
                        id="filtro-estado-inventario"
                        name="estado"
                        data-inventario-filtro
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="todos" @selected(($filtros['estado'] ?? 'todos') === 'todos')>
                            Estado: todos
                        </option>
                        <option value="stock_bajo" @selected(($filtros['estado'] ?? '') === 'stock_bajo')>
                            Stock bajo
                        </option>
                        <option value="agotado" @selected(($filtros['estado'] ?? '') === 'agotado')>
                            Agotado
                        </option>
                        <option value="ACTIVO" @selected(($filtros['estado'] ?? '') === 'ACTIVO')>
                            Variante activa
                        </option>
                        <option value="INACTIVO" @selected(($filtros['estado'] ?? '') === 'INACTIVO')>
                            Variante inactiva
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="filtro-categoria-inventario"
                        class="sr-only"
                    >
                        Filtrar por categoría
                    </label>
                    <select
                        id="filtro-categoria-inventario"
                        name="categoria"
                        data-inventario-filtro
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="">Categoría: todas</option>
                        @foreach ($categorias as $categoria)
                            <option
                                value="{{ $categoria->id }}"
                                @selected((string) ($filtros['categoria'] ?? '') === (string) $categoria->id)
                            >
                                {{ $categoria->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label
                        for="orden-inventario"
                        class="sr-only"
                    >
                        Ordenar inventario
                    </label>
                    <select
                        id="orden-inventario"
                        name="orden"
                        data-inventario-filtro
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="nombre" @selected(($filtros['orden'] ?? 'nombre') === 'nombre')>
                            Ordenar: nombre
                        </option>
                        <option value="stock_menor" @selected(($filtros['orden'] ?? '') === 'stock_menor')>
                            Menor disponibilidad
                        </option>
                        <option value="stock_mayor" @selected(($filtros['orden'] ?? '') === 'stock_mayor')>
                            Mayor disponibilidad
                        </option>
                    </select>
                </div>

                <div class="flex items-center gap-3">
                    @if ($filtrosActuales !== [])
                        <a
                            href="{{ route('vendedor.inventario.index') }}"
                            class="text-xs font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-900"
                        >
                            Limpiar
                        </a>
                    @endif
                </div>
            </form>

            <section
                aria-labelledby="inventario-titulo"
                class="mt-5 overflow-hidden rounded-xl border border-slate-300 bg-white shadow-[0_4px_14px_rgba(8,15,36,0.09)]"
                data-inventario-resultados
                data-result-count="{{ $variantes->total() }}"
            >
                <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                    <h2
                        id="inventario-titulo"
                        class="text-base font-bold text-slate-900"
                    >
                        Inventario de artículos
                    </h2>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Existencias físicas/comerciales según el registro de stock.
                    </p>
                </div>

                @if ($variantes->isEmpty())
                    <div class="px-4 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700">
                            @if (($filtros['buscar'] ?? '') !== '' || ! empty($filtros['categoria'])
                                || ($filtros['estado'] ?? 'todos') !== 'todos')
                                No se encontraron artículos con esos filtros.
                            @else
                                Aún no hay artículos registrados.
                            @endif
                        </p>
                        @if ($filtrosActuales !== [])
                            <a
                                href="{{ route('vendedor.inventario.index') }}"
                                class="mt-2 inline-block text-xs font-semibold text-blue-700 underline underline-offset-4"
                            >
                                Limpiar filtros
                            </a>
                        @endif
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1040px] border-separate border-spacing-0 text-left">
                            <caption class="sr-only">
                                Variantes con stock físico/comercial, unidades reservadas, QR pendientes,
                                disponibilidad, mínimo y acción para registrar un movimiento
                            </caption>
                            <thead>
                                <tr class="bg-slate-100 text-[11px] font-semibold text-slate-600">
                                    <th scope="col" class="px-4 py-3">Artículo</th>
                                    <th scope="col" class="px-3 py-3">Físico</th>
                                    <th scope="col" class="px-3 py-3">Reservado</th>
                                    <th scope="col" class="px-3 py-3">QR pend.</th>
                                    <th scope="col" class="px-3 py-3">Disponible</th>
                                    <th scope="col" class="px-3 py-3">Mín.</th>
                                    <th scope="col" class="px-3 py-3 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($variantes as $variante)
                                    @php
                                        $imagen = $variante->imagenes->first();
                                        $disponible = (int) $variante->unidades_disponibles;
                                        $stockBajoVariante = (int) $variante->stock_minimo > 0
                                            && $disponible <= (int) $variante->stock_minimo;
                                        $agotadoVariante = $disponible <= 0;
                                    @endphp
                                    <tr class="text-xs odd:bg-white even:bg-slate-50">
                                        <th scope="row" class="px-4 py-2 font-normal">
                                            <div class="flex min-w-64 items-center gap-3">
                                                <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                                    @if ($imagen)
                                                        <img
                                                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($imagen->ruta_url) }}"
                                                            alt="Fotografía de {{ $variante->producto->nombre }} — {{ $variante->nombre }}"
                                                            class="size-full object-contain"
                                                        >
                                                    @else
                                                        <span
                                                            class="text-[10px] font-semibold text-slate-400"
                                                            aria-hidden="true"
                                                        >
                                                            EF
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="max-w-72 truncate font-semibold text-slate-900">
                                                        {{ $variante->producto->nombre }} — {{ $variante->nombre }}
                                                    </p>
                                                    <p class="mt-1 max-w-72 truncate text-[11px] text-slate-500">
                                                        {{ $variante->codigo }}
                                                    </p>
                                                    <span
                                                        @class([
                                                            'mt-1 inline-flex min-h-5 items-center rounded-full px-2.5 text-[10px] font-semibold',
                                                            'bg-red-50 text-red-700' => $agotadoVariante,
                                                            'bg-amber-50 text-amber-700' => ! $agotadoVariante && $stockBajoVariante,
                                                            'bg-emerald-50 text-emerald-700' => ! $agotadoVariante && ! $stockBajoVariante,
                                                        ])
                                                    >
                                                        {{ $agotadoVariante ? 'Agotado' : ($stockBajoVariante ? 'Stock bajo' : 'Normal') }}
                                                    </span>
                                                    @if ($variante->qr_inicial_vencido)
                                                        <p class="mt-1 text-[10px] font-semibold text-red-700">
                                                            QR vencido: requiere conciliación
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>
                                        </th>
                                        <td class="px-3 py-3 font-semibold text-slate-900">
                                            {{ $variante->stock }}
                                        </td>
                                        <td class="px-3 py-3 text-slate-600">
                                            {{ $variante->unidades_reservadas }}
                                        </td>
                                        <td class="px-3 py-3 text-slate-600">
                                            {{ $variante->qr_pendientes }}
                                        </td>
                                        <td class="px-3 py-3 font-medium text-blue-700">
                                            {{ $disponible }}
                                        </td>
                                        <td class="px-3 py-3 text-slate-600">
                                            {{ (int) $variante->stock_minimo > 0
                                                ? $variante->stock_minimo
                                                : 'Sin configurar' }}
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            <a
                                                href="{{ route('vendedor.inventario.index', [...$filtrosActuales, 'movimiento' => $variante->id]) }}"
                                                class="inline-flex min-h-8 items-center justify-center rounded-lg bg-blue-600 px-3 text-[10px] font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                                            >
                                                <span aria-hidden="true">＋</span>
                                                Registrar movimiento
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div
                    class="border-t border-slate-200 px-4 py-4 sm:px-5"
                    data-inventario-paginacion
                >
                    {{ $variantes->links('pagination.electrofix', [
                        'nombreElementos' => 'artículos',
                        'mostrarCantidadPorPagina' => true,
                        'formularioFiltro' => 'filtros-inventario-form',
                    ]) }}
                </div>
            </section>
        </div>
    </div>

    @if ($varianteMovimiento)
        @php
            $stockActual = (int) $varianteMovimiento->stock;
            $unidadesDisponibles = (int) $varianteMovimiento->unidades_disponibles;
            $qrInicialVencido = (bool) $varianteMovimiento->qr_inicial_vencido;
        @endphp
        <dialog
            id="dialog-movimiento-inventario"
            open
            data-open-on-load="true"
            aria-labelledby="movimiento-inventario-titulo"
            class="fixed inset-0 z-50 m-0 ml-auto h-full max-h-full w-full max-w-[510px] overflow-y-auto rounded-none border-0 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/40"
        >
            <div class="flex min-h-full flex-col p-5 sm:p-7">
                <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                    <h2
                        id="movimiento-inventario-titulo"
                        class="text-lg font-bold"
                    >
                        Registrar movimientos
                    </h2>
                    <a
                        href="{{ route('vendedor.inventario.index', $filtrosActuales) }}"
                        aria-label="Cerrar"
                        class="rounded p-1 text-xl leading-none text-slate-500 hover:bg-slate-100 focus:outline-2 focus:outline-blue-600"
                    >
                        ×
                    </a>
                </div>

                <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-white">
                            @if ($varianteMovimiento->imagenes->first())
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($varianteMovimiento->imagenes->first()->ruta_url) }}"
                                    alt="Fotografía de {{ $varianteMovimiento->producto->nombre }} — {{ $varianteMovimiento->nombre }}"
                                    class="size-full object-contain"
                                >
                            @else
                                <span class="text-[10px] font-semibold text-slate-400" aria-hidden="true">EF</span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold">
                                {{ $varianteMovimiento->producto->nombre }} — {{ $varianteMovimiento->nombre }}
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">{{ $varianteMovimiento->codigo }}</p>
                            <p class="mt-1 text-[10px] font-semibold text-emerald-700">
                                Stock actual: {{ $stockActual }} unidades
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">
                                Reservadas: {{ $varianteMovimiento->unidades_reservadas }}
                                · QR pendiente: {{ $varianteMovimiento->qr_pendientes }}
                                · Disponible: {{ $unidadesDisponibles }}
                            </p>
                        </div>
                    </div>
                </div>

                @if ($qrInicialVencido)
                    <p
                        role="alert"
                        class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"
                    >
                        Hay un pago QR inicial vencido sin procesar. Los ajustes quedan bloqueados
                        hasta conciliarlo; una entrada de mercadería sí puede registrarse.
                    </p>
                @endif

                <form
                    id="form-movimiento-inventario"
                    method="POST"
                    action="{{ route('vendedor.inventario.movimientos.store', $varianteMovimiento->id) }}"
                    class="mt-6 flex flex-1 flex-col"
                    data-inventario-movimiento
                    data-stock-actual="{{ $stockActual }}"
                    data-disponible="{{ $unidadesDisponibles }}"
                    data-qr-pendiente="{{ (int) $varianteMovimiento->qr_pendientes }}"
                    data-qr-vencido="{{ $qrInicialVencido ? 'true' : 'false' }}"
                >
                    @csrf
                    @foreach ($filtrosActuales as $nombre => $valor)
                        <input
                            type="hidden"
                            name="{{ $nombre }}"
                            value="{{ $valor }}"
                        >
                    @endforeach
                    <section aria-labelledby="recepcion-inventario-titulo">
                        <h3 id="recepcion-inventario-titulo" class="text-xs font-semibold">
                            Recepción de mercancía
                        </h3>
                        <p class="mt-1 text-[10px] text-slate-500">Registra las cantidades de la nueva entrega.</p>
                        <div class="mt-3 grid gap-2">
                            @foreach ([
                                'unidades_recibidas' => ['Unidades recibidas', 'Total de unidades que llegan', 0, 2147483647],
                                'danadas_entrega' => ['Dañadas de la entrega', 'Se descuentan de las recibidas', 0, 2147483647],
                            ] as $campo => [$etiqueta, $ayuda, $minimo, $maximo])
                                <label class="grid grid-cols-[1fr_76px] items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-[11px] font-semibold">
                                    <span>{{ $etiqueta }}<small class="mt-1 block font-normal text-slate-500">{{ $ayuda }}</small></span>
                                    <input
                                        name="{{ $campo }}"
                                        type="number"
                                        inputmode="numeric"
                                        min="{{ $minimo }}"
                                        max="{{ $maximo }}"
                                        step="1"
                                        value="{{ old($campo, 0) }}"
                                        required
                                        data-inventario-campo="{{ $campo }}"
                                        aria-label="{{ $etiqueta }}"
                                        class="h-10 w-full rounded-lg border border-slate-300 text-center text-sm"
                                    >
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-[10px] font-semibold text-blue-700" data-inventario-ingreso-vendible>
                            Ingreso vendible de esta entrega: 0 unidades
                        </p>
                    </section>

                    <section class="mt-4 border-t border-slate-200 pt-4" aria-labelledby="correcciones-inventario-titulo">
                        <h3 id="correcciones-inventario-titulo" class="text-xs font-semibold">
                            Correcciones del inventario existente
                        </h3>
                        <p class="mt-1 text-[10px] text-slate-500">Para diferencias o daños de lo ya registrado.</p>
                        <div class="mt-3 grid gap-2">
                            @foreach ([
                                'ajuste' => ['Ajuste (+/−)', 'Positivo suma; negativo resta', -2147483648, 2147483647],
                                'merma_existente' => ['Daño / merma existente', 'Productos ya almacenados que se dañan', 0, 2147483647],
                            ] as $campo => [$etiqueta, $ayuda, $minimo, $maximo])
                                <label class="grid grid-cols-[1fr_76px] items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-[11px] font-semibold">
                                    <span>{{ $etiqueta }}<small class="mt-1 block font-normal text-slate-500">{{ $ayuda }}</small></span>
                                    <input
                                        name="{{ $campo }}"
                                        type="number"
                                        inputmode="numeric"
                                        min="{{ $minimo }}"
                                        max="{{ $maximo }}"
                                        step="1"
                                        value="{{ old($campo, 0) }}"
                                        required
                                        data-inventario-campo="{{ $campo }}"
                                        aria-label="{{ $etiqueta }}"
                                        class="h-10 w-full rounded-lg border border-slate-300 text-center text-sm"
                                    >
                                </label>
                            @endforeach
                        </div>
                    </section>

                    <div class="mt-4 rounded-lg bg-blue-50 p-3" aria-live="polite" aria-atomic="true">
                        <p class="text-[10px] font-semibold text-blue-700">Stock comercial resultante (estimado)</p>
                        <p class="mt-1 text-xl font-bold text-blue-700" data-inventario-stock-resultante>{{ $stockActual }} unidades</p>
                        <p class="mt-1 text-[10px] text-slate-500" data-inventario-resumen>{{ $stockActual }} actuales</p>
                    </div>
                    <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-[10px] text-slate-600" data-inventario-numero-movimientos>
                        Cada campo distinto de 0 genera su propio movimiento.
                    </p>
                    <p
                        role="status"
                        aria-live="polite"
                        data-inventario-validacion
                        class="mt-2 text-[10px] text-red-700"
                    ></p>
                    @if ($errors->any())
                        <p role="alert" class="mt-3 text-xs text-red-700">{{ $errors->first() }}</p>
                    @endif
                    <p
                        role="alert"
                        hidden
                        data-inventario-error
                        class="mt-3 text-xs text-red-700"
                    ></p>

                    <div class="mt-auto flex flex-col gap-2 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
                        <a
                            href="{{ route('vendedor.inventario.index', $filtrosActuales) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 disabled:cursor-not-allowed disabled:bg-slate-400"
                            data-inventario-confirmar
                            disabled
                        >
                            Guardar movimientos
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif
@endsection
