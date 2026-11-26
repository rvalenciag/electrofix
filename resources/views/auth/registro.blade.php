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
        <title>Crear una cuenta · ElectroFix</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900">
        <div class="flex min-h-screen flex-col">
            <header class="h-20 border-b border-slate-700 bg-slate-900 text-white">
                <div class="mx-auto flex h-full max-w-7xl items-center px-6">
                    <a
                        href="/"
                        class="
                            flex items-center gap-3 rounded-md
                            focus:outline-2 focus:outline-offset-4 focus:outline-blue-400
                        "
                        aria-label="ElectroFix, inicio"
                    >
                        <span class="flex size-10 items-center justify-center rounded-xl bg-blue-600 text-xl font-bold">
                            E
                        </span>
                        <span class="text-[22px] font-bold tracking-tight">
                            Electro <span class="text-blue-400">Fix</span>
                        </span>
                    </a>
                </div>
            </header>

            <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
                <section
                    class="
                        w-full max-w-[764px] rounded-[18px] border border-slate-300
                        bg-white px-6 py-8 shadow-[0_5px_15px_rgba(15,23,42,0.1)]
                        sm:px-12 sm:py-9
                    "
                    aria-labelledby="registro-titulo"
                >
                    <h1
                        id="registro-titulo"
                        class="text-[26px] font-bold leading-tight sm:text-[29px]"
                    >
                        Crear una cuenta
                    </h1>
                    <p class="mt-2 text-sm text-slate-500">
                        Regístrate para comprar, reservar y consultar tus pedidos.
                    </p>

                    @if ($errors->any())
                        <div
                            class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
                            role="alert"
                            aria-labelledby="errores-titulo"
                        >
                            <p
                                id="errores-titulo"
                                class="font-semibold"
                            >
                                Revisa la información ingresada.
                            </p>
                            <ul class="mt-2 list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('registro.store') }}"
                        class="mt-7 space-y-5"
                    >
                        @csrf

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label
                                    for="nombres"
                                    class="mb-2 block text-xs font-semibold text-slate-900"
                                >
                                    Nombres
                                </label>
                                <input
                                    id="nombres"
                                    name="nombres"
                                    type="text"
                                    value="{{ old('nombres') }}"
                                    autocomplete="given-name"
                                    maxlength="100"
                                    required
                                    aria-invalid="{{ $errors->has('nombres') ? 'true' : 'false' }}"
                                    aria-describedby="{{ $errors->has('nombres') ? 'nombres-error' : '' }}"
                                    class="
                                        h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                        text-[13px] text-slate-900 placeholder:text-slate-500
                                        focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                    "
                                    placeholder="Nombres"
                                >
                                @error('nombres')
                                    <p
                                        id="nombres-error"
                                        class="mt-1.5 text-xs text-red-700"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                            <div>
                                <label
                                    for="apellidos"
                                    class="mb-2 block text-xs font-semibold text-slate-900"
                                >
                                    Apellidos
                                </label>
                                <input
                                    id="apellidos"
                                    name="apellidos"
                                    type="text"
                                    value="{{ old('apellidos') }}"
                                    autocomplete="family-name"
                                    maxlength="100"
                                    required
                                    aria-invalid="{{ $errors->has('apellidos') ? 'true' : 'false' }}"
                                    aria-describedby="{{ $errors->has('apellidos') ? 'apellidos-error' : '' }}"
                                    class="
                                        h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                        text-[13px] text-slate-900 placeholder:text-slate-500
                                        focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                    "
                                    placeholder="Apellidos"
                                >
                                @error('apellidos')
                                    <p
                                        id="apellidos-error"
                                        class="mt-1.5 text-xs text-red-700"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label
                                for="correo"
                                class="mb-2 block text-xs font-semibold text-slate-900"
                            >
                                Correo electrónico
                            </label>
                            <input
                                id="correo"
                                name="correo"
                                type="email"
                                value="{{ old('correo') }}"
                                autocomplete="email"
                                maxlength="254"
                                required
                                aria-invalid="{{ $errors->has('correo') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('correo') ? 'correo-error' : '' }}"
                                class="
                                    h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                    text-[13px] text-slate-900 placeholder:text-slate-500
                                    focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                "
                                placeholder="correo@ejemplo.com"
                            >
                            @error('correo')
                                <p
                                    id="correo-error"
                                    class="mt-1.5 text-xs text-red-700"
                                >
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label
                                    for="telefono"
                                    class="mb-2 block text-xs font-semibold text-slate-900"
                                >
                                    Teléfono
                                </label>
                                <input
                                    id="telefono"
                                    name="telefono"
                                    type="tel"
                                    value="{{ old('telefono') }}"
                                    autocomplete="tel"
                                    maxlength="25"
                                    required
                                    aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}"
                                    aria-describedby="{{ $errors->has('telefono') ? 'telefono-error' : '' }}"
                                    class="
                                        h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                        text-[13px] text-slate-900 placeholder:text-slate-500
                                        focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                    "
                                    placeholder="Teléfono"
                                >
                                @error('telefono')
                                    <p
                                        id="telefono-error"
                                        class="mt-1.5 text-xs text-red-700"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                            <div>
                                <label
                                    for="contrasena"
                                    class="mb-2 block text-xs font-semibold text-slate-900"
                                >
                                    Contraseña
                                </label>
                                <input
                                    id="contrasena"
                                    name="contrasena"
                                    type="password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    required
                                    aria-invalid="{{ $errors->has('contrasena') ? 'true' : 'false' }}"
                                    aria-describedby="{{ $errors->has('contrasena') ? 'contrasena-error' : '' }}"
                                    class="
                                        h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                        text-[13px] text-slate-900 placeholder:text-slate-500
                                        focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                    "
                                    placeholder="••••••••"
                                >
                                @error('contrasena')
                                    <p
                                        id="contrasena-error"
                                        class="mt-1.5 text-xs text-red-700"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label
                                for="contrasena_confirmation"
                                class="mb-2 block text-xs font-semibold text-slate-900"
                            >
                                Confirmar contraseña
                            </label>
                            <input
                                id="contrasena_confirmation"
                                name="contrasena_confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                                aria-invalid="{{ $errors->has('contrasena') ? 'true' : 'false' }}"
                                class="
                                    h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                    text-[13px] text-slate-900 placeholder:text-slate-500
                                    focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                "
                                placeholder="••••••••"
                            >
                        </div>

                        <div class="space-y-3 pt-1">
                            <button
                                type="submit"
                                class="
                                    h-[46px] w-full rounded-[11px] bg-blue-600 px-4
                                    text-center text-[13px] font-semibold text-white transition
                                    hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700
                                    disabled:cursor-not-allowed disabled:bg-slate-400
                                "
                            >
                                Crear cuenta
                            </button>
                            <a
                                href="/"
                                class="
                                    block text-center text-sm font-medium text-slate-600 underline underline-offset-4
                                    hover:text-slate-900 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600
                                "
                            >
                                Cancelar y volver al inicio
                            </a>
                        </div>
                    </form>
                </section>
            </main>

            <footer class="border-t border-slate-200 px-6 py-4 text-xs text-slate-500">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p>© ElectroFix Santa Cruz · Repuestos, herramientas e insumos</p>
                    <p>Crear una cuenta de cliente</p>
                </div>
            </footer>
        </div>
    </body>
</html>
