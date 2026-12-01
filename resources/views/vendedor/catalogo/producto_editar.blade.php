@extends('layouts.panel')

@section('title', 'Editar producto')
@section('panel_heading', 'Editar producto')

@section('content')
    <div class="mx-auto w-full max-w-3xl space-y-5">
        <a
            href="{{ route('vendedor.catalogo.index') }}"
            class="inline-flex min-h-8 items-center text-xs font-semibold text-blue-700"
        >
            ‹ Volver al catálogo
        </a>

        @if ($errors->any())
            <div
                role="alert"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('vendedor.catalogo.update', $producto->id) }}"
            class="space-y-5 rounded-xl border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)] sm:p-6"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="compatibilidad_enviada" value="1">

            <div
                role="alert"
                class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800"
            >
                Modificar este producto afectará a todas sus variantes
            </div>

            <div>
                <label for="producto-nombre-editar" class="mb-2 block text-xs font-semibold">Nombre</label>
                <input
                    id="producto-nombre-editar"
                    name="nombre"
                    value="{{ old('nombre', $producto->nombre) }}"
                    maxlength="160"
                    required
                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <span class="mb-2 block text-xs font-semibold">Categoría (no modificable)</span>
                    <p class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-3 text-sm">
                        {{ $producto->categoria->nombre }}
                    </p>
                </div>
                <div>
                    <label for="producto-modelo-editar" class="mb-2 block text-xs font-semibold">Modelo</label>
                    <input
                        id="producto-modelo-editar"
                        name="modelo"
                        value="{{ old('modelo', $producto->modelo) }}"
                        maxlength="120"
                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>
            </div>

            <div>
                <label for="producto-descripcion-editar" class="mb-2 block text-xs font-semibold">Descripción</label>
                <textarea
                    id="producto-descripcion-editar"
                    name="descripcion"
                    rows="4"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >{{ old('descripcion', $producto->descripcion) }}</textarea>
            </div>

            <fieldset class="space-y-3">
                <legend class="text-xs font-semibold">Equipos compatibles</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($equipos as $equipo)
                        <label class="flex min-h-10 items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs">
                            <input
                                type="checkbox"
                                name="compatibilidad[]"
                                value="{{ $equipo->id }}"
                                @checked(in_array((int) $equipo->id, array_map('intval', old('compatibilidad', $compatibilidades)), true))
                                class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-600"
                            >
                            <span>{{ $equipo->marca->nombre }} {{ $equipo->nombre }} {{ $equipo->modelo }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex flex-col-reverse justify-end gap-2 sm:flex-row">
                <a
                    href="{{ route('vendedor.catalogo.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700"
                >
                    Cancelar
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700"
                >
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
