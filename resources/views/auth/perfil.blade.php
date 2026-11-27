<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta
            name="viewport"
            content="width=device-width, initial-scale=1"
        >
        <meta
            name="color-scheme"
            content="light"
        >
        <title>Mi perfil · ElectroFix</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900">
        <header class="h-20 border-b border-slate-700 bg-slate-900 text-white">
            <div class="mx-auto flex h-full max-w-[1440px] items-center gap-6 px-6">
                <a
                    href="/"
                    class="flex shrink-0 items-center gap-3 rounded-md focus:outline-2 focus:outline-offset-4 focus:outline-blue-400"
                    aria-label="ElectroFix, inicio"
                >
                    <span class="flex size-10 items-center justify-center rounded-xl bg-blue-600 text-xl font-bold">E</span>
                    <span class="text-[22px] font-bold tracking-tight">
                        Electro <span class="text-blue-400">Fix</span>
                    </span>
                </a>
                <div class="hidden h-12 flex-1 items-center rounded-[10px] border border-slate-300 bg-white px-3.5 text-[13px] text-slate-500 lg:flex">
                    Buscar repuestos, herramientas o modelos de equipo...
                </div>
                <div class="ml-auto flex items-center gap-8">
                    <a
                        href="{{ route('perfil.show') }}"
                        class="flex items-center gap-2 rounded-sm text-sm font-semibold focus:outline-2 focus:outline-offset-4 focus:outline-blue-400"
                    >
                        <img src="{{ asset('images/figma-usuario.svg') }}" alt="" width="24" height="24">
                        Mi cuenta
                        <img src="{{ asset('images/figma-desplegar.svg') }}" alt="" width="16" height="16">
                    </a>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-[1440px] px-6 pb-16 pt-12">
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
                            href="#seguridad"
                            class="mt-2 block rounded-[10px] px-3 py-3 text-sm text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-blue-600"
                        >
                            ◈ &nbsp; Seguridad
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
                        <details class="mt-7">
                            <summary class="inline-flex min-h-11 cursor-pointer items-center rounded-[10px] bg-blue-50 px-4 text-[13px] font-semibold text-slate-900 hover:bg-blue-100 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600">
                                Cambiar contraseña
                            </summary>
                            <form
                                method="POST"
                                action="{{ route('perfil.contrasena.update') }}"
                                class="mt-6 grid gap-4 sm:grid-cols-2"
                            >
                                @csrf
                                @method('PUT')
                                <div class="sm:col-span-2">
                                    <label for="contrasena_actual" class="mb-2 block text-xs font-semibold">Contraseña actual</label>
                                    <input
                                        id="contrasena_actual"
                                        name="contrasena_actual"
                                        type="password"
                                        autocomplete="current-password"
                                        required
                                        class="h-11 w-full rounded-[9px] border border-slate-300 px-3 text-[13px] focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                    @error('contrasena_actual')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="contrasena" class="mb-2 block text-xs font-semibold">Contraseña nueva</label>
                                    <input
                                        id="contrasena"
                                        name="contrasena"
                                        type="password"
                                        autocomplete="new-password"
                                        minlength="8"
                                        required
                                        class="h-11 w-full rounded-[9px] border border-slate-300 px-3 text-[13px] focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                    @error('contrasena')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="contrasena_confirmation" class="mb-2 block text-xs font-semibold">Confirmar contraseña nueva</label>
                                    <input
                                        id="contrasena_confirmation"
                                        name="contrasena_confirmation"
                                        type="password"
                                        autocomplete="new-password"
                                        minlength="8"
                                        required
                                        class="h-11 w-full rounded-[9px] border border-slate-300 px-3 text-[13px] focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                </div>
                                <div class="sm:col-span-2">
                                    <button
                                        type="submit"
                                        class="min-h-11 rounded-[10px] bg-blue-600 px-5 text-[13px] font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                                    >
                                        Actualizar contraseña
                                    </button>
                                </div>
                            </form>
                        </details>
                    </section>
                </div>
            </div>
        </main>
    </body>
</html>
