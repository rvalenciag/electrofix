@extends('layouts.panel')

@section('title', 'Categorías y campos')
@section('panel_heading', 'Categorías y campos')

@section('content')
    <div class="w-full">
        @if (session('status'))
            <div
                role="status"
                class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any() && ! $errors->hasAny(['categoria', 'campo']))
            <div
                role="alert"
                class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                <p class="font-semibold">No se pudo guardar la operación.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-4 xl:grid-cols-[376px_minmax(0,1fr)] xl:gap-5">
            <section
                aria-labelledby="categorias-titulo"
                class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] xl:h-[calc(100dvh-133px)] xl:overflow-y-auto"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="categorias-titulo" class="text-lg font-bold">Categorías</h2>
                    <a
                        href="{{ route('admin.categorias.index', ['nueva_categoria' => 1, 'categoria' => $categoriaSeleccionada?->id]) }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                    >
                        + Nueva categoría
                    </a>
                </div>

                <form
                    method="GET"
                    action="{{ route('admin.categorias.index') }}"
                    data-admin-search-form="categorias"
                    class="mt-5"
                >
                    <label for="buscar-categoria" class="sr-only">Buscar categoría</label>
                    <input
                        type="hidden"
                        name="categoria"
                        value="{{ $categoriaSeleccionada?->id }}"
                    >
                    <input
                        type="hidden"
                        name="buscar_campo"
                        value="{{ $buscarCampo }}"
                    >
                    <div class="flex items-center gap-2 rounded-lg border border-slate-300 px-3">
                        <img
                            src="{{ asset('images/admin/buscar.svg') }}"
                            width="19"
                            height="19"
                            alt=""
                            aria-hidden="true"
                        >
                        <input
                            id="buscar-categoria"
                            name="buscar"
                            data-admin-search-input
                            type="search"
                            value="{{ $buscar }}"
                            maxlength="100"
                            placeholder="Buscar categoría..."
                            class="h-11 min-w-0 flex-1 border-0 bg-transparent text-xs text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-0"
                        >
                        <button
                            type="submit"
                            class="text-xs font-semibold text-blue-700 hover:text-blue-900 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                        >
                            Buscar
                        </button>
                    </div>
                    <p
                        data-admin-search-status
                        role="status"
                        aria-live="polite"
                        class="mt-2 min-h-4 text-[11px] text-slate-500"
                    ></p>
                </form>

                @if ($mostrarNuevaCategoria)
                    <form
                        method="POST"
                        action="{{ route('admin.categorias.store') }}"
                        class="mt-4 rounded-lg border border-blue-300 bg-blue-50 p-4"
                    >
                        @csrf
                        <h3 class="font-semibold text-slate-900">Nueva categoría</h3>

                        <div class="mt-3">
                            <label for="nueva-categoria-nombre" class="mb-1.5 block text-xs font-semibold">
                                Nombre
                            </label>
                            <input
                                id="nueva-categoria-nombre"
                                name="nombre"
                                type="text"
                                value="{{ old('nombre') }}"
                                maxlength="100"
                                required
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                            @error('nombre')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mt-3">
                            <label for="nueva-categoria-padre" class="mb-1.5 block text-xs font-semibold">
                                Categoría superior (opcional)
                            </label>
                            <select
                                id="nueva-categoria-padre"
                                name="id_categoria_padre"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                                <option value="">Sin categoría superior</option>
                                @foreach ($todasCategorias as $padre)
                                    <option
                                        value="{{ $padre->id }}"
                                        @selected((string) old('id_categoria_padre') === (string) $padre->id)
                                    >
                                        {{ $padre->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_categoria_padre')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mt-4 flex justify-end gap-2">
                            <a
                                href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada?->id]) }}"
                                class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancelar
                            </a>
                            <button
                                type="submit"
                                class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700"
                            >
                                Crear categoría
                            </button>
                        </div>
                    </form>
                @endif

                <div
                    data-admin-search-results="categorias"
                    data-result-count="{{ $categorias->count() }}"
                    role="region"
                    aria-label="Resultados de categorías"
                >
                    @if ($categorias->isEmpty())
                        <div class="mt-5 rounded-lg bg-slate-50 px-4 py-7 text-center">
                            <p class="text-sm font-semibold text-slate-700">
                                {{ $buscar === '' ? 'Aún no hay categorías.' : 'No se encontraron categorías.' }}
                            </p>
                            @if ($buscar !== '')
                                <a
                                    href="{{ route('admin.categorias.index') }}"
                                    class="mt-2 inline-block text-xs font-semibold text-blue-700 underline underline-offset-4"
                                >
                                    Limpiar búsqueda
                                </a>
                            @endif
                        </div>
                    @else
                        <ul class="mt-4 space-y-2">
                        @foreach ($categorias as $categoria)
                            <li
                                @class([
                                    'rounded-[9px] border',
                                    'border-blue-600 bg-blue-50' => $categoriaSeleccionada?->id === $categoria->id,
                                    'border-slate-200 bg-white' => $categoriaSeleccionada?->id !== $categoria->id,
                                ])
                            >
                                <div class="flex items-center gap-2 px-3 py-2.5">
                                    <a
                                        href="{{ route('admin.categorias.index', ['categoria' => $categoria->id, 'buscar' => $buscar]) }}"
                                        @class([
                                            'min-w-0 flex-1 rounded-sm focus:outline-2 focus:outline-offset-2 focus:outline-blue-600',
                                            'text-blue-700' => $categoriaSeleccionada?->id === $categoria->id,
                                            'text-slate-900' => $categoriaSeleccionada?->id !== $categoria->id,
                                        ])
                                        @if ($categoriaSeleccionada?->id === $categoria->id) aria-current="true" @endif
                                    >
                                        <span class="block truncate text-[13px] font-semibold">
                                            @if ($categoria->id_categoria_padre !== null)
                                                <span aria-hidden="true" class="mr-1 text-slate-400">↳</span>
                                            @endif
                                            {{ $categoria->nombre }}
                                        </span>
                                        <span class="mt-1 block text-[11px] text-slate-500">
                                            {{ $categoria->campos_count }}
                                            {{ $categoria->campos_count === 1 ? 'campo' : 'campos' }}
                                            @if ($categoria->hijas_count > 0)
                                                · {{ $categoria->hijas_count }}
                                                {{ $categoria->hijas_count === 1 ? 'subcategoría' : 'subcategorías' }}
                                            @endif
                                        </span>
                                    </a>

                                    <details class="relative shrink-0">
                                        <summary
                                            class="flex size-8 cursor-pointer list-none items-center justify-center rounded-md bg-slate-100 text-lg leading-none text-slate-600 hover:bg-blue-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                            aria-label="Opciones para {{ $categoria->nombre }}"
                                        >
                                            <span aria-hidden="true">···</span>
                                        </summary>
                                        <div class="absolute right-0 z-10 mt-1 w-44 rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
                                            <a
                                                href="{{ route('admin.categorias.index', ['categoria' => $categoria->id, 'buscar' => $buscar, 'editar_categoria' => $categoria->id]) }}"
                                                class="block rounded-md px-3 py-2 text-left text-xs text-slate-700 hover:bg-slate-100 focus:bg-slate-100"
                                            >
                                                Editar
                                            </a>
                                            <a
                                                href="{{ route('admin.categorias.index', ['categoria' => $categoria->id, 'buscar' => $buscar, 'confirmar_categoria' => $categoria->id]) }}"
                                                class="block rounded-md px-3 py-2 text-left text-xs text-red-700 hover:bg-red-50 focus:bg-red-50"
                                            >
                                                Eliminar
                                            </a>
                                        </div>
                                    </details>
                                </div>

                                @if ($editarCategoriaId === $categoria->id)
                                    <form
                                        method="POST"
                                        action="{{ route('admin.categorias.update', $categoria->id) }}"
                                        class="space-y-3 border-t border-slate-200 px-3 py-3"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label
                                                for="categoria-{{ $categoria->id }}-nombre"
                                                class="mb-1.5 block text-xs font-semibold"
                                            >
                                                Nombre
                                            </label>
                                            <input
                                                id="categoria-{{ $categoria->id }}-nombre"
                                                name="nombre"
                                                type="text"
                                                value="{{ old('nombre', $categoria->nombre) }}"
                                                maxlength="100"
                                                required
                                                class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                            >
                                        </div>
                                        <div>
                                            <label
                                                for="categoria-{{ $categoria->id }}-padre"
                                                class="mb-1.5 block text-xs font-semibold"
                                            >
                                                Categoría superior
                                            </label>
                                            <select
                                                id="categoria-{{ $categoria->id }}-padre"
                                                name="id_categoria_padre"
                                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                            >
                                                <option value="">Sin categoría superior</option>
                                                @foreach ($todasCategorias as $padre)
                                                    @if ($padre->id !== $categoria->id)
                                                        <option
                                                            value="{{ $padre->id }}"
                                                            @selected((string) old('id_categoria_padre', $categoria->id_categoria_padre) === (string) $padre->id)
                                                        >
                                                            {{ $padre->nombre }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <a
                                                href="{{ route('admin.categorias.index', ['categoria' => $categoria->id, 'buscar' => $buscar]) }}"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700"
                                            >
                                                Cancelar
                                            </a>
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700"
                                            >
                                                Actualizar
                                            </button>
                                        </div>
                                    </form>
                                @endif

                            </li>
                        @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <section
                aria-labelledby="campos-titulo"
                class="min-w-0 rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] sm:p-5 xl:h-[calc(100dvh-133px)] xl:overflow-y-auto"
            >
                @if ($categoriaSeleccionada)
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="campos-titulo" class="text-lg font-bold">
                                Campos de {{ $categoriaSeleccionada->nombre }}
                            </h2>
                            @if ($categoriaSeleccionada->padre)
                                <p class="mt-1 text-xs text-slate-500">
                                    Categoría superior: {{ $categoriaSeleccionada->padre->nombre }}
                                </p>
                            @endif
                        </div>
                        <a
                            href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar, 'nuevo_campo' => 1]) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                        >
                            + Agregar campo
                        </a>
                    </div>

                    <form
                        method="GET"
                        action="{{ route('admin.categorias.index') }}"
                        data-admin-search-form="campos"
                        class="mt-5"
                    >
                        <label for="buscar-campo" class="sr-only">Buscar campo de categoría</label>
                        <input
                            type="hidden"
                            name="categoria"
                            value="{{ $categoriaSeleccionada->id }}"
                        >
                        <input
                            type="hidden"
                            name="buscar"
                            value="{{ $buscar }}"
                        >
                        <p
                            data-admin-search-status
                            role="status"
                            aria-live="polite"
                            class="mt-2 min-h-4 text-[11px] text-slate-500"
                        ></p>
                    </form>

                    @if (request()->boolean('nuevo_campo'))
                        <form
                            method="POST"
                            action="{{ route('admin.campos.store', $categoriaSeleccionada->id) }}"
                            class="mt-5 rounded-lg border border-blue-300 bg-blue-50 p-4"
                        >
                            @csrf
                            <h3 class="font-semibold text-slate-900">
                                Nuevo campo para {{ $categoriaSeleccionada->nombre }}
                            </h3>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                <div>
                                    <label for="nuevo-campo-nombre" class="mb-1.5 block text-xs font-semibold">
                                        Nombre del campo *
                                    </label>
                                    <input
                                        id="nuevo-campo-nombre"
                                        name="nombre"
                                        type="text"
                                        value="{{ old('nombre') }}"
                                        maxlength="100"
                                        required
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                </div>
                                <div>
                                    <label for="nuevo-campo-tipo" class="mb-1.5 block text-xs font-semibold">
                                        Tipo de dato *
                                    </label>
                                    <select
                                        id="nuevo-campo-tipo"
                                        name="tipo_dato"
                                        required
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                        <option value="TEXTO" @selected(old('tipo_dato', 'TEXTO') === 'TEXTO')>Texto</option>
                                        <option value="ENTERO" @selected(old('tipo_dato') === 'ENTERO')>Entero</option>
                                        <option value="DECIMAL" @selected(old('tipo_dato') === 'DECIMAL')>Decimal</option>
                                        <option value="BOOLEANO" @selected(old('tipo_dato') === 'BOOLEANO')>Booleano</option>
                                        <option value="FECHA" @selected(old('tipo_dato') === 'FECHA')>Fecha</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="nuevo-campo-unidad" class="mb-1.5 block text-xs font-semibold">
                                        Unidad (opcional)
                                    </label>
                                    <input
                                        id="nuevo-campo-unidad"
                                        name="unidad"
                                        type="text"
                                        value="{{ old('unidad') }}"
                                        maxlength="40"
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                </div>
                                <div>
                                    <label for="nuevo-campo-obligatorio" class="mb-1.5 block text-xs font-semibold">
                                        Campo obligatorio
                                    </label>
                                    <select
                                        id="nuevo-campo-obligatorio"
                                        name="obligatorio"
                                        required
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                        <option value="0" @selected(old('obligatorio', '0') === '0')>No</option>
                                        <option value="1" @selected(old('obligatorio') === '1')>Sí</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="nuevo-campo-orden" class="mb-1.5 block text-xs font-semibold">
                                        Orden de visualización *
                                    </label>
                                    <input
                                        id="nuevo-campo-orden"
                                        name="orden"
                                        type="number"
                                        min="1"
                                        step="1"
                                        value="{{ old('orden', $categoriaSeleccionada->campos->count() + 1) }}"
                                        required
                                        class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                </div>
                            </div>
                            <div class="mt-4 flex justify-end gap-2">
                                <a
                                    href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar]) }}"
                                    class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700"
                                >
                                    Cancelar
                                </a>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700"
                                >
                                    Agregar
                                </button>
                            </div>
                        </form>
                    @endif

                    <div
                        data-admin-search-results="campos"
                        data-result-count="{{ $camposFiltrados->count() }}"
                        role="region"
                        aria-label="Resultados de campos"
                    >
                        @if ($camposFiltrados->isEmpty())
                            <div class="mt-5 rounded-lg bg-slate-50 px-4 py-8 text-center">
                                <p class="text-sm font-semibold text-slate-700">
                                    {{ $buscarCampo === '' ? 'Esta categoría aún no tiene campos.' : 'No se encontraron campos.' }}
                                </p>
                                @if ($buscarCampo === '')
                                    <p class="mt-1 text-xs text-slate-500">
                                        Agrega un campo para definir sus especificaciones.
                                    </p>
                                @endif
                            </div>
                        @else
                            <div class="mt-5 overflow-x-auto">
                            <table class="w-full min-w-[650px] border-separate border-spacing-0 text-left">
                                <caption class="sr-only">
                                    Campos definidos para {{ $categoriaSeleccionada->nombre }}
                                </caption>
                                <thead>
                                    <tr class="bg-slate-100 text-[11px] font-semibold text-slate-600">
                                        <th scope="col" class="rounded-l-lg px-3 py-3">Campo</th>
                                        <th scope="col" class="px-3 py-3">Tipo / unidad</th>
                                        <th scope="col" class="px-3 py-3">Obligatorio</th>
                                        <th scope="col" class="px-3 py-3">Orden</th>
                                        <th scope="col" class="rounded-r-lg px-3 py-3 text-right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($camposFiltrados as $campo)
                                        <tr @class([
                                            'border-b border-slate-200 text-xs',
                                            'bg-slate-50' => $loop->even,
                                            'bg-white' => $loop->odd,
                                        ])>
                                            <th scope="row" class="px-3 py-4 font-semibold text-slate-900">
                                                {{ $campo->nombre }}
                                            </th>
                                            <td class="px-3 py-4 text-slate-700">
                                                <span class="block">
                                                    {{ [
                                                        'TEXTO' => 'Texto',
                                                        'ENTERO' => 'Entero',
                                                        'DECIMAL' => 'Decimal',
                                                        'BOOLEANO' => 'Booleano',
                                                        'FECHA' => 'Fecha',
                                                    ][$campo->tipo_dato] ?? $campo->tipo_dato }}
                                                </span>
                                                @if ($campo->unidad)
                                                    <span class="mt-1 block text-[11px] text-slate-500">
                                                        {{ $campo->unidad }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-4">
                                                <span @class([
                                                    'inline-flex min-w-16 justify-center rounded-full px-3 py-1.5 text-[10px] font-semibold',
                                                    'bg-emerald-50 text-emerald-700' => $campo->obligatorio,
                                                    'bg-slate-100 text-slate-600' => ! $campo->obligatorio,
                                                ])>
                                                    {{ $campo->obligatorio ? 'Sí' : 'No' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-4 font-semibold">{{ $campo->orden }}</td>
                                            <td class="px-3 py-4 text-right">
                                                <details class="relative inline-block text-left">
                                                    <summary
                                                        class="flex size-[30px] cursor-pointer list-none items-center justify-center rounded-md bg-blue-50 text-lg leading-none text-slate-600 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                        aria-label="Opciones para {{ $campo->nombre }}"
                                                    >
                                                        <span aria-hidden="true">···</span>
                                                    </summary>
                                                    <div class="absolute right-0 z-10 mt-1 w-44 rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
                                                        <a
                                                            href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar, 'editar_campo' => $campo->id]) }}"
                                                            class="block rounded-md px-3 py-2 text-left text-xs text-slate-700 hover:bg-slate-100 focus:bg-slate-100"
                                                        >
                                                            Editar campo
                                                        </a>
                                                        <a
                                                            href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar, 'confirmar_campo' => $campo->id]) }}"
                                                            class="block rounded-md px-3 py-2 text-left text-xs text-red-700 hover:bg-red-50 focus:bg-red-50"
                                                        >
                                                            Eliminar campo
                                                        </a>
                                                    </div>
                                                </details>
                                            </td>
                                        </tr>

                                        @if ($editarCampoId === $campo->id)
                                            <tr>
                                                <td colspan="5" class="border-b border-blue-200 bg-blue-50 p-4">
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.campos.update', [$categoriaSeleccionada->id, $campo->id]) }}"
                                                    >
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                            <h3 class="text-sm font-semibold text-blue-800">Editando campo</h3>
                                                            @if (in_array($campo->id, $idsCamposConValores, true))
                                                                <span class="text-[11px] text-slate-500">
                                                                    Campo con valores registrados
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                                            <div>
                                                                <label
                                                                    for="campo-{{ $campo->id }}-nombre"
                                                                    class="mb-1.5 block text-xs font-semibold"
                                                                >
                                                                    Nombre del campo *
                                                                </label>
                                                                <input
                                                                    id="campo-{{ $campo->id }}-nombre"
                                                                    name="nombre"
                                                                    type="text"
                                                                    value="{{ old('nombre', $campo->nombre) }}"
                                                                    maxlength="100"
                                                                    required
                                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                                >
                                                            </div>
                                                            <div>
                                                                <label
                                                                    for="campo-{{ $campo->id }}-tipo"
                                                                    class="mb-1.5 block text-xs font-semibold"
                                                                >
                                                                    Tipo de dato *
                                                                </label>
                                                                <select
                                                                    id="campo-{{ $campo->id }}-tipo"
                                                                    name="tipo_dato"
                                                                    required
                                                                    @disabled(in_array($campo->id, $idsCamposConValores, true))
                                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 disabled:bg-slate-100 disabled:text-slate-500"
                                                                >
                                                                    <option value="TEXTO" @selected(old('tipo_dato', $campo->tipo_dato) === 'TEXTO')>Texto</option>
                                                                    <option value="ENTERO" @selected(old('tipo_dato', $campo->tipo_dato) === 'ENTERO')>Entero</option>
                                                                    <option value="DECIMAL" @selected(old('tipo_dato', $campo->tipo_dato) === 'DECIMAL')>Decimal</option>
                                                                    <option value="BOOLEANO" @selected(old('tipo_dato', $campo->tipo_dato) === 'BOOLEANO')>Booleano</option>
                                                                    <option value="FECHA" @selected(old('tipo_dato', $campo->tipo_dato) === 'FECHA')>Fecha</option>
                                                                </select>
                                                                @if (in_array($campo->id, $idsCamposConValores, true))
                                                                    <input
                                                                        type="hidden"
                                                                        name="tipo_dato"
                                                                        value="{{ $campo->tipo_dato }}"
                                                                    >
                                                                @endif
                                                            </div>
                                                            <div>
                                                                <label
                                                                    for="campo-{{ $campo->id }}-unidad"
                                                                    class="mb-1.5 block text-xs font-semibold"
                                                                >
                                                                    Unidad (opcional)
                                                                </label>
                                                                <input
                                                                    id="campo-{{ $campo->id }}-unidad"
                                                                    name="unidad"
                                                                    type="text"
                                                                    value="{{ old('unidad', $campo->unidad) }}"
                                                                    maxlength="40"
                                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                                >
                                                            </div>
                                                            <div>
                                                                <label
                                                                    for="campo-{{ $campo->id }}-obligatorio"
                                                                    class="mb-1.5 block text-xs font-semibold"
                                                                >
                                                                    Campo obligatorio
                                                                </label>
                                                                <select
                                                                    id="campo-{{ $campo->id }}-obligatorio"
                                                                    name="obligatorio"
                                                                    required
                                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                                >
                                                                    <option value="0" @selected(old('obligatorio', $campo->obligatorio ? '1' : '0') === '0')>No</option>
                                                                    <option value="1" @selected(old('obligatorio', $campo->obligatorio ? '1' : '0') === '1')>Sí</option>
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <label
                                                                    for="campo-{{ $campo->id }}-orden"
                                                                    class="mb-1.5 block text-xs font-semibold"
                                                                >
                                                                    Orden de visualización *
                                                                </label>
                                                                <input
                                                                    id="campo-{{ $campo->id }}-orden"
                                                                    name="orden"
                                                                    type="number"
                                                                    min="1"
                                                                    step="1"
                                                                    value="{{ old('orden', $campo->orden) }}"
                                                                    required
                                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                                >
                                                            </div>
                                                        </div>
                                                        <div class="mt-4 flex justify-end gap-2">
                                                            <a
                                                                href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar]) }}"
                                                                class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700"
                                                            >
                                                                Cancelar
                                                            </a>
                                                            <button
                                                                type="submit"
                                                                class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700"
                                                            >
                                                                Actualizar
                                                            </button>
                                                        </div>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endif

                                    @endforeach
                                </tbody>
                            </table>
                            </div>
                        @endif
                    </div>

                    <section
                        aria-labelledby="vista-previa-titulo"
                        class="mt-7 rounded-[10px] border border-slate-300 bg-slate-50 p-4 sm:p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 id="vista-previa-titulo" class="font-bold">Vista previa del formulario</h3>
                            <span class="rounded-full bg-blue-50 px-4 py-2 text-[11px] font-semibold text-blue-700">
                                {{ $categoriaSeleccionada->campos->count() }}
                                {{ $categoriaSeleccionada->campos->count() === 1 ? 'campo' : 'campos' }}
                            </span>
                        </div>

                        @if ($categoriaSeleccionada->campos->isEmpty())
                            <p class="mt-5 text-xs text-slate-500">
                                Los campos que agregues aparecerán aquí.
                            </p>
                        @else
                            <div class="mt-5 grid gap-x-4 gap-y-5 sm:grid-cols-2">
                                @foreach ($categoriaSeleccionada->campos as $campo)
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold text-slate-600">
                                            {{ $campo->nombre }}
                                            @if ($campo->unidad)
                                                ({{ $campo->unidad }})
                                            @endif
                                            @if ($campo->obligatorio)
                                                <span aria-hidden="true">*</span>
                                                <span class="sr-only">obligatorio</span>
                                            @endif
                                        </label>
                                        <input
                                            type="text"
                                            disabled
                                            aria-label="{{ $campo->nombre }}{{ $campo->obligatorio ? ', obligatorio' : '' }}"
                                            placeholder="Ingresar valor..."
                                            class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-500 disabled:cursor-default disabled:opacity-100"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @else
                    <div class="flex min-h-56 flex-col items-center justify-center text-center">
                        <h2 id="campos-titulo" class="font-semibold text-slate-800">Selecciona una categoría</h2>
                        <p class="mt-2 max-w-sm text-sm text-slate-500">
                            Elige una categoría para consultar y gestionar sus campos.
                        </p>
                    </div>
                @endif
            </section>
        </div>

        @php($categoriaAEliminar = $categorias->firstWhere('id', $confirmarCategoriaId))
        @if ($categoriaAEliminar)
            <dialog
                data-open-on-load="true"
                open
                aria-labelledby="eliminar-categoria-titulo"
                class="w-[calc(100%-2rem)] max-w-[640px] rounded-xl border-0 bg-white p-0 text-slate-900 shadow-[0_8px_30px_rgba(15,23,42,0.18)] backdrop:bg-slate-900/30"
            >
                <div class="p-5 sm:p-6">
                    @if ($errors->has('categoria'))
                        <h2 id="eliminar-categoria-titulo" class="text-lg font-bold">
                            No se puede eliminar esta categoría
                        </h2>
                        <p class="mt-3 text-sm text-slate-600">
                            {{ $errors->first('categoria') }}
                        </p>
                        <div class="mt-4 rounded-lg bg-blue-50 px-4 py-3 text-sm">
                            {{ $categoriaAEliminar->nombre }}
                        </div>
                        <div class="mt-4 flex justify-end">
                            <a
                                href="{{ route('admin.categorias.index', ['categoria' => $categoriaAEliminar->id, 'buscar' => $buscar]) }}"
                                class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                            >
                                Entendido
                            </a>
                        </div>
                    @else
                        <h2 id="eliminar-categoria-titulo" class="text-lg font-bold">
                            ¿Eliminar esta categoría?
                        </h2>
                        <div class="mt-3 rounded-lg bg-blue-50 px-4 py-3 text-sm">
                            {{ $categoriaAEliminar->nombre }}
                        </div>
                        <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <a
                                href="{{ route('admin.categorias.index', ['categoria' => $categoriaAEliminar->id, 'buscar' => $buscar]) }}"
                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                            >
                                Cancelar
                            </a>
                            <form
                                method="POST"
                                action="{{ route('admin.categorias.destroy', $categoriaAEliminar->id) }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-9 w-full items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 sm:w-auto"
                                >
                                    Eliminar categoría
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </dialog>
        @endif

        @php($campoAEliminar = $categoriaSeleccionada?->campos->firstWhere('id', $confirmarCampoId))
        @if ($campoAEliminar)
            <dialog
                data-open-on-load="true"
                open
                aria-labelledby="eliminar-campo-titulo"
                class="w-[calc(100%-2rem)] max-w-[640px] rounded-xl border-0 bg-white p-0 text-slate-900 shadow-[0_8px_30px_rgba(15,23,42,0.18)] backdrop:bg-slate-900/30"
            >
                <div class="p-5 sm:p-6">
                    @if ($errors->has('campo'))
                        <h2 id="eliminar-campo-titulo" class="text-lg font-bold">
                            No se puede eliminar este campo
                        </h2>
                        <p class="mt-3 text-sm text-slate-600">
                            {{ $errors->first('campo') }}
                        </p>
                        <div class="mt-4 rounded-lg bg-blue-50 px-4 py-3 text-sm">
                            {{ $campoAEliminar->nombre }} · Categoría {{ $categoriaSeleccionada->nombre }}
                        </div>
                        <div class="mt-4 flex justify-end">
                            <a
                                href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar]) }}"
                                class="inline-flex min-h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                            >
                                Entendido
                            </a>
                        </div>
                    @else
                        <h2 id="eliminar-campo-titulo" class="text-lg font-bold">
                            ¿Eliminar este campo?
                        </h2>
                        <p class="mt-3 text-sm text-slate-600">
                            No se eliminará si hay variantes con valores registrados.
                        </p>
                        <div class="mt-4 rounded-lg bg-blue-50 px-4 py-3 text-sm">
                            {{ $campoAEliminar->nombre }} · Categoría {{ $categoriaSeleccionada->nombre }}
                        </div>
                        <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <a
                                href="{{ route('admin.categorias.index', ['categoria' => $categoriaSeleccionada->id, 'buscar' => $buscar]) }}"
                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                            >
                                Cancelar
                            </a>
                            <form
                                method="POST"
                                action="{{ route('admin.campos.destroy', [$categoriaSeleccionada->id, $campoAEliminar->id]) }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-9 w-full items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 sm:w-auto"
                                >
                                    Eliminar campo
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </dialog>
        @endif
    </div>
@endsection
