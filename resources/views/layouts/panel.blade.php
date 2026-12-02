<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>@yield('title', 'Panel interno') · ElectroFix</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900">
        <div class="min-h-screen lg:flex">
            <aside class="bg-slate-900 text-white lg:sticky lg:top-0 lg:h-screen lg:w-[258px] lg:shrink-0">
                <div class="flex items-center gap-3 px-5 py-5">
                    <span class="flex size-10 items-center justify-center rounded-[11px] bg-blue-600 text-[23px] font-bold">E</span>
                    <span class="text-xl font-bold">Electro <span class="text-blue-400">Fix</span></span>
                </div>

                <nav aria-label="Navegación del panel" class="px-3 pb-4 lg:pt-3">
                    <p class="px-3 text-[11px] font-bold text-slate-400">GESTIÓN COMERCIAL</p>
                    <a
                        href="{{ route('vendedor.catalogo.index') }}"
                        @class([
                            'mt-3 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
                            'bg-blue-700 text-white' => request()->routeIs('vendedor.catalogo.*', 'vendedor.variantes.*'),
                            'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('vendedor.catalogo.*', 'vendedor.variantes.*'),
                        ])
                        @if (request()->routeIs('vendedor.catalogo.*', 'vendedor.variantes.*')) aria-current="page" @endif
                    >
                        Catálogo
                    </a>
                    <a
                        href="{{ route('vendedor.inventario.index') }}"
                        @class([
                            'mt-2 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
                            'bg-blue-700 text-white' => request()->routeIs('vendedor.inventario.*'),
                            'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('vendedor.inventario.*'),
                        ])
                        @if (request()->routeIs('vendedor.inventario.*')) aria-current="page" @endif
                    >
                        Inventario
                    </a>
                </nav>

                @if (auth()->user()->rol === 'ADMINISTRADOR')
                    <nav aria-label="Navegación de administración" class="px-3 pb-4 lg:pt-3">
                        <p class="px-3 text-[11px] font-bold text-slate-400">ADMINISTRACIÓN</p>
                        <a
                            href="{{ route('admin.categorias.index') }}"
                            @class([
                                'mt-3 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
                                'bg-blue-700 text-white' => request()->routeIs('admin.categorias.*'),
                                'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('admin.categorias.*'),
                            ])
                            @if (request()->routeIs('admin.categorias.*')) aria-current="page" @endif
                        >
                            Categorías y campos
                        </a>
                        <a
                            href="{{ route('admin.equipos-marcas.index') }}"
                            @class([
                                'mt-2 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
                                'bg-blue-700 text-white' => request()->routeIs('admin.equipos-marcas.*'),
                                'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('admin.equipos-marcas.*'),
                            ])
                            @if (request()->routeIs('admin.equipos-marcas.*')) aria-current="page" @endif
                        >
                            Equipos y marcas
                        </a>
                        <a
                            href="{{ route('admin.personal.index') }}"
                            @class([
                                'mt-2 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
                                'bg-blue-700 text-white' => request()->routeIs('admin.personal.*'),
                                'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('admin.personal.*'),
                            ])
                            @if (request()->routeIs('admin.personal.*')) aria-current="page" @endif
                        >
                            Personal
                        </a>
                        <a
                            href="{{ route('admin.configuracion.index') }}"
                            @class([
                                'mt-2 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
                                'bg-blue-700 text-white' => request()->routeIs('admin.configuracion.*'),
                                'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('admin.configuracion.*'),
                            ])
                            @if (request()->routeIs('admin.configuracion.*')) aria-current="page" @endif
                        >
                            Configuración
                        </a>
                    </nav>
                @endif

                <div class="border-t border-slate-700 px-4 py-4 lg:absolute lg:inset-x-0 lg:bottom-0 lg:mx-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-[42px] shrink-0 items-center justify-center rounded-full bg-blue-800 text-xs font-bold text-white">
                            {{ auth()->user()->rol === 'ADMINISTRADOR' ? 'AD' : 'VD' }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <a
                                href="{{ route('perfil.show') }}"
                                class="block truncate rounded-sm text-[13px] font-semibold text-white hover:text-blue-300 focus:outline-2 focus:outline-offset-2 focus:outline-blue-400"
                                @if (request()->routeIs('perfil.show')) aria-current="page" @endif
                            >
                                Mi perfil
                            </a>
                            <form method="POST" action="{{ route('sesion.destroy') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="mt-0.5 rounded-sm text-[11px] text-slate-400 hover:text-white focus:outline-2 focus:outline-offset-2 focus:outline-blue-400"
                                >
                                    Cerrar sesión
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="sticky top-0 z-30 flex min-h-[77px] items-center justify-between border-b border-slate-200 bg-white px-5 sm:px-8">
                    @hasSection('panel_heading')
                        <h1 class="text-sm font-medium text-slate-500">
                            Panel interno / @yield('panel_heading')
                        </h1>
                    @else
                        <p class="text-sm font-medium text-slate-500">Panel interno / ElectroFix</p>
                    @endif
                    <div class="hidden items-center gap-3 sm:flex">
                        <span class="flex size-9 items-center justify-center rounded-full bg-blue-50 font-bold text-blue-600">
                            {{ mb_strtoupper(mb_substr(auth()->user()->nombres, 0, 1)) }}
                        </span>
                        <span class="text-[13px] font-semibold text-slate-900">
                            {{ ucfirst(mb_strtolower(auth()->user()->rol)) }}
                        </span>
                    </div>
                </header>

                <main class="px-4 py-7 sm:px-7 xl:px-9">
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
