<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>@yield('title', 'Panel interno') · ElectroFix</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900">
        <div
            @class([
                'min-h-screen lg:flex',
                'resumen-diario-layout' => request()->routeIs('vendedor.resumen-diario.*'),
            ])
        >
            <aside
                @class([
                    'bg-slate-900 text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[258px] lg:shrink-0 lg:flex-col lg:overflow-y-auto',
                    'pos-sidebar' => request()->routeIs('vendedor.pos.*', 'vendedor.resumen-diario.*'),
                ])
            >
                <div
                    @class([
                        'flex items-center gap-3 px-5 py-5',
                        'pos-logo-row' => request()->routeIs('vendedor.pos.*', 'vendedor.resumen-diario.*'),
                    ])
                >
                    <span class="flex size-10 items-center justify-center rounded-[11px] bg-blue-600 text-[23px] font-bold">E</span>
                    <span class="text-xl font-bold">Electro <span class="text-blue-400">Fix</span></span>
                </div>

                <nav
                    aria-label="Navegación del panel"
                    @class([
                        'px-3 pb-4 lg:pt-3',
                        'pos-navigation' => request()->routeIs('vendedor.pos.*', 'vendedor.resumen-diario.*'),
                    ])
                >
                    <p class="px-3 text-[11px] font-bold text-slate-400">GESTIÓN COMERCIAL</p>
                    <x-layout.panel-link
                        :href="route('vendedor.pos.index')"
                        :active="request()->routeIs('vendedor.pos.*')"
                        :first="true"
                    >
                        Punto de venta
                    </x-layout.panel-link>
                    <x-layout.panel-link
                        :href="route('vendedor.pedidos.index')"
                        :active="request()->routeIs('vendedor.pedidos.*')"
                    >
                        Pedidos web
                    </x-layout.panel-link>
                    <x-layout.panel-link
                        :href="route('vendedor.catalogo.index')"
                        :active="request()->routeIs('vendedor.catalogo.*', 'vendedor.variantes.*')"
                    >
                        Catálogo
                    </x-layout.panel-link>
                    @if (auth()->user()->rol === 'ADMINISTRADOR')
                        <x-layout.panel-link
                            :href="route('admin.categorias.index')"
                            :active="request()->routeIs('admin.categorias.*')"
                        >
                            Categorías y campos
                        </x-layout.panel-link>
                    @endif
                    <x-layout.panel-link
                        :href="route('vendedor.inventario.index')"
                        :active="request()->routeIs('vendedor.inventario.*')"
                    >
                        Inventario
                    </x-layout.panel-link>
                    <x-layout.panel-link
                        :href="route('vendedor.cambios.index')"
                        :active="request()->routeIs('vendedor.cambios.*')"
                    >
                        Cambios
                    </x-layout.panel-link>
                    <x-layout.panel-link
                        :href="route('vendedor.resumen-diario.index')"
                        :active="request()->routeIs('vendedor.resumen-diario.*')"
                    >
                        Resumen diario
                    </x-layout.panel-link>
                </nav>

                @if (auth()->user()->rol === 'ADMINISTRADOR')
                    <nav aria-label="Navegación de administración" class="px-3 pb-4 lg:pt-3">
                        <p class="px-3 text-[11px] font-bold text-slate-400">ADMINISTRACIÓN</p>
                        <x-layout.panel-link
                            :href="route('admin.equipos-marcas.index')"
                            :active="request()->routeIs('admin.equipos-marcas.*')"
                            :first="true"
                        >
                            Equipos y marcas
                        </x-layout.panel-link>
                        <x-layout.panel-link
                            :href="route('admin.personal.index')"
                            :active="request()->routeIs('admin.personal.*')"
                        >
                            Personal
                        </x-layout.panel-link>
                        <x-layout.panel-link
                            :href="route('admin.configuracion.index')"
                            :active="request()->routeIs('admin.configuracion.*')"
                        >
                            Configuración
                        </x-layout.panel-link>
                        <span
                            class="mt-2 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold text-slate-400"
                            aria-disabled="true"
                            title="No disponible"
                        >
                            Reportes <span class="sr-only">— No disponible</span>
                        </span>
                        <span
                            class="mt-2 flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold text-slate-400"
                            aria-disabled="true"
                            title="No disponible"
                        >
                            Bitácora <span class="sr-only">— No disponible</span>
                        </span>
                    </nav>
                @endif

                <div class="border-t border-slate-700 px-4 py-4 lg:mx-4 lg:mt-auto">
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
                <x-layout.panel-header />

                <main @class([
                    'px-4 sm:px-7 xl:px-9',
                    'py-7' => ! request()->routeIs('vendedor.pedidos.show'),
                    'py-2' => request()->routeIs('vendedor.pedidos.show'),
                    'pos-main' => request()->routeIs('vendedor.pos.*'),
                    'resumen-diario-main' => request()->routeIs('vendedor.resumen-diario.*'),
                ])>
                    @yield('content')
                </main>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
