@extends('layouts.panel')

@section('title', 'Mi perfil')

@section('content')
    <div class="mx-auto max-w-[1060px]">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[23px]">
            Mi perfil
        </h1>

        @if (session('status'))
            <div
                class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                role="status"
            >
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div
                class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                role="alert"
            >
                <p class="font-semibold">Revisa los datos indicados.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mx-auto mt-8 max-w-[954px] space-y-5">
            <section
                class="rounded-xl border border-slate-300 bg-white p-5 sm:p-6"
                aria-labelledby="datos-titulo"
            >
                <h2 id="datos-titulo" class="text-base font-bold">Información personal</h2>
                <div class="my-6 border-t border-slate-300"></div>

                <form method="POST" action="{{ route('perfil.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-x-5 gap-y-3 sm:grid-cols-2">
                        <div>
                            <label for="nombres" class="mb-1.5 block text-[11px] font-semibold">
                                Nombres
                            </label>
                            <input
                                id="nombres"
                                name="nombres"
                                value="{{ old('nombres', $usuario->nombres) }}"
                                maxlength="100"
                                required
                                @readonly(! $puedeEditar)
                                aria-invalid="{{ $errors->has('nombres') ? 'true' : 'false' }}"
                                class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-blue-50"
                            >
                            @error('nombres')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="apellidos" class="mb-1.5 block text-[11px] font-semibold">
                                Apellidos
                            </label>
                            <input
                                id="apellidos"
                                name="apellidos"
                                value="{{ old('apellidos', $usuario->apellidos) }}"
                                maxlength="100"
                                required
                                @readonly(! $puedeEditar)
                                aria-invalid="{{ $errors->has('apellidos') ? 'true' : 'false' }}"
                                class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-blue-50"
                            >
                            @error('apellidos')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="codigo_usuario" class="mb-1.5 block text-[11px] font-semibold">
                                Código de personal
                            </label>
                            <input
                                id="codigo_usuario"
                                value="{{ $usuario->codigo_usuario }}"
                                readonly
                                class="h-9 w-full rounded-[7px] border border-slate-300 bg-blue-50 px-3 text-xs text-slate-700"
                            >
                        </div>
                        <div>
                            <label for="correo" class="mb-1.5 block text-[11px] font-semibold">
                                Correo electrónico
                            </label>
                            <input
                                id="correo"
                                name="correo"
                                type="email"
                                value="{{ old('correo', $usuario->correo) }}"
                                maxlength="254"
                                required
                                @readonly(! $puedeEditar)
                                aria-invalid="{{ $errors->has('correo') ? 'true' : 'false' }}"
                                class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-blue-50"
                            >
                            @error('correo')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="telefono" class="mb-1.5 block text-[11px] font-semibold">
                                Teléfono
                            </label>
                            <input
                                id="telefono"
                                name="telefono"
                                value="{{ old('telefono', $usuario->telefono) }}"
                                maxlength="25"
                                required
                                @readonly(! $puedeEditar)
                                aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}"
                                class="h-9 w-full rounded-[7px] border border-slate-300 px-3 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-blue-50"
                            >
                            @error('telefono')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="rol" class="mb-1.5 block text-[11px] font-semibold">
                                Rol
                            </label>
                            <input
                                id="rol"
                                value="{{ ucfirst(mb_strtolower($usuario->rol)) }}"
                                readonly
                                class="h-9 w-full rounded-[7px] border border-slate-300 bg-blue-50 px-3 text-xs text-slate-700"
                            >
                        </div>
                    </div>

                    @if ($puedeEditar)
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                class="min-h-9 w-full rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 sm:w-[210px]"
                            >
                                Guardar cambios
                            </button>
                        </div>
                    @endif
                </form>
            </section>

            <section
                class="rounded-xl border border-slate-300 bg-white p-5 sm:p-6"
                aria-labelledby="seguridad-titulo"
            >
                <h2 id="seguridad-titulo" class="text-base font-bold">Contraseña y seguridad</h2>
                <button
                    type="button"
                    data-dialog-open="cambiar-contrasena"
                    class="mt-8 inline-flex min-h-11 w-full items-center rounded-[10px] bg-blue-50 px-4 text-left text-[13px] font-semibold text-slate-900 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 sm:w-[210px]"
                >
                    Cambiar contraseña
                </button>
            </section>
        </div>
    </div>

    @include('auth.partials.cambiar_contrasena')
@endsection
