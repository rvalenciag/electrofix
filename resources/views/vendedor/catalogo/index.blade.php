@extends('layouts.panel')

@section('title', 'Gestión de catálogo')
@section('panel_heading', 'Gestión de catálogo')

@section('content')
    <div class="w-full space-y-5">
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
                <p class="font-semibold">No se pudo completar la operación.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex justify-end">
            <a
                href="{{ route('vendedor.catalogo.create') }}"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
            >
                <span aria-hidden="true">+</span>
                Registrar producto
            </a>
        </div>

        <section
            aria-label="Resumen del catálogo"
            class="grid gap-4 md:grid-cols-3"
        >
            <article class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                <p class="text-xs text-slate-500">Artículos activos</p>
                <p class="mt-2 text-3xl font-bold">{{ $variantesActivas }}</p>
                <p class="mt-1 text-[11px] text-blue-600">Disponibles en catálogo</p>
            </article>
            <article class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                <p class="text-xs text-slate-500">Productos registrados</p>
                <p class="mt-2 text-3xl font-bold">{{ $totalProductos }}</p>
                <p class="mt-1 text-[11px] text-blue-600">Datos de producto</p>
            </article>
            <article class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                <p class="text-xs text-slate-500">Artículos inactivos</p>
                <p class="mt-2 text-3xl font-bold">{{ $variantesInactivas }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Ocultos del catálogo</p>
            </article>
        </section>

        <div data-catalogo-listado>
            <p
                class="sr-only"
                role="status"
                aria-live="polite"
                data-catalogo-estado
            ></p>
            <form
                id="buscar-catalogo-form"
                method="GET"
                action="{{ route('vendedor.catalogo.index') }}"
                class="grid gap-3 rounded-xl border border-slate-300 bg-white p-4
                    md:grid-cols-2
                    lg:grid-cols-[minmax(0,1fr)_150px_150px_130px_auto]"
                data-catalogo-filtros
            >
                <div>
                    <label
                        for="buscar-catalogo"
                        class="sr-only"
                    >
                        Buscar por producto, variante, código o modelo
                    </label>
                    <input
                        id="buscar-catalogo"
                        name="buscar"
                        type="search"
                        value="{{ $filtros['buscar'] ?? '' }}"
                        maxlength="160"
                        placeholder="Buscar nombre, código o modelo..."
                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>
                <div>
                    <label
                        for="filtro-categoria"
                        class="sr-only"
                    >
                        Filtrar por categoría
                    </label>
                    <select
                        id="filtro-categoria"
                        name="categoria"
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
                        for="filtro-marca"
                        class="sr-only"
                    >
                        Filtrar por marca
                    </label>
                    <select
                        id="filtro-marca"
                        name="marca"
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="">Marca: todas</option>
                        @foreach ($marcas as $marca)
                            <option
                                value="{{ $marca->id }}"
                                @selected((string) ($filtros['marca'] ?? '') === (string) $marca->id)
                            >
                                {{ $marca->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label
                        for="filtro-estado"
                        class="sr-only"
                    >
                        Filtrar por estado
                    </label>
                    <select
                        id="filtro-estado"
                        name="estado"
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="todos" @selected(($filtros['estado'] ?? 'todos') === 'todos')>Estado: todos</option>
                        <option value="ACTIVO" @selected(($filtros['estado'] ?? '') === 'ACTIVO')>Activo</option>
                        <option value="INACTIVO" @selected(($filtros['estado'] ?? '') === 'INACTIVO')>Inactivo</option>
                        </select>
                </div>
                <div class="flex items-center gap-2">
                    @if (($filtros['buscar'] ?? '') !== ''
                        || ! empty($filtros['categoria'])
                        || ! empty($filtros['marca'])
                        || ($filtros['estado'] ?? 'todos') !== 'todos')
                        <a
                            href="{{ route('vendedor.catalogo.index') }}"
                            class="text-xs font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-900"
                        >
                            Limpiar
                        </a>
                    @endif
                </div>
            </form>

            <section
                aria-labelledby="catalogo-titulo"
                class="overflow-hidden rounded-xl border border-slate-300 bg-white shadow-[0_4px_14px_rgba(8,15,36,0.09)]"
            >
                <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                    <h2
                        id="catalogo-titulo"
                        class="text-lg font-bold"
                    >
                        Artículos del catálogo
                    </h2>
                </div>

                @if ($variantes->isEmpty())
                    <div class="px-4 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700">
                            {{ ($filtros['buscar'] ?? '') !== '' || ! empty($filtros['categoria']) || ! empty($filtros['marca'])
                                ? 'No se encontraron artículos con esos filtros.'
                                : 'Aún no hay artículos registrados.' }}
                        </p>
                        @if (($filtros['buscar'] ?? '') !== '' || ! empty($filtros['categoria']) || ! empty($filtros['marca']))
                            <a
                                href="{{ route('vendedor.catalogo.index') }}"
                                class="mt-2 inline-block text-xs font-semibold text-blue-700 underline underline-offset-4"
                            >
                                Limpiar búsqueda
                            </a>
                        @endif
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] border-separate border-spacing-0 text-left">
                            <caption class="sr-only">
                                Variantes registradas con producto, código, categoría, precio, estado y acciones
                            </caption>
                            <thead>
                                <tr class="bg-slate-100 text-[11px] font-semibold text-slate-600">
                                    <th scope="col" class="px-4 py-3">Artículo</th>
                                    <th scope="col" class="px-3 py-3">Código</th>
                                    <th scope="col" class="px-3 py-3">Categoría</th>
                                    <th scope="col" class="px-3 py-3">Precio</th>
                                    <th scope="col" class="px-3 py-3">Estado</th>
                                    <th scope="col" class="px-3 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($variantes as $variante)
                                    @php
                                        $imagen = $variante->imagenes->first();
                                    @endphp
                                    <tr class="text-xs odd:bg-white even:bg-slate-50">
                                        <th scope="row" class="px-4 py-3 font-normal">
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
                                                    <a
                                                        href="{{ route('vendedor.catalogo.edit', $variante->producto->id) }}"
                                                        class="block max-w-72 truncate font-semibold text-slate-900 hover:text-blue-700"
                                                    >
                                                        {{ $variante->producto->nombre }} — {{ $variante->nombre }}
                                                    </a>
                                                    <p class="mt-1 max-w-72 truncate text-[11px] text-slate-500">
                                                        {{ $variante->calidad ?: $variante->marca->nombre }}
                                                    </p>
                                                </div>
                                            </div>
                                        </th>
                                        <td class="px-3 py-3 text-slate-600">{{ $variante->codigo }}</td>
                                        <td class="px-3 py-3 text-slate-600">{{ $variante->producto->categoria->nombre }}</td>
                                        <td class="px-3 py-3 font-semibold text-slate-900">
                                            Bs {{ number_format((float) $variante->precio, 2, ',', '.') }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <span
                                                @class([
                                                    'inline-flex min-h-6 items-center rounded-full px-3 text-[11px] font-semibold',
                                                    'bg-emerald-50 text-emerald-700' => $variante->estado === 'ACTIVO',
                                                    'bg-slate-100 text-slate-600' => $variante->estado === 'INACTIVO',
                                                ])
                                            >
                                                {{ $variante->estado === 'ACTIVO' ? 'Activo' : 'Inactivo' }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <a
                                                    href="{{ route('vendedor.variantes.edit', [$variante->producto->id, $variante->id]) }}"
                                                    class="inline-flex min-h-9 items-center rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                >
                                                    Editar
                                                </a>
                                                @if ($variante->estado === 'ACTIVO')
                                                    <a
                                                        href="{{ route('vendedor.catalogo.index', ['confirmar_baja' => $variante->id] + request()->query()) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-600 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                    >
                                                        Dar de baja
                                                    </a>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ route('vendedor.variantes.reactivar', [$variante->producto->id, $variante->id]) }}"
                                                    >
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="inline-flex min-h-9 items-center rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                        >
                                                            Reactivar
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <div
                    class="border-t border-slate-200 px-4 py-4 sm:px-5"
                    data-catalogo-paginacion
                >
                    {{ $variantes->links('pagination.electrofix', [
                        'nombreElementos' => 'artículos',
                        'mostrarCantidadPorPagina' => true,
                        'formularioFiltro' => 'buscar-catalogo-form',
                    ]) }}
                </div>
                </section>
        </div>
    </div>

    @if ($varianteAEliminar)
        <dialog
            id="dialog-baja-variante"
            open
            data-open-on-load="true"
            aria-labelledby="baja-variante-titulo"
            class="fixed inset-0 z-50 m-auto w-[calc(100%-2rem)] max-w-2xl rounded-xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/40"
        >
            <div class="space-y-4 p-5 sm:p-6">
                <h2
                    id="baja-variante-titulo"
                    class="text-lg font-bold"
                >
                    ¿Dar de baja este artículo?
                </h2>
                <p class="text-sm text-slate-500">
                    Dejará de estar disponible para nuevas ventas.
                </p>
                <div class="rounded-lg bg-blue-50 p-4 text-xs">
                    <p class="font-semibold">
                        {{ $varianteAEliminar->producto->nombre }} — {{ $varianteAEliminar->nombre }}
                    </p>
                    <p class="mt-2">Código: {{ $varianteAEliminar->codigo }}</p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('vendedor.catalogo.index', request()->except('confirmar_baja')) }}"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-300 px-6 text-xs font-semibold hover:bg-slate-50 sm:w-1/3"
                    >
                        Cancelar
                    </a>
                    <form
                        method="POST"
                        action="{{ route('vendedor.variantes.baja', [$varianteAEliminar->producto->id, $varianteAEliminar->id]) }}"
                        class="w-full sm:w-1/2"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-blue-600 px-6 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                        >
                            Dar de baja
                        </button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif
@endsection
