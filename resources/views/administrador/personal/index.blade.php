@extends('layouts.panel')

@section('title', 'Gestión de personal')
@section('panel_heading', 'Gestión de personal')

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

        @if ($errors->any())
            <div
                role="alert"
                class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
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
                href="{{ route('admin.personal.index', ['registrar' => 1]) }}"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
            >
                <img
                    src="{{ asset('images/admin/personal/agregar.svg') }}"
                    alt=""
                    width="21"
                    height="21"
                    class="size-[21px]"
                >
                Registrar personal
            </a>
        </div>

        <section
            class="mt-5 grid gap-4 md:grid-cols-3"
            aria-label="Resumen de cuentas de personal"
        >
            @foreach ([
                ['titulo' => 'Personal registrado', 'total' => $totalPersonal, 'detalle' => 'Total de cuentas', 'icono' => 'personal.svg'],
                ['titulo' => 'Vendedores', 'total' => $totalVendedores, 'detalle' => 'Personal de ventas', 'icono' => 'vendedor.svg'],
                ['titulo' => 'Administradores', 'total' => $totalAdministradores, 'detalle' => 'Acceso administrativo', 'icono' => 'administrador.svg'],
            ] as $indicador)
                <article class="flex min-h-[110px] items-start justify-between rounded-[11px] border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)]">
                    <div>
                        <h2 class="text-[13px] font-semibold text-slate-500">{{ $indicador['titulo'] }}</h2>
                        <p class="mt-1 text-3xl font-bold text-slate-900">{{ $indicador['total'] }}</p>
                        <p class="mt-1 text-[11px] text-slate-500">{{ $indicador['detalle'] }}</p>
                    </div>
                    <span
                        class="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-lg text-blue-600"
                        aria-hidden="true"
                    >
                        <img
                            src="{{ asset('images/admin/personal/'.$indicador['icono']) }}"
                            alt=""
                            width="21"
                            height="21"
                            class="size-[21px]"
                        >
                    </span>
                </article>
            @endforeach
        </section>

        <section
            class="mt-5 rounded-[11px] border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(8,15,36,0.09)] sm:p-5"
            aria-labelledby="personal-titulo"
        >
            <h2 id="personal-titulo" class="text-lg font-bold">Personal registrado</h2>

            <form
                method="GET"
                action="{{ route('admin.personal.index') }}"
                data-admin-search-form="personal"
                class="mt-5 grid gap-3 lg:grid-cols-[minmax(260px,1fr)_210px_210px_auto]"
            >
                <div class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-300 px-3">
                    <label for="buscar-personal" class="sr-only">Buscar personal</label>
                    <img
                        src="{{ asset('images/admin/personal/buscar.svg') }}"
                        alt=""
                        width="20"
                        height="20"
                        class="size-5"
                    >
                    <input
                        id="buscar-personal"
                        name="buscar"
                        data-admin-search-input
                        type="search"
                        value="{{ $filtros['buscar'] ?? '' }}"
                        maxlength="120"
                        placeholder="Buscar por nombre, código o correo..."
                        class="h-11 min-w-0 flex-1 border-0 bg-transparent text-xs text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-0"
                    >
                </div>
                <div class="relative">
                    <label for="filtro-rol" class="sr-only">Filtrar por rol</label>
                    <select
                        id="filtro-rol"
                        name="rol"
                        data-admin-search-filter
                        class="h-11 w-full appearance-none rounded-lg border border-slate-300 bg-white px-3 pr-9 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="todos" @selected(($filtros['rol'] ?? 'todos') === 'todos')>Todos los roles</option>
                        <option value="VENDEDOR" @selected(($filtros['rol'] ?? '') === 'VENDEDOR')>Vendedor</option>
                        <option value="ADMINISTRADOR" @selected(($filtros['rol'] ?? '') === 'ADMINISTRADOR')>Administrador</option>
                    </select>
                    <img
                        src="{{ asset('images/admin/personal/desplegar.svg') }}"
                        alt=""
                        width="17"
                        height="17"
                        class="pointer-events-none absolute right-3 top-3 size-[17px]"
                    >
                </div>
                <div class="relative">
                    <label for="filtro-estado" class="sr-only">Filtrar por estado</label>
                    <select
                        id="filtro-estado"
                        name="estado"
                        data-admin-search-filter
                        class="h-11 w-full appearance-none rounded-lg border border-slate-300 bg-white px-3 pr-9 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                        <option value="todos" @selected(($filtros['estado'] ?? 'todos') === 'todos')>Todos los estados</option>
                        <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activo</option>
                        <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactivo</option>
                    </select>
                    <img
                        src="{{ asset('images/admin/personal/desplegar.svg') }}"
                        alt=""
                        width="17"
                        height="17"
                        class="pointer-events-none absolute right-3 top-3 size-[17px]"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <label for="por-pagina" class="sr-only">Cuentas por página</label>
                    <div class="relative">
                        <select
                            id="por-pagina"
                            name="por_pagina"
                            data-admin-search-filter
                            class="h-11 appearance-none rounded-lg border border-slate-300 bg-white px-3 pr-9 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                        >
                            @foreach ([10, 15, 20] as $cantidad)
                                <option
                                    value="{{ $cantidad }}"
                                    @selected((int) ($filtros['por_pagina'] ?? 10) === $cantidad)
                                >
                                    {{ $cantidad }} por página
                                </option>
                            @endforeach
                        </select>
                        <img
                            src="{{ asset('images/admin/personal/desplegar.svg') }}"
                            alt=""
                            width="17"
                            height="17"
                            class="pointer-events-none absolute right-3 top-3 size-[17px]"
                        >
                    </div>
                    <button
                        type="submit"
                        class="min-h-11 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                        data-admin-search-submit
                    >
                        Aplicar
                    </button>
                </div>
                <p
                    data-admin-search-status
                    role="status"
                    aria-live="polite"
                    class="min-h-4 text-[11px] text-slate-500 lg:col-span-4"
                ></p>
            </form>

            <div
                data-admin-search-results="personal"
                data-result-count="{{ $personal->total() }}"
                role="region"
                aria-label="Resultados de personal"
                aria-live="polite"
            >
                @if ($personal->isEmpty())
                    <div class="mt-4 rounded-lg bg-slate-50 px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">
                            {{ ($filtros['buscar'] ?? '') === '' ? 'Aún no hay cuentas de personal.' : 'No se encontraron cuentas de personal.' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Ajusta la búsqueda o registra una cuenta nueva.
                        </p>
                    </div>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[850px] border-separate border-spacing-0 text-left">
                            <caption class="sr-only">
                                Cuentas de vendedores y administradores
                            </caption>
                            <thead>
                                <tr class="bg-slate-100 text-[11px] font-semibold text-slate-600">
                                    <th scope="col" class="rounded-l-lg px-3 py-3">Personal</th>
                                    <th scope="col" class="px-3 py-3">Código</th>
                                    <th scope="col" class="px-3 py-3">Rol</th>
                                    <th scope="col" class="px-3 py-3">Correo electrónico</th>
                                    <th scope="col" class="px-3 py-3">Estado</th>
                                    <th scope="col" class="rounded-r-lg px-3 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($personal as $usuario)
                                    @php
                                        $iniciales = mb_strtoupper(
                                            mb_substr($usuario->nombres, 0, 1)
                                            .mb_substr($usuario->apellidos, 0, 1),
                                        );
                                        $esPropio = (int) $usuario->id === (int) auth()->id();
                                    @endphp
                                    <tr @class([
                                        'text-xs',
                                        'bg-slate-50' => $loop->even,
                                        'bg-white' => $loop->odd,
                                    ])>
                                        <th scope="row" class="border-b border-slate-200 px-3 py-3 font-medium">
                                            <span class="flex items-center gap-3">
                                                <span
                                                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[11px] font-semibold text-blue-700"
                                                    aria-hidden="true"
                                                >
                                                    {{ $iniciales }}
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-semibold text-slate-900">
                                                        {{ $usuario->nombres }} {{ $usuario->apellidos }}
                                                        @if ($esPropio)
                                                            <span class="text-slate-500">(tú)</span>
                                                        @endif
                                                    </span>
                                                    <span class="mt-1 block text-[11px] text-slate-500">
                                                        {{ $usuario->telefono }}
                                                    </span>
                                                </span>
                                            </span>
                                        </th>
                                        <td class="border-b border-slate-200 px-3 py-3 text-slate-600">
                                            {{ $usuario->codigo_usuario }}
                                        </td>
                                        <td class="border-b border-slate-200 px-3 py-3 text-slate-800">
                                            {{ $usuario->rol === 'VENDEDOR' ? 'Vendedor' : 'Administrador' }}
                                        </td>
                                        <td class="border-b border-slate-200 px-3 py-3 text-slate-600">
                                            {{ $usuario->correo }}
                                        </td>
                                        <td class="border-b border-slate-200 px-3 py-3">
                                            <span @class([
                                                'inline-flex min-w-20 justify-center rounded-full px-3 py-1.5 text-[10px] font-semibold',
                                                'bg-emerald-50 text-emerald-700' => (int) $usuario->estado === 1,
                                                'bg-slate-100 text-slate-600' => (int) $usuario->estado === 0,
                                            ])>
                                                {{ (int) $usuario->estado === 1 ? 'Activo' : 'Inactivo' }}
                                            </span>
                                        </td>
                                        <td class="border-b border-slate-200 px-3 py-3">
                                            <div class="flex justify-end gap-2">
                                                <a
                                                    href="{{ route('admin.personal.index', ['editar' => $usuario->id]) }}"
                                                    class="inline-flex min-h-8 items-center justify-center rounded-md border border-slate-300 px-3 text-[11px] font-semibold text-blue-700 hover:bg-blue-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                >
                                                    Editar
                                                </a>
                                                @if ((int) $usuario->estado === 1 && $esPropio)
                                                    <button
                                                        type="button"
                                                        disabled
                                                        aria-describedby="restriccion-propia-{{ $usuario->id }}"
                                                        class="min-h-8 cursor-not-allowed rounded-md border border-slate-200 px-3 text-[11px] font-semibold text-slate-400"
                                                    >
                                                        Desactivar
                                                    </button>
                                                @else
                                                    <a
                                                        href="{{ route('admin.personal.index', ['confirmar_estado' => $usuario->id]) }}"
                                                        class="inline-flex min-h-8 items-center justify-center rounded-md border border-slate-300 px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                                                    >
                                                        {{ (int) $usuario->estado === 1 ? 'Desactivar' : 'Activar' }}
                                                    </a>
                                                @endif
                                            </div>
                                            @if ((int) $usuario->estado === 1 && $esPropio)
                                                <p
                                                    id="restriccion-propia-{{ $usuario->id }}"
                                                    class="mt-1 text-right text-[10px] text-slate-500"
                                                >
                                                    No puedes desactivar tu cuenta.
                                                </p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-slate-500">
                            Mostrando {{ $personal->firstItem() }}–{{ $personal->lastItem() }}
                            de {{ $personal->total() }} cuentas
                        </p>
                        <div data-admin-search-pagination="personal">
                            {{ $personal->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </section>

        @if ($mostrarRegistro)
            <dialog
                open
                data-open-on-load="true"
                class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-[min(92vw,540px)] overflow-y-auto rounded-l-xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50"
                aria-labelledby="registrar-personal-titulo"
            >
                <form
                    method="POST"
                    action="{{ route('admin.personal.store') }}"
                    class="flex min-h-full flex-col p-6 sm:p-8"
                >
                    @csrf
                    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-5">
                        <h2 id="registrar-personal-titulo" class="text-xl font-bold">Registrar personal</h2>
                        <a
                            href="{{ route('admin.personal.index') }}"
                            class="rounded p-2 text-slate-500 hover:bg-slate-100 focus:outline-2 focus:outline-blue-600"
                            aria-label="Cerrar formulario"
                        >
                            ×
                        </a>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        @foreach (['nombres' => 'Nombres', 'apellidos' => 'Apellidos'] as $campo => $etiqueta)
                            <div>
                                <label for="registrar-{{ $campo }}" class="mb-2 block text-xs font-semibold">
                                    {{ $etiqueta }}
                                </label>
                                <input
                                    id="registrar-{{ $campo }}"
                                    name="{{ $campo }}"
                                    value="{{ old($campo) }}"
                                    maxlength="100"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                                @error($campo)
                                    <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label for="registrar-correo" class="mb-2 block text-xs font-semibold">Correo electrónico</label>
                            <input
                                id="registrar-correo"
                                name="correo"
                                type="email"
                                value="{{ old('correo') }}"
                                maxlength="254"
                                required
                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                            @error('correo')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="registrar-telefono" class="mb-2 block text-xs font-semibold">Teléfono</label>
                            <input
                                id="registrar-telefono"
                                name="telefono"
                                value="{{ old('telefono') }}"
                                maxlength="25"
                                required
                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                            @error('telefono')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="registrar-contrasena" class="mb-2 block text-xs font-semibold">Contraseña inicial</label>
                            <input
                                id="registrar-contrasena"
                                name="contrasena"
                                type="password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                            @error('contrasena')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="registrar-rol" class="mb-2 block text-xs font-semibold">Rol asignado</label>
                            <select
                                id="registrar-rol"
                                name="rol"
                                required
                                class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                                <option value="VENDEDOR" @selected(old('rol', 'VENDEDOR') === 'VENDEDOR')>Vendedor</option>
                                <option value="ADMINISTRADOR" @selected(old('rol') === 'ADMINISTRADOR')>Administrador</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-auto flex justify-end gap-2 border-t border-slate-200 pt-5">
                        <a
                            href="{{ route('admin.personal.index') }}"
                            class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                        >
                            Registrar personal
                        </button>
                    </div>
                </form>
            </dialog>
        @endif

        @if ($personalSeleccionado)
            <dialog
                open
                data-open-on-load="true"
                class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-[min(92vw,540px)] overflow-y-auto rounded-l-xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50"
                aria-labelledby="editar-personal-titulo"
            >
                <form
                    method="POST"
                    action="{{ route('admin.personal.update', $personalSeleccionado->id) }}"
                    class="flex min-h-full flex-col p-6 sm:p-8"
                >
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-5">
                        <h2 id="editar-personal-titulo" class="text-xl font-bold">Editar personal</h2>
                        <a
                            href="{{ route('admin.personal.index') }}"
                            class="rounded p-2 text-slate-500 hover:bg-slate-100 focus:outline-2 focus:outline-blue-600"
                            aria-label="Cerrar formulario"
                        >
                            ×
                        </a>
                    </div>

                    <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <p class="text-sm font-semibold">
                            {{ $personalSeleccionado->nombres }} {{ $personalSeleccionado->apellidos }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $personalSeleccionado->codigo_usuario }}
                            · Cuenta {{ (int) $personalSeleccionado->estado === 1 ? 'activa' : 'inactiva' }}
                        </p>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        @foreach (['nombres' => 'Nombres', 'apellidos' => 'Apellidos'] as $campo => $etiqueta)
                            <div>
                                <label for="editar-{{ $campo }}" class="mb-2 block text-xs font-semibold">
                                    {{ $etiqueta }}
                                </label>
                                <input
                                    id="editar-{{ $campo }}"
                                    name="{{ $campo }}"
                                    value="{{ old($campo, $personalSeleccionado->$campo) }}"
                                    maxlength="100"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label for="editar-correo" class="mb-2 block text-xs font-semibold">Correo electrónico</label>
                            <input
                                id="editar-correo"
                                name="correo"
                                type="email"
                                value="{{ old('correo', $personalSeleccionado->correo) }}"
                                maxlength="254"
                                required
                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                        </div>
                        <div class="sm:col-span-2">
                            <label for="editar-telefono" class="mb-2 block text-xs font-semibold">Teléfono</label>
                            <input
                                id="editar-telefono"
                                name="telefono"
                                value="{{ old('telefono', $personalSeleccionado->telefono) }}"
                                maxlength="25"
                                required
                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                        </div>
                        <div class="sm:col-span-2">
                            <label for="editar-contrasena" class="mb-2 block text-xs font-semibold">
                                Nueva contraseña (opcional)
                            </label>
                            <input
                                id="editar-contrasena"
                                name="contrasena"
                                type="password"
                                autocomplete="new-password"
                                minlength="8"
                                placeholder="Dejar vacío para conservar la actual"
                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                        </div>
                        <div class="sm:col-span-2">
                            <label for="editar-rol" class="mb-2 block text-xs font-semibold">Rol asignado</label>
                            @if ((int) $personalSeleccionado->id === (int) auth()->id())
                                <input type="hidden" name="rol" value="{{ $personalSeleccionado->rol }}">
                                <input
                                    id="editar-rol"
                                    value="Administrador"
                                    readonly
                                    class="h-11 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-xs text-slate-600"
                                >
                                <p class="mt-1 text-[11px] text-slate-500">No puedes cambiar tu propio rol.</p>
                            @else
                                <select
                                    id="editar-rol"
                                    name="rol"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                                    <option value="VENDEDOR" @selected(old('rol', $personalSeleccionado->rol) === 'VENDEDOR')>Vendedor</option>
                                    <option value="ADMINISTRADOR" @selected(old('rol', $personalSeleccionado->rol) === 'ADMINISTRADOR')>Administrador</option>
                                </select>
                            @endif
                        </div>
                    </div>

                    <div class="mt-auto flex justify-end gap-2 border-t border-slate-200 pt-5">
                        <a
                            href="{{ route('admin.personal.index') }}"
                            class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                        >
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </dialog>
        @endif

        @if ($personalParaConfirmar)
            @php
                $vaActivar = (int) $personalParaConfirmar->estado === 0;
                $esPropioConfirmacion = (int) $personalParaConfirmar->id === (int) auth()->id();
            @endphp
            <dialog
                open
                data-open-on-load="true"
                class="fixed inset-0 m-auto w-[min(92vw,520px)] rounded-xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50"
                aria-labelledby="confirmar-estado-titulo"
            >
                <div class="p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="confirmar-estado-titulo" class="text-lg font-bold">
                                {{ $vaActivar ? 'Activar cuenta de personal' : 'Desactivar cuenta de personal' }}
                            </h2>
                            <p class="mt-4 text-sm font-medium text-slate-900">
                                ¿{{ $vaActivar ? 'Deseas activar' : 'Deseas desactivar' }} la cuenta de
                                {{ $personalParaConfirmar->nombres }} {{ $personalParaConfirmar->apellidos }}?
                            </p>
                            <p class="mt-2 text-xs text-slate-500">
                                {{ $personalParaConfirmar->rol === 'VENDEDOR' ? 'Vendedor' : 'Administrador' }}
                                · Cuenta {{ $vaActivar ? 'inactiva' : 'activa' }}
                            </p>
                        </div>
                        <a
                            href="{{ route('admin.personal.index') }}"
                            class="rounded p-2 text-slate-500 hover:bg-slate-100 focus:outline-2 focus:outline-blue-600"
                            aria-label="Cerrar confirmación"
                        >
                            ×
                        </a>
                    </div>

                    <div @class([
                        'mt-5 rounded-lg px-3 py-4 text-xs',
                        'bg-emerald-50 text-emerald-800' => $vaActivar,
                        'bg-red-50 text-red-800' => ! $vaActivar,
                    ])>
                        @if ($vaActivar)
                            La persona podrá volver a iniciar sesión. Verifica el rol antes de activarla.
                        @elseif ($esPropioConfirmacion)
                            No puedes desactivar tu propia cuenta.
                        @else
                            La persona perderá el acceso al sistema y su sesión se invalidará en la siguiente petición.
                        @endif
                    </div>

                    <div class="mt-6 flex justify-end gap-2 border-t border-slate-200 pt-5">
                        <a
                            href="{{ route('admin.personal.index') }}"
                            class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancelar
                        </a>
                        @unless ($esPropioConfirmacion && ! $vaActivar)
                            <form
                                method="POST"
                                action="{{ $vaActivar
                                    ? route('admin.personal.activar', $personalParaConfirmar->id)
                                    : route('admin.personal.desactivar', $personalParaConfirmar->id) }}"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    @class([
                                        'inline-flex min-h-10 items-center rounded-lg px-4 text-xs font-semibold text-white focus:outline-2 focus:outline-offset-2',
                                        'bg-blue-600 hover:bg-blue-700 focus:outline-blue-700' => $vaActivar,
                                        'bg-red-600 hover:bg-red-700 focus:outline-red-700' => ! $vaActivar,
                                    ])
                                >
                                    {{ $vaActivar ? 'Activar cuenta' : 'Desactivar cuenta' }}
                                </button>
                            </form>
                        @endunless
                    </div>
                </div>
            </dialog>
        @endif
    </div>
@endsection
