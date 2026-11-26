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
        <title>Iniciar sesión · ElectroFix</title>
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
                        w-full max-w-[657px] rounded-[18px] border border-slate-300
                        bg-white px-6 py-8 shadow-[0_5px_15px_rgba(15,23,42,0.1)]
                        sm:px-[59px] sm:py-[38px]
                    "
                    aria-labelledby="sesion-titulo"
                >
                    <div class="mx-auto flex size-[79px] items-center justify-center rounded-[17px] bg-blue-600">
                        <span class="text-4xl font-bold text-white" aria-hidden="true">E</span>
                    </div>
                    <h1
                        id="sesion-titulo"
                        class="mt-5 text-center text-[26px] font-bold leading-tight sm:text-[29px]"
                    >
                        Inicia sesión
                    </h1>
                    <p class="mt-2 text-center text-sm text-slate-500">
                        Accede a tus compras y pedidos de ElectroFix.
                    </p>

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
                            <p
                                id="errores-titulo"
                                class="font-semibold"
                            >
                                Revisa tus datos para continuar.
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
                        action="{{ route('sesion.store') }}"
                        class="mt-12 space-y-5"
                    >
                        @csrf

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
                                autocomplete="username"
                                maxlength="254"
                                required
                                autofocus
                                aria-invalid="{{ $errors->has('correo') || $errors->has('credenciales') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('correo') || $errors->has('credenciales') ? 'correo-error' : '' }}"
                                class="
                                    h-[47px] w-full rounded-[10px] border border-slate-200 px-3.5
                                    text-[13px] text-slate-900 placeholder:text-slate-500
                                    focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                                "
                                placeholder="Ingresa tus credenciales"
                            >
                            @if ($errors->has('correo') || $errors->has('credenciales'))
                                <p
                                    id="correo-error"
                                    class="mt-1.5 text-xs text-red-700"
                                >
                                    {{ $errors->first('correo') ?? $errors->first('credenciales') }}
                                </p>
                            @endif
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
                                autocomplete="current-password"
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

                        <button
                            type="submit"
                            class="
                                h-[46px] w-full rounded-[11px] bg-blue-600 px-4
                                text-left text-[13px] font-semibold text-white transition
                                hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700
                                disabled:cursor-not-allowed disabled:bg-slate-400
                            "
                        >
                            Ingresar
                        </button>
                    </form>

                    <p class="mt-7 text-center text-sm font-semibold text-blue-600">
                        ¿No tienes cuenta?
                        <a
                            href="{{ route('registro.create') }}"
                            class="
                                rounded-sm underline underline-offset-4
                                hover:text-blue-800 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600
                            "
                        >
                            Regístrate
                        </a>
                    </p>

                    @auth
                        <form
                            method="POST"
                            action="{{ route('sesion.destroy') }}"
                            class="mt-5 text-center"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="
                                    rounded-sm text-sm font-semibold text-slate-600 underline
                                    underline-offset-4 hover:text-slate-900
                                    focus:outline-2 focus:outline-offset-2 focus:outline-blue-600
                                "
                            >
                                Cerrar sesión
                            </button>
                        </form>
                    @endauth
                </section>
            </main>

            <footer class="border-t border-slate-200 px-6 py-4 text-xs text-slate-500">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p>© ElectroFix Santa Cruz · Repuestos, herramientas e insumos</p>
                    <p>Acceso a tu cuenta</p>
                </div>
            </footer>
        </div>
    </body>
</html>
