@extends('layouts.tienda')

@section('title', 'Mi perfil')

@section('content')
        <div class="mx-auto max-w-[1440px] px-6 pb-16 pt-12">
            <p class="text-xs font-medium text-slate-500">
                Inicio / Mi cuenta / Mi perfil
            </p>
            <h1 class="mt-4 text-3xl font-bold text-slate-900">Mi perfil</h1>

            @if (session('status'))
                <div
                    class="mt-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
                    role="status"
                >
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div
                    class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
                    role="alert"
                    aria-labelledby="errores-titulo"
                >
                    <p id="errores-titulo" class="font-semibold">Revisa los datos indicados.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-10 grid gap-6 lg:grid-cols-[298px_minmax(0,1fr)]">
                <aside class="rounded-[15px] border border-slate-300 bg-white p-5">
                    <div class="flex items-center gap-4">
                        <span class="flex size-[58px] shrink-0 items-center justify-center rounded-full bg-blue-100 text-lg font-bold text-blue-600">
                            {{ collect(explode(' ', $usuario->nombres))->map(fn ($parte) => mb_substr($parte, 0, 1))->take(2)->join('') }}
                        </span>
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $usuario->nombres }} {{ $usuario->apellidos }}</p>
                            <p class="mt-1 text-xs text-slate-500">Cuenta personal · {{ mb_strtolower($usuario->rol) }}</p>
                        </div>
                    </div>
                    <div class="my-5 border-t border-slate-300"></div>
                    <nav aria-label="Navegación de cuenta">
                        <a
                            href="#mis-datos"
                            class="block rounded-[10px] bg-blue-50 px-3 py-3 text-sm font-semibold text-blue-600 focus:outline-2 focus:outline-blue-600"
                            aria-current="page"
                        >
                            ◉ &nbsp; Mis datos
                        </a>
                        <a
                            href="{{ route('tienda.pedidos.index') }}"
                            class="mt-2 block rounded-[10px] px-3 py-3 text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-blue-600"
                        >
                            ▣ &nbsp; Mis pedidos
                        </a>
                        <form method="POST" action="{{ route('sesion.destroy') }}" class="mt-2">
                            @csrf
                            <button
                                type="submit"
                                class="w-full rounded-[10px] px-3 py-3 text-left text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-blue-600"
                            >
                                ⇥ &nbsp; Cerrar sesión
                            </button>
                        </form>
                    </nav>
                </aside>

                <div class="space-y-5">
                    <section
                        id="mis-datos"
                        class="rounded-[15px] border border-slate-300 bg-white p-6 sm:p-8"
                        aria-labelledby="datos-titulo"
                    >
                        <h2 id="datos-titulo" class="text-xl font-bold">Información personal</h2>
                        <div class="my-7 border-t border-slate-300"></div>

                        <form method="POST" action="{{ route('perfil.update') }}" class="space-y-5">
                            @csrf
                            @method('PUT')
                            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                                @foreach (['nombres' => 'Nombres', 'apellidos' => 'Apellidos'] as $campo => $etiqueta)
                                    <div>
                                        <label for="{{ $campo }}" class="mb-2 block text-xs font-semibold">{{ $etiqueta }}</label>
                                        <input
                                            id="{{ $campo }}"
                                            name="{{ $campo }}"
                                            value="{{ old($campo, $usuario->$campo) }}"
                                            maxlength="100"
                                            required
                                            @readonly(! $puedeEditar)
                                            aria-invalid="{{ $errors->has($campo) ? 'true' : 'false' }}"
                                            class="h-11 w-full rounded-[9px] border border-slate-300 px-3 text-[13px] text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-slate-50"
                                        >
                                        @error($campo)
                                            <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                                <div>
                                    <label for="codigo_usuario" class="mb-2 block text-xs font-semibold">
                                        Código de usuario (no editable)
                                    </label>
                                    <input
                                        id="codigo_usuario"
                                        value="{{ $usuario->codigo_usuario }}"
                                        readonly
                                        class="h-11 w-full rounded-[9px] border border-slate-300 bg-blue-50 px-3 text-[13px] text-slate-700"
                                    >
                                </div>
                                <div>
                                    <label for="rol" class="mb-2 block text-xs font-semibold">Rol (no editable)</label>
                                    <input
                                        id="rol"
                                        value="{{ $usuario->rol }}"
                                        readonly
                                        class="h-11 w-full rounded-[9px] border border-slate-300 bg-blue-50 px-3 text-[13px] text-slate-700"
                                    >
                                </div>
                                <div>
                                    <label for="correo" class="mb-2 block text-xs font-semibold">Correo electrónico</label>
                                    <input
                                        id="correo"
                                        name="correo"
                                        type="email"
                                        value="{{ old('correo', $usuario->correo) }}"
                                        maxlength="254"
                                        required
                                        @readonly(! $puedeEditar)
                                        aria-invalid="{{ $errors->has('correo') ? 'true' : 'false' }}"
                                        class="h-11 w-full rounded-[9px] border border-slate-300 px-3 text-[13px] text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-slate-50"
                                    >
                                    @error('correo')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="telefono" class="mb-2 block text-xs font-semibold">Teléfono</label>
                                    <input
                                        id="telefono"
                                        name="telefono"
                                        value="{{ old('telefono', $usuario->telefono) }}"
                                        maxlength="25"
                                        required
                                        @readonly(! $puedeEditar)
                                        aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}"
                                        class="h-11 w-full rounded-[9px] border border-slate-300 px-3 text-[13px] text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 read-only:bg-slate-50"
                                    >
                                    @error('telefono')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            @if ($puedeEditar)
                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        class="min-h-11 w-full rounded-[10px] bg-blue-600 px-5 text-[13px] font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 sm:w-[210px]"
                                    >
                                        Guardar cambios
                                    </button>
                                </div>
                            @endif
                        </form>
                    </section>

                    <section
                        id="seguridad"
                        class="rounded-[15px] border border-slate-300 bg-white p-6 sm:p-8"
                        aria-labelledby="seguridad-titulo"
                    >
                        <h2 id="seguridad-titulo" class="text-lg font-bold">Contraseña y seguridad</h2>
                        <button
                            type="button"
                            data-dialog-open="cambiar-contrasena"
                            class="mt-7 inline-flex min-h-11 w-full items-center rounded-[10px] bg-blue-50 px-4 text-left text-[13px] font-semibold text-slate-900 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 sm:w-[210px]"
                        >
                            Cambiar contraseña
                        </button>
                    </section>
                </div>
            </div>
        </div>

        @include('auth.partials.cambiar_contrasena')
@endsection
