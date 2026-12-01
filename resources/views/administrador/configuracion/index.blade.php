@extends('layouts.panel')

@section('title', 'Configuración del sistema')
@section('panel_heading', 'Configuración del sistema')

@section('content')
    @php
        $filtrosActuales = array_filter([
            'buscar' => $filtros['buscar'] ?? null,
            'estado' => ($filtros['estado'] ?? 'todos') !== 'todos'
                ? ($filtros['estado'] ?? null)
                : null,
            'por_pagina' => (int) ($filtros['por_pagina'] ?? 10) !== 10
                ? ($filtros['por_pagina'] ?? null)
                : null,
        ], fn ($valor) => $valor !== null && $valor !== '');
    @endphp

    <div class="w-full space-y-[23px] pt-5">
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
                <p class="font-semibold">No se pudo guardar la configuración.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section
            aria-labelledby="plazo-reserva-titulo"
            class="grid min-h-[135px] gap-5 rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] sm:p-4 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.9fr)] lg:items-center"
        >
            <div>
                <div class="flex items-start gap-3">
                    <span class="flex size-[38px] shrink-0 items-center justify-center rounded-[10px] bg-blue-50">
                        <img
                            src="{{ asset('images/admin/configuracion/reloj.svg') }}"
                            alt=""
                            width="21"
                            height="21"
                        >
                    </span>
                    <div>
                        <h2 id="plazo-reserva-titulo" class="text-[17px] font-bold text-slate-900">
                            Plazo de vigencia de reservas
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Se aplicará a nuevas reservas con saldo pendiente.
                        </p>
                    </div>
                </div>

                <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs font-semibold text-blue-700">
                    @if ($configuracion)
                        Configuración actual:
                        {{ $configuracion->plazo_vigencia_reserva }} horas
                        ({{ number_format($configuracion->plazo_vigencia_reserva / 24, 0) }} días)
                    @else
                        Configuración no inicializada.
                        Ejecute <code>php artisan configuracion:inicializar</code> de forma explícita.
                    @endif
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('admin.configuracion.plazo.update') }}"
                data-confirm-change
                data-confirm-label="plazo de vigencia de reserva"
                data-confirm-current="{{ $configuracion?->plazo_vigencia_reserva }}"
                class="grid gap-3 sm:grid-cols-[minmax(120px,180px)_minmax(180px,1fr)] sm:items-start"
            >
                @csrf
                @method('PUT')
                <div>
                    <label
                        for="plazo-vigencia-reserva"
                        class="mb-1.5 block text-xs font-semibold text-slate-900"
                    >
                        Nuevo plazo (horas)
                    </label>
                    <input
                        id="plazo-vigencia-reserva"
                        name="plazo_vigencia_reserva"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        max="2147483647"
                        step="1"
                        value="{{ old('plazo_vigencia_reserva', $configuracion?->plazo_vigencia_reserva) }}"
                        required
                        @disabled(! $configuracion)
                        aria-describedby="plazo-ayuda"
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 disabled:bg-slate-100"
                    >
                    <span id="plazo-ayuda" class="sr-only">
                        Ingresa un número entero positivo de horas.
                    </span>
                </div>
                <button
                    type="submit"
                    @disabled(! $configuracion)
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 disabled:cursor-not-allowed disabled:bg-slate-400 sm:mt-6"
                >
                    Guardar nuevo plazo
                </button>
            </form>
        </section>

        <section
            aria-labelledby="stock-minimo-titulo"
            class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] sm:p-[19px]"
        >
            <h2 id="stock-minimo-titulo" class="text-lg font-bold text-slate-900">
                Gestión de stock mínimo
            </h2>

            <div
                class="mt-[31px] grid gap-4 md:grid-cols-3"
                aria-label="Resumen de stock mínimo"
            >
                <article class="flex min-h-[103px] items-start justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-[0_3px_10px_rgba(8,15,36,0.06)]">
                    <div>
                        <h3 class="text-xs font-semibold leading-[18px] text-slate-500">Total de artículos</h3>
                        <p class="mt-1 text-[26px] font-bold leading-[31px] text-slate-900">{{ $totalVariantes }}</p>
                        <p class="mt-1 text-[11px] leading-[14px] text-blue-700">Variantes registradas</p>
                    </div>
                    <span class="flex size-[34px] items-center justify-center rounded-[10px] bg-blue-50">
                        <img
                            src="{{ asset('images/admin/configuracion/total-articulos.svg') }}"
                            alt=""
                            width="21"
                            height="21"
                        >
                    </span>
                </article>

                <article class="flex min-h-[103px] items-start justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-[0_3px_10px_rgba(8,15,36,0.06)]">
                    <div>
                        <h3 class="text-xs font-semibold leading-[18px] text-slate-500">Sin mínimo</h3>
                        <p class="mt-1 text-[26px] font-bold leading-[31px] text-slate-900">{{ $sinMinimo }}</p>
                        <p class="mt-1 text-[11px] leading-[14px] text-amber-700">Pendientes de configurar</p>
                    </div>
                    <span class="flex size-[34px] items-center justify-center rounded-[10px] bg-amber-50">
                        <img
                            src="{{ asset('images/admin/configuracion/sin-minimo.svg') }}"
                            alt=""
                            width="21"
                            height="21"
                        >
                    </span>
                </article>

                <article class="flex min-h-[103px] items-start justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-[0_3px_10px_rgba(8,15,36,0.06)]">
                    <div>
                        <h3 class="text-xs font-semibold leading-[18px] text-slate-500">Configurados</h3>
                        <p class="mt-1 text-[26px] font-bold leading-[31px] text-slate-900">{{ $configuradas }}</p>
                        <p class="mt-1 text-[11px] leading-[14px] text-emerald-700">Con mínimo establecido</p>
                    </div>
                    <span class="flex size-[34px] items-center justify-center rounded-[10px] bg-emerald-50">
                        <img
                            src="{{ asset('images/admin/configuracion/configurados.svg') }}"
                            alt=""
                            width="21"
                            height="21"
                        >
                    </span>
                </article>
            </div>

            <form
                id="buscar-configuracion"
                method="GET"
                action="{{ route('admin.configuracion.index') }}"
                data-admin-search-form="configuracion"
                class="mt-[21px] grid gap-[15px] lg:grid-cols-[minmax(0,511fr)_minmax(0,542fr)]"
            >
                <div class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-300 px-3">
                    <img
                        src="{{ asset('images/admin/configuracion/buscar.svg') }}"
                        alt=""
                        width="20"
                        height="20"
                    >
                    <label for="buscar-configuracion-input" class="sr-only">
                        Buscar artículo, variante o código
                    </label>
                    <input
                        id="buscar-configuracion-input"
                        name="buscar"
                        data-admin-search-input
                        type="search"
                        value="{{ $filtros['buscar'] ?? '' }}"
                        maxlength="120"
                        placeholder="Buscar por artículo o código..."
                        class="h-11 min-w-0 flex-1 border-0 bg-transparent text-xs focus:outline-none focus:ring-0"
                    >
                </div>

                <fieldset
                    aria-label="Filtrar por configuración de stock mínimo"
                    class="flex h-11 min-w-0 overflow-hidden rounded-lg border border-slate-300"
                >
                    <legend class="sr-only">
                        Filtrar variantes por configuración de stock mínimo
                    </legend>
                    <label class="relative flex min-w-0 basis-[34%] cursor-pointer items-center justify-center border-r border-slate-300 text-center">
                        <input
                            type="radio"
                            name="estado"
                            value="sin_configurar"
                            data-admin-search-filter
                            @checked(($filtros['estado'] ?? 'sin_configurar') === 'sin_configurar')
                            class="peer sr-only"
                        >
                        <span class="absolute inset-0 flex items-center justify-center px-1 text-[11px] font-medium text-slate-500 peer-checked:border peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:font-semibold peer-checked:text-blue-700 peer-focus-visible:ring-2 peer-focus-visible:ring-inset peer-focus-visible:ring-blue-600">
                            Sin configurar ({{ $sinMinimo }})
                        </span>
                    </label>
                    <label class="relative flex min-w-0 basis-[30%] cursor-pointer items-center justify-center border-r border-slate-300 text-center">
                        <input
                            type="radio"
                            name="estado"
                            value="configurados"
                            data-admin-search-filter
                            @checked(($filtros['estado'] ?? '') === 'configurados')
                            class="peer sr-only"
                        >
                        <span class="absolute inset-0 flex items-center justify-center px-1 text-[11px] font-medium text-slate-500 peer-checked:border peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:font-semibold peer-checked:text-blue-700 peer-focus-visible:ring-2 peer-focus-visible:ring-inset peer-focus-visible:ring-blue-600">
                            Configurados
                        </span>
                    </label>
                    <label class="relative flex min-w-0 basis-[36%] cursor-pointer items-center justify-center text-center">
                        <input
                            type="radio"
                            name="estado"
                            value="todos"
                            data-admin-search-filter
                            @checked(($filtros['estado'] ?? '') === 'todos')
                            class="peer sr-only"
                        >
                        <span class="absolute inset-0 flex items-center justify-center px-1 text-[11px] font-medium text-slate-500 peer-checked:border peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:font-semibold peer-checked:text-blue-700 peer-focus-visible:ring-2 peer-focus-visible:ring-inset peer-focus-visible:ring-blue-600">
                            Todos
                        </span>
                    </label>
                </fieldset>
                <p
                    data-admin-search-status
                    role="status"
                    aria-live="polite"
                    class="sr-only"
                ></p>
                <noscript>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 lg:col-span-2"
                    >
                        Aplicar
                    </button>
                </noscript>
            </form>

            <div
                data-admin-search-results="configuracion"
                data-result-count="{{ $variantes->total() }}"
                role="region"
                aria-label="Variantes y stock mínimo"
                aria-live="polite"
            >
                @if ($variantes->isEmpty())
                    <div class="mt-3 rounded-lg bg-slate-50 px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">
                            No se encontraron variantes.
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Prueba otra búsqueda o cambia el filtro de configuración.
                        </p>
                    </div>
                @else
                    <div class="mt-5 overflow-x-auto">
                        <table class="w-full min-w-[760px] border-collapse text-left">
                            <thead>
                                <tr class="bg-slate-100 text-[11px] font-semibold text-slate-500">
                                    <th scope="col" class="px-3 py-3">Artículo</th>
                                    <th scope="col" class="px-3 py-3">Stock actual</th>
                                    <th scope="col" class="px-3 py-3">Mínimo</th>
                                    <th scope="col" class="px-3 py-3">Estado</th>
                                    <th scope="col" class="px-3 py-3 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($variantes as $variante)
                                    <tr class="h-11 text-xs odd:bg-white even:bg-slate-50">
                                        <td class="px-3 py-1.5">
                                            <div class="flex items-center gap-3">
                                                <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-slate-200">
                                                    <img
                                                        src="{{ asset('images/admin/configuracion/articulo.svg') }}"
                                                        alt=""
                                                        width="19"
                                                        height="19"
                                                    >
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block font-semibold text-slate-900">
                                                        {{ $variante->producto->nombre }}
                                                        — {{ $variante->nombre }}
                                                    </span>
                                                    <span class="mt-0.5 block text-[10px] text-slate-500">
                                                        {{ $variante->codigo }}
                                                        @if ($variante->producto->modelo)
                                                            · {{ $variante->producto->modelo }}
                                                        @endif
                                                    </span>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-1.5 font-semibold text-slate-900">
                                            {{ $variante->stock }}
                                        </td>
                                        <td class="px-3 py-1.5 text-slate-600">
                                            {{ $variante->stock_minimo > 0 ? $variante->stock_minimo : '—' }}
                                        </td>
                                        <td class="px-3 py-1.5">
                                            <span
                                                @class([
                                                    'inline-flex min-h-7 min-w-28 items-center justify-center rounded-full px-3 text-[11px] font-semibold',
                                                    'bg-blue-50 text-blue-700' => $editarStockMinimoId === (int) $variante->id,
                                                    'bg-amber-50 text-amber-700' => $editarStockMinimoId !== (int) $variante->id && $variante->stock_minimo === 0,
                                                    'bg-emerald-50 text-emerald-700' => $editarStockMinimoId !== (int) $variante->id && $variante->stock_minimo > 0,
                                                ])
                                            >
                                                @if ($editarStockMinimoId === (int) $variante->id)
                                                    Editando
                                                @else
                                                    {{ $variante->stock_minimo === 0 ? 'Sin configurar' : 'Configurado' }}
                                                @endif
                                            </span>
                                        </td>
                                        <td class="px-3 py-1.5 text-right">
                                            @if ($editarStockMinimoId === (int) $variante->id)
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.configuracion.stock-minimo.update', $variante->id) }}"
                                                    data-confirm-change
                                                    data-confirm-label="stock mínimo de {{ $variante->codigo }}"
                                                    data-confirm-current="{{ $variante->stock_minimo }}"
                                                    class="flex min-w-[220px] items-center justify-end gap-2"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                    <input
                                                        type="hidden"
                                                        name="buscar"
                                                        value="{{ $filtros['buscar'] ?? '' }}"
                                                    >
                                                    <input
                                                        type="hidden"
                                                        name="estado"
                                                        value="{{ $filtros['estado'] ?? 'sin_configurar' }}"
                                                    >
                                                    <input
                                                        type="hidden"
                                                        name="por_pagina"
                                                        value="{{ $variantes->perPage() }}"
                                                    >
                                                    <input
                                                        type="hidden"
                                                        name="page"
                                                        value="{{ $variantes->currentPage() }}"
                                                    >
                                                    <label
                                                        for="stock-minimo-{{ $variante->id }}"
                                                        class="sr-only"
                                                    >
                                                        Nuevo stock mínimo para {{ $variante->codigo }}
                                                    </label>
                                                    <input
                                                        id="stock-minimo-{{ $variante->id }}"
                                                        name="stock_minimo"
                                                        type="number"
                                                        inputmode="numeric"
                                                        min="0"
                                                        max="2147483647"
                                                        step="1"
                                                        value="{{ old('stock_minimo', $variante->stock_minimo) }}"
                                                        required
                                                        class="h-8 w-16 rounded-md border border-slate-300 px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                    >
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-8 items-center justify-center rounded-md bg-blue-600 px-4 text-[11px] font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                                                    >
                                                        Guardar
                                                    </button>
                                                    <a
                                                        href="{{ route('admin.configuracion.index', $filtrosActuales) }}"
                                                        class="inline-flex size-8 items-center justify-center rounded-md border border-slate-300 text-slate-600 hover:bg-slate-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                        aria-label="Cancelar edición de {{ $variante->codigo }}"
                                                    >
                                                        ×
                                                    </a>
                                                </form>
                                            @else
                                                <a
                                                    href="{{ route('admin.configuracion.index', [...$filtrosActuales, 'page' => $variantes->currentPage(), 'editar_stock_minimo' => $variante->id]) }}"
                                                    class="inline-flex min-h-8 min-w-28 items-center justify-center rounded-md border border-slate-300 bg-white px-3 text-[11px] font-semibold text-blue-700 hover:bg-blue-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                >
                                                    {{ $variante->stock_minimo > 0 ? 'Editar' : 'Establecer' }}
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        {{ $variantes
                            ->appends(['buscar' => $filtros['buscar'] ?? null, 'estado' => $filtros['estado'] ?? 'sin_configurar'])
                            ->links('pagination.electrofix', [
                                'nombreElementos' => 'variantes',
                                'mostrarCantidadPorPagina' => true,
                                'formularioFiltro' => 'buscar-configuracion',
                            ]) }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
