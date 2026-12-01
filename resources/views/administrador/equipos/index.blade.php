@extends('layouts.panel')

@section('title', 'Equipos y marcas')
@section('panel_heading', 'Equipos y marcas')

@section('content')
    @php
        $filtrosActuales = array_filter([
            'tab' => $tab,
            'buscar' => $buscar,
            'marca' => $marcaSeleccionada,
            'uso' => $uso !== 'todos' ? $uso : null,
        ], fn ($valor) => $valor !== null && $valor !== '');
    @endphp

    <div class="w-full space-y-5">
        @if (session('status'))
            <div
                role="status"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any() && ! $errors->hasAny(['equipo', 'marca']))
            <div
                role="alert"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                <p class="font-semibold">No se pudo guardar la operación.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-end gap-3">
            @if ($tab === 'marcas')
                <a
                    href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas', 'nueva_marca' => 1]) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                >
                    + Registrar marca
                </a>
            @else
                <a
                    href="{{ route('admin.equipos-marcas.index', ['tab' => 'equipos', 'nuevo_equipo' => 1]) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                >
                    + Registrar equipo
                </a>
            @endif
        </div>

        <section
            aria-label="Resumen de datos maestros"
            class="grid gap-4 md:grid-cols-3"
        >
            <article class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                <p class="text-xs text-slate-500">Equipos registrados</p>
                <p class="mt-2 text-3xl font-bold">{{ $cantidadEquipos }}</p>
            </article>
            <article class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                <p class="text-xs text-slate-500">Marcas registradas</p>
                <p class="mt-2 text-3xl font-bold">{{ $cantidadMarcas }}</p>
            </article>
            <article class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                <p class="text-xs text-slate-500">Productos compatibles</p>
                <p class="mt-2 text-3xl font-bold">{{ $productosCompatibles }}</p>
            </article>
        </section>

        <nav
            aria-label="Tipos de datos maestros"
            class="flex rounded-xl border border-slate-300 bg-white p-1"
        >
            <a
                href="{{ route('admin.equipos-marcas.index', ['tab' => 'equipos']) }}"
                @class([
                    'inline-flex min-h-11 min-w-36 items-center justify-center rounded-lg px-5 text-sm font-semibold',
                    'bg-blue-50 text-blue-700' => $tab === 'equipos',
                    'text-slate-600 hover:bg-slate-50' => $tab !== 'equipos',
                ])
                @if ($tab === 'equipos') aria-current="page" @endif
            >
                Equipos
            </a>
            <a
                href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas']) }}"
                @class([
                    'inline-flex min-h-11 min-w-36 items-center justify-center rounded-lg px-5 text-sm font-semibold',
                    'bg-blue-50 text-blue-700' => $tab === 'marcas',
                    'text-slate-600 hover:bg-slate-50' => $tab !== 'marcas',
                ])
                @if ($tab === 'marcas') aria-current="page" @endif
            >
                Marcas
            </a>
        </nav>

        @if ($tab === 'equipos')
            <form
                id="buscar-equipos-form"
                method="GET"
                action="{{ route('admin.equipos-marcas.index') }}"
                data-admin-search-form="equipos"
                class="grid gap-3 rounded-xl border border-slate-300 bg-white p-4 md:grid-cols-[minmax(0,1fr)_240px_auto]"
            >
                <input
                    type="hidden"
                    name="tab"
                    value="equipos"
                >
                <div>
                    <label
                        for="buscar-equipo"
                        class="sr-only"
                    >
                        Buscar equipo por nombre, marca o modelo
                    </label>
                    <input
                        id="buscar-equipo"
                        name="buscar"
                        data-admin-search-input
                        type="search"
                        value="{{ $buscar }}"
                        maxlength="120"
                        placeholder="Buscar equipo por nombre, marca o modelo..."
                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>
                <div>
                    <label
                        for="filtro-marca-equipo"
                        class="sr-only"
                    >
                        Filtrar por marca
                    </label>
                    <select
                        id="filtro-marca-equipo"
                        name="marca"
                        data-admin-search-filter
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="">Marca: todas</option>
                        @foreach ($marcas as $marca)
                            <option
                                value="{{ $marca->id }}"
                                @selected($marcaSeleccionada === $marca->id)
                            >
                                {{ $marca->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                    >
                        Buscar
                    </button>
                    @if ($buscar !== '' || $marcaSeleccionada !== null)
                        <a
                            href="{{ route('admin.equipos-marcas.index', ['tab' => 'equipos']) }}"
                            class="text-xs font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-900"
                        >
                            Limpiar
                        </a>
                    @endif
                </div>
                <p
                    data-admin-search-status
                    role="status"
                    aria-live="polite"
                    class="min-h-4 text-[11px] text-slate-500 md:col-span-3"
                ></p>
            </form>

            <section
                data-admin-search-results="equipos"
                data-result-count="{{ $equipos->total() }}"
                role="region"
                aria-label="Resultados de equipos"
                aria-labelledby="equipos-titulo"
                class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] sm:p-5"
            >
                <h2
                    id="equipos-titulo"
                    class="text-lg font-bold"
                >
                    Equipos registrados
                </h2>

                @if ($equipos->isEmpty() && ! $mostrarNuevoEquipo)
                    <div class="mt-5 rounded-lg bg-slate-50 px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">
                            {{ $buscar !== '' || $marcaSeleccionada !== null ? 'No se encontraron equipos.' : 'Aún no hay equipos registrados.' }}
                        </p>
                        @if ($buscar !== '' || $marcaSeleccionada !== null)
                            <a
                                href="{{ route('admin.equipos-marcas.index', ['tab' => 'equipos']) }}"
                                class="mt-2 inline-block text-xs font-semibold text-blue-700 underline underline-offset-4"
                            >
                                Limpiar búsqueda
                            </a>
                        @endif
                    </div>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[760px] border-separate border-spacing-0 text-left">
                            <caption class="sr-only">Equipos registrados con su marca, modelo y productos asociados</caption>
                            <thead>
                                <tr class="bg-slate-100 text-[11px] font-semibold text-slate-600">
                                    <th scope="col" class="rounded-l-lg px-3 py-3">Marca</th>
                                    <th scope="col" class="px-3 py-3">Equipo</th>
                                    <th scope="col" class="px-3 py-3">Modelo</th>
                                    <th scope="col" class="px-3 py-3">Productos asociados</th>
                                    <th scope="col" class="rounded-r-lg px-3 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($mostrarNuevoEquipo)
                                    <tr class="text-xs">
                                        <td class="rounded-l-lg border-y border-l border-blue-600 bg-blue-50 p-2">
                                            <form
                                                id="crear-equipo"
                                                method="POST"
                                                action="{{ route('admin.equipos.store') }}"
                                            >
                                                @csrf
                                                <label for="nuevo-equipo-marca" class="sr-only">Marca del equipo</label>
                                                <select
                                                    id="nuevo-equipo-marca"
                                                    name="id_marca"
                                                    required
                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                    <option value="">Selecciona marca</option>
                                                    @foreach ($marcas as $marca)
                                                        <option
                                                            value="{{ $marca->id }}"
                                                            @selected((string) old('id_marca') === (string) $marca->id)
                                                        >
                                                            {{ $marca->nombre }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('id_marca')
                                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                                @enderror
                                            </form>
                                        </td>
                                        <td class="border-y border-blue-600 bg-blue-50 p-2">
                                            <label for="nuevo-equipo-nombre" class="sr-only">Equipo *</label>
                                            <input
                                                id="nuevo-equipo-nombre"
                                                form="crear-equipo"
                                                name="nombre"
                                                type="text"
                                                value="{{ old('nombre') }}"
                                                maxlength="120"
                                                required
                                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                            >
                                            @error('nombre')
                                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td class="border-y border-blue-600 bg-blue-50 p-2">
                                            <label for="nuevo-equipo-modelo" class="sr-only">Modelo del equipo (opcional)</label>
                                            <input
                                                id="nuevo-equipo-modelo"
                                                form="crear-equipo"
                                                name="modelo"
                                                type="text"
                                                value="{{ old('modelo') }}"
                                                maxlength="120"
                                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                            >
                                            @error('modelo')
                                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td class="border-y border-blue-600 bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700">
                                            @if ($marcas->isEmpty())
                                                <span class="block font-normal text-slate-700">
                                                    Registra una marca antes de crear un equipo.
                                                </span>
                                                <a
                                                    href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas', 'nueva_marca' => 1]) }}"
                                                    class="mt-1 inline-block font-semibold text-blue-700 underline underline-offset-2"
                                                >
                                                    Ir a marcas
                                                </a>
                                            @else
                                                Nuevo equipo
                                            @endif
                                        </td>
                                        <td class="rounded-r-lg border-y border-r border-blue-600 bg-blue-50 p-2 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <a
                                                    href="{{ route('admin.equipos-marcas.index', ['tab' => 'equipos']) }}"
                                                    class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700"
                                                >
                                                    Cancelar
                                                </a>
                                                <button
                                                    type="submit"
                                                    form="crear-equipo"
                                                    @disabled($marcas->isEmpty())
                                                    class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-2 text-[11px] font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-400"
                                                >
                                                    Guardar
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endif

                                @foreach ($equipos as $equipo)
                                    <tr class="border-b border-slate-200 text-xs">
                                        @if ($editarEquipoId === $equipo->id)
                                            <td class="rounded-l-lg border-y border-l border-blue-600 bg-blue-50 p-2">
                                                <form
                                                    id="editar-equipo-{{ $equipo->id }}"
                                                    method="POST"
                                                    action="{{ route('admin.equipos.update', $equipo->id) }}"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                </form>
                                                <label for="equipo-{{ $equipo->id }}-marca" class="sr-only">Marca del equipo</label>
                                                <select
                                                    id="equipo-{{ $equipo->id }}-marca"
                                                    form="editar-equipo-{{ $equipo->id }}"
                                                    name="id_marca"
                                                    required
                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                    @foreach ($marcas as $marca)
                                                        <option
                                                            value="{{ $marca->id }}"
                                                            @selected((string) old('id_marca', $equipo->id_marca) === (string) $marca->id)
                                                        >
                                                            {{ $marca->nombre }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('id_marca')
                                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td class="border-y border-blue-600 bg-blue-50 p-2">
                                                <label for="equipo-{{ $equipo->id }}-nombre" class="sr-only">Nombre del equipo</label>
                                                <input
                                                    id="equipo-{{ $equipo->id }}-nombre"
                                                    form="editar-equipo-{{ $equipo->id }}"
                                                    name="nombre"
                                                    type="text"
                                                    value="{{ old('nombre', $equipo->nombre) }}"
                                                    maxlength="120"
                                                    required
                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                @error('nombre')
                                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td class="border-y border-blue-600 bg-blue-50 p-2">
                                                <label for="equipo-{{ $equipo->id }}-modelo" class="sr-only">Modelo del equipo (opcional)</label>
                                                <input
                                                    id="equipo-{{ $equipo->id }}-modelo"
                                                    form="editar-equipo-{{ $equipo->id }}"
                                                    name="modelo"
                                                    type="text"
                                                    value="{{ old('modelo', $equipo->modelo) }}"
                                                    maxlength="120"
                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                @error('modelo')
                                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td class="border-y border-blue-600 bg-blue-50 px-3 py-2 text-xs text-blue-700">
                                                {{ $equipo->productos_asociados }}
                                                {{ (int) $equipo->productos_asociados === 1 ? 'producto' : 'productos' }}
                                            </td>
                                            <td class="rounded-r-lg border-y border-r border-blue-600 bg-blue-50 p-2 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <a
                                                        href="{{ route('admin.equipos-marcas.index', $filtrosActuales) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700"
                                                    >
                                                        Cancelar
                                                    </a>
                                                    <button
                                                        type="submit"
                                                        form="editar-equipo-{{ $equipo->id }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-2 text-[11px] font-semibold text-white hover:bg-blue-700"
                                                    >
                                                        Actualizar
                                                    </button>
                                                </div>
                                            </td>
                                        @else
                                            <th scope="row" class="px-3 py-4 font-medium text-slate-800">
                                                {{ $equipo->marca->nombre }}
                                            </th>
                                            <td class="px-3 py-4 font-semibold text-slate-900">
                                                {{ $equipo->nombre }}
                                            </td>
                                            <td class="px-3 py-4 text-slate-600">
                                                {{ $equipo->modelo ?? '—' }}
                                            </td>
                                            <td class="px-3 py-4 text-slate-600">
                                                {{ $equipo->productos_asociados }}
                                                {{ (int) $equipo->productos_asociados === 1 ? 'producto' : 'productos' }}
                                            </td>
                                            <td class="px-3 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <a
                                                        href="{{ route('admin.equipos-marcas.index', [...$filtrosActuales, 'editar_equipo' => $equipo->id]) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                    >
                                                        Editar
                                                    </a>
                                                    <a
                                                        href="{{ route('admin.equipos-marcas.index', [...$filtrosActuales, 'confirmar_equipo' => $equipo->id]) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg bg-red-50 px-3 text-xs font-semibold text-red-700 hover:bg-red-100 focus:outline-2 focus:outline-offset-2 focus:outline-red-600"
                                                    >
                                                        Eliminar
                                                    </a>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $equipos->links('pagination.electrofix', [
                        'nombreElementos' => 'equipos',
                        'mostrarCantidadPorPagina' => true,
                        'formularioFiltro' => 'buscar-equipos-form',
                    ]) }}
                @endif
            </section>
        @else
            <form
                id="buscar-marcas-form"
                method="GET"
                action="{{ route('admin.equipos-marcas.index') }}"
                data-admin-search-form="marcas"
                class="grid gap-3 rounded-xl border border-slate-300 bg-white p-4 md:grid-cols-[minmax(0,1fr)_240px_auto]"
            >
                <input
                    type="hidden"
                    name="tab"
                    value="marcas"
                >
                <div>
                    <label
                        for="buscar-marca"
                        class="sr-only"
                    >
                        Buscar marca por nombre
                    </label>
                    <input
                        id="buscar-marca"
                        name="buscar"
                        data-admin-search-input
                        type="search"
                        value="{{ $buscar }}"
                        maxlength="100"
                        placeholder="Buscar marca por nombre..."
                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>
                <div>
                    <label
                        for="filtro-uso-marca"
                        class="sr-only"
                    >
                        Filtrar marcas por equipos registrados
                    </label>
                    <select
                        id="filtro-uso-marca"
                        name="uso"
                        data-admin-search-filter
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="todos" @selected($uso === 'todos')>Uso: todos</option>
                        <option value="con_equipos" @selected($uso === 'con_equipos')>Con equipos</option>
                        <option value="sin_equipos" @selected($uso === 'sin_equipos')>Sin equipos</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                    >
                        Buscar
                    </button>
                    @if ($buscar !== '' || $uso !== 'todos')
                        <a
                            href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas']) }}"
                            class="text-xs font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-900"
                        >
                            Limpiar
                        </a>
                    @endif
                </div>
                <p
                    data-admin-search-status
                    role="status"
                    aria-live="polite"
                    class="min-h-4 text-[11px] text-slate-500 md:col-span-3"
                ></p>
            </form>

            <section
                data-admin-search-results="marcas"
                data-result-count="{{ $listaMarcas->total() }}"
                role="region"
                aria-label="Resultados de marcas"
                aria-labelledby="marcas-titulo"
                class="rounded-xl border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] sm:p-5"
            >
                <h2
                    id="marcas-titulo"
                    class="text-lg font-bold"
                >
                    Marcas registradas
                </h2>

                @if ($listaMarcas->isEmpty() && ! $mostrarNuevaMarca)
                    <div class="mt-5 rounded-lg bg-slate-50 px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">
                            {{ $buscar !== '' ? 'No se encontraron marcas.' : 'Aún no hay marcas registradas.' }}
                        </p>
                        @if ($buscar !== '')
                            <a
                                href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas']) }}"
                                class="mt-2 inline-block text-xs font-semibold text-blue-700 underline underline-offset-4"
                            >
                                Limpiar búsqueda
                            </a>
                        @endif
                    </div>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[620px] border-separate border-spacing-0 text-left">
                            <caption class="sr-only">Marcas registradas con sus equipos y variantes asociados</caption>
                            <thead>
                                <tr class="bg-slate-100 text-[11px] font-semibold text-slate-600">
                                    <th scope="col" class="rounded-l-lg px-3 py-3">Marca</th>
                                    <th scope="col" class="px-3 py-3">Equipos registrados</th>
                                    <th scope="col" class="px-3 py-3">Variantes registradas</th>
                                    <th scope="col" class="rounded-r-lg px-3 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($mostrarNuevaMarca)
                                    <tr class="text-xs">
                                        <td class="rounded-l-lg border-y border-l border-blue-600 bg-blue-50 p-2">
                                            <form
                                                id="crear-marca"
                                                method="POST"
                                                action="{{ route('admin.marcas.store') }}"
                                            >
                                                @csrf
                                                <label for="nueva-marca-nombre" class="sr-only">Nombre de la marca</label>
                                                <input
                                                    id="nueva-marca-nombre"
                                                    name="nombre"
                                                    type="text"
                                                    value="{{ old('nombre') }}"
                                                    maxlength="100"
                                                    required
                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                @error('nombre')
                                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                                @enderror
                                            </form>
                                        </td>
                                        <td class="border-y border-blue-600 bg-blue-50 px-3 py-2 text-slate-500">—</td>
                                        <td class="border-y border-blue-600 bg-blue-50 px-3 py-2 text-slate-500">—</td>
                                        <td class="rounded-r-lg border-y border-r border-blue-600 bg-blue-50 p-2 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <a
                                                    href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas']) }}"
                                                    class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700"
                                                >
                                                    Cancelar
                                                </a>
                                                <button
                                                    type="submit"
                                                    form="crear-marca"
                                                    class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-2 text-[11px] font-semibold text-white hover:bg-blue-700"
                                                >
                                                    Guardar
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endif

                                @foreach ($listaMarcas as $marca)
                                    <tr class="border-b border-slate-200 text-xs">
                                        @if ($editarMarcaId === $marca->id)
                                            <td class="rounded-l-lg border-y border-l border-blue-600 bg-blue-50 p-2">
                                                <form
                                                    id="editar-marca-{{ $marca->id }}"
                                                    method="POST"
                                                    action="{{ route('admin.marcas.update', $marca->id) }}"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                </form>
                                                <label for="marca-{{ $marca->id }}-nombre" class="sr-only">Nombre de la marca</label>
                                                <input
                                                    id="marca-{{ $marca->id }}-nombre"
                                                    form="editar-marca-{{ $marca->id }}"
                                                    name="nombre"
                                                    type="text"
                                                    value="{{ old('nombre', $marca->nombre) }}"
                                                    maxlength="100"
                                                    required
                                                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                                >
                                                @error('nombre')
                                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td class="border-y border-blue-600 bg-blue-50 px-3 py-2 text-slate-600">
                                                {{ $marca->equipos_count }}
                                                {{ $marca->equipos_count === 1 ? 'equipo' : 'equipos' }}
                                            </td>
                                            <td class="border-y border-blue-600 bg-blue-50 px-3 py-2 text-slate-600">
                                                {{ $marca->variantes_count }}
                                                {{ $marca->variantes_count === 1 ? 'variante' : 'variantes' }}
                                            </td>
                                            <td class="rounded-r-lg border-y border-r border-blue-600 bg-blue-50 p-2 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <a
                                                        href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas']) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700"
                                                    >
                                                        Cancelar
                                                    </a>
                                                    <button
                                                        type="submit"
                                                        form="editar-marca-{{ $marca->id }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-2 text-[11px] font-semibold text-white hover:bg-blue-700"
                                                    >
                                                        Actualizar
                                                    </button>
                                                </div>
                                            </td>
                                        @else
                                            <th scope="row" class="px-3 py-4 font-semibold text-slate-900">
                                                {{ $marca->nombre }}
                                            </th>
                                            <td class="px-3 py-4 text-slate-600">
                                                {{ $marca->equipos_count }}
                                                {{ $marca->equipos_count === 1 ? 'equipo' : 'equipos' }}
                                            </td>
                                            <td class="px-3 py-4 text-slate-600">
                                                {{ $marca->variantes_count }}
                                                {{ $marca->variantes_count === 1 ? 'variante' : 'variantes' }}
                                            </td>
                                            <td class="px-3 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <a
                                                        href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas', 'editar_marca' => $marca->id]) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                    >
                                                        Editar
                                                    </a>
                                                    <a
                                                        href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas', 'confirmar_marca' => $marca->id]) }}"
                                                        class="inline-flex min-h-9 items-center rounded-lg bg-red-50 px-3 text-xs font-semibold text-red-700 hover:bg-red-100 focus:outline-2 focus:outline-offset-2 focus:outline-red-600"
                                                    >
                                                        Eliminar
                                                    </a>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $listaMarcas->links('pagination.electrofix', [
                        'nombreElementos' => 'marcas',
                        'mostrarCantidadPorPagina' => true,
                        'formularioFiltro' => 'buscar-marcas-form',
                    ]) }}
                @endif
            </section>
        @endif

        @php
            $equipoAEliminar = $equipos->firstWhere('id', $confirmarEquipoId);
            $marcaAEliminar = $listaMarcas?->getCollection()
                ->firstWhere('id', $confirmarMarcaId);
        @endphp

        @if ($tab === 'equipos' && $equipoAEliminar)
            <dialog
                open
                aria-labelledby="eliminar-equipo-titulo"
                class="fixed inset-0 z-50 m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/40"
            >
                <div class="space-y-4 p-5 sm:p-6">
                    <h2
                        id="eliminar-equipo-titulo"
                        class="text-lg font-bold"
                    >
                        Eliminar equipo
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ $equipoAEliminar->marca->nombre }} {{ $equipoAEliminar->nombre }}
                        @if ($equipoAEliminar->modelo)
                            ({{ $equipoAEliminar->modelo }})
                        @endif
                    </p>
                    @if ($errors->has('equipo'))
                        <div
                            role="alert"
                            class="rounded-lg bg-blue-50 p-4 text-sm"
                        >
                            <p class="font-semibold text-red-700">No se puede eliminar este equipo</p>
                            <p class="mt-2">{{ $errors->first('equipo') }}</p>
                        </div>
                    @else
                        <p class="text-sm text-slate-600">
                            ¿Confirmas que deseas eliminar este equipo? Esta acción no se puede deshacer.
                        </p>
                    @endif
                    <div class="flex justify-end gap-2">
                        <a
                            href="{{ route('admin.equipos-marcas.index', $filtrosActuales) }}"
                            class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 text-xs font-semibold hover:bg-slate-50"
                        >
                            Volver
                        </a>
                        @if (! $errors->has('equipo'))
                            <form
                                method="POST"
                                action="{{ route('admin.equipos.destroy', $equipoAEliminar->id) }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    @disabled((int) $equipoAEliminar->productos_asociados > 0)
                                    class="inline-flex min-h-10 items-center rounded-lg bg-red-600 px-4 text-xs font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                >
                                    Eliminar
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </dialog>
        @endif

        @if ($tab === 'marcas' && $marcaAEliminar)
            <dialog
                open
                aria-labelledby="eliminar-marca-titulo"
                class="fixed inset-0 z-50 m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/40"
            >
                <div class="space-y-4 p-5 sm:p-6">
                    <h2
                        id="eliminar-marca-titulo"
                        class="text-lg font-bold"
                    >
                        Eliminar marca
                    </h2>
                    <p class="text-xs text-slate-500">{{ $marcaAEliminar->nombre }}</p>
                    @if ($errors->has('marca'))
                        <div
                            role="alert"
                            class="rounded-lg bg-blue-50 p-4 text-sm"
                        >
                            <p class="font-semibold text-red-700">No se puede eliminar esta marca</p>
                            <p class="mt-2">{{ $errors->first('marca') }}</p>
                        </div>
                    @else
                        <p class="text-sm text-slate-600">
                            ¿Confirmas que deseas eliminar esta marca? Esta acción no se puede deshacer.
                        </p>
                    @endif
                    <div class="flex justify-end gap-2">
                        <a
                            href="{{ route('admin.equipos-marcas.index', ['tab' => 'marcas']) }}"
                            class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 text-xs font-semibold hover:bg-slate-50"
                        >
                            Volver
                        </a>
                        @if (! $errors->has('marca'))
                            <form
                                method="POST"
                                action="{{ route('admin.marcas.destroy', $marcaAEliminar->id) }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    @disabled($marcaAEliminar->equipos_count > 0 || $marcaAEliminar->variantes_count > 0)
                                    class="inline-flex min-h-10 items-center rounded-lg bg-red-600 px-4 text-xs font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                >
                                    Eliminar
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </dialog>
        @endif
    </div>
@endsection
