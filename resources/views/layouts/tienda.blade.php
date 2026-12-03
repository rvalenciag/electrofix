<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>@yield('title', 'Catálogo') · ElectroFix</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-slate-100 font-sans text-slate-900">
        <header class="sticky top-0 z-40 bg-slate-900 text-white shadow-sm">
            <div
                class="
                    flex min-h-[79px] w-full flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3
                    sm:flex-nowrap sm:px-5 sm:py-0 lg:px-8
                    xl:grid xl:grid-cols-[minmax(max-content,1fr)_minmax(0,748px)_minmax(max-content,1fr)]
                "
            >
                <a
                    href="{{ route('tienda.catalogo.index') }}"
                    class="flex shrink-0 items-center gap-3 text-[22px] font-bold"
                    aria-label="ElectroFix, catálogo"
                >
                    <span class="flex size-10 items-center justify-center rounded-[11px] bg-blue-600 text-[23px]">E</span>
                    <span>Electro <span class="text-blue-400">Fix</span></span>
                </a>
                <div class="order-3 flex w-full min-w-0 items-center gap-2 sm:order-none sm:flex-1">
                    @if (request()->routeIs('tienda.catalogo.index'))
                        <label for="busqueda-cabecera" class="sr-only">
                            Buscar repuestos, herramientas o modelos de equipo
                        </label>
                        <input
                            id="busqueda-cabecera"
                            form="catalogo-filtros-form"
                            name="buscar"
                            type="search"
                            value="{{ request('buscar', '') }}"
                            placeholder="Buscar repuestos, herramientas o modelos de equipo..."
                            data-catalogo-buscar
                            class="h-[47px] min-w-0 flex-1 rounded-[10px] border border-slate-300 bg-white px-[14px] text-[13px] text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                        >
                        <button
                            type="submit"
                            form="catalogo-filtros-form"
                            class="min-h-[47px] shrink-0 rounded-[10px] bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"
                            data-catalogo-submit
                        >
                            Buscar
                        </button>
                    @else
                        <form
                            method="GET"
                            action="{{ route('tienda.catalogo.index') }}"
                            class="flex min-w-0 flex-1"
                        >
                            <label for="busqueda-cabecera" class="sr-only">
                                Buscar repuestos, herramientas o modelos de equipo
                            </label>
                            <input
                                id="busqueda-cabecera"
                                name="buscar"
                                type="search"
                                placeholder="Buscar repuestos, herramientas o modelos de equipo..."
                                class="h-[47px] min-w-0 flex-1 rounded-[10px] border border-slate-300 bg-white px-[14px] text-[13px] text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                        </form>
                    @endif
                </div>
                <div class="ml-auto flex shrink-0 items-center gap-3 sm:ml-0 sm:gap-4 xl:justify-self-end">
                    @if (auth()->user()?->rol === 'CLIENTE' && (int) auth()->user()->estado === 1)
                        @php
                            $carritoSesion = session('tienda.carrito', []);
                            $contadorCarrito = ($carritoSesion['cliente_id'] ?? null) === auth()->id()
                                ? collect($carritoSesion['lineas'] ?? [])->sum()
                                : 0;
                        @endphp
                    <a
                            href="{{ route('tienda.carrito.index') }}"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-100 hover:text-blue-300"
                            data-carrito-enlace
                        >
                            <span class="relative inline-flex size-6 items-center justify-center">
                                <img
                                    src="{{ asset('images/iconos/carrito.svg') }}"
                                    alt=""
                                    width="24"
                                    height="24"
                                >
                                <span
                                    class="absolute -right-[5px] -top-[7px] flex size-[17px] items-center justify-center"
                                    data-carrito-contador
                                >
                                    <img
                                        src="{{ asset('images/iconos/contador-carrito.svg') }}"
                                        alt=""
                                        width="17"
                                        height="17"
                                    >
                                    <span class="absolute text-[10px] font-semibold leading-none text-white">
                                        {{ $contadorCarrito }}
                                    </span>
                                </span>
                            </span>
                            Carrito
                        </a>
                    @else
                        <a
                            href="{{ route('sesion.create') }}"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-100 hover:text-blue-300"
                        >
                            <img
                                src="{{ asset('images/iconos/carrito.svg') }}"
                                alt=""
                                width="24"
                                height="24"
                            >
                            Carrito
                        </a>
                    @endif
                    @guest
                        <a
                            href="{{ route('sesion.create') }}"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-100 hover:text-blue-300"
                        >
                            <img
                                src="{{ asset('images/iconos/usuario.svg') }}"
                                alt=""
                                width="24"
                                height="24"
                            >
                            Iniciar sesión
                        </a>
                    @else
                        <div class="relative" data-mi-cuenta>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-100 hover:text-blue-300 focus:outline-2 focus:outline-offset-4 focus:outline-blue-300"
                                aria-expanded="false"
                                aria-controls="menu-mi-cuenta"
                                data-mi-cuenta-toggle
                            >
                                <img
                                    src="{{ asset('images/iconos/usuario.svg') }}"
                                    alt=""
                                    width="24"
                                    height="24"
                                >
                                Mi cuenta
                                <img
                                    src="{{ asset('images/iconos/desplegar-cuenta.svg') }}"
                                    alt=""
                                    width="16"
                                    height="16"
                                >
                            </button>
                            <nav
                                id="menu-mi-cuenta"
                                aria-label="Menú de Mi cuenta"
                                class="absolute right-0 top-full z-50 mt-2 w-[252px] rounded-[12px] border border-slate-200 bg-white p-2 text-slate-900 shadow-[0_10px_22px_rgba(15,23,42,0.17)]"
                                data-mi-cuenta-menu
                                hidden
                            >
                                <p class="px-[9px] py-1 text-xs font-semibold text-slate-500">
                                    Mi cuenta
                                </p>
                                <div class="my-1 border-t border-slate-300"></div>
                                <a
                                    href="{{ route('perfil.show') }}"
                                    @if (request()->routeIs('perfil.show')) aria-current="page" @endif
                                    class="block rounded-lg px-[11px] py-2 text-[13px] font-semibold hover:bg-blue-50 focus:bg-blue-50 focus:outline-none {{ request()->routeIs('perfil.show') ? 'bg-blue-50 text-blue-600' : 'text-slate-900' }}"
                                >
                                    Mi perfil
                                </a>
                                @if (auth()->user()?->rol === 'CLIENTE' && (int) auth()->user()->estado === 1)
                                    <a
                                        href="{{ route('tienda.pedidos.index') }}"
                                        @if (request()->routeIs('tienda.pedidos.*')) aria-current="page" @endif
                                        class="block rounded-lg px-[11px] py-2 text-[13px] font-medium text-slate-900 hover:bg-blue-50 focus:bg-blue-50 focus:outline-none"
                                    >
                                        Mis pedidos
                                    </a>
                                @endif
                                <div class="my-1 border-t border-slate-300"></div>
                                <form method="POST" action="{{ route('sesion.destroy') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full rounded-lg px-[11px] py-2 text-left text-[13px] font-medium text-red-600 hover:bg-red-50 focus:bg-red-50 focus:outline-none"
                                    >
                                        Cerrar sesión
                                    </button>
                                </form>
                            </nav>
                        </div>
                    @endguest
                </div>
            </div>
        </header>
        <main class="flex-1">
            @yield('content')
        </main>
        <dialog
            class="fixed left-1/2 top-1/2 m-0 w-[min(440px,calc(100%-2rem))] -translate-x-1/2 -translate-y-1/2 rounded-[14px] border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl backdrop:bg-slate-900/35"
            aria-labelledby="carrito-error-titulo"
            aria-describedby="carrito-error-descripcion"
            data-carrito-error-dialog
        >
            <h2 class="text-lg font-bold" id="carrito-error-titulo">
                Disponibilidad insuficiente
            </h2>
            <p class="mt-3 text-xs text-slate-500" id="carrito-error-descripcion">
                No hay suficientes unidades disponibles de este producto.
            </p>
            <div class="mt-4 rounded-[10px] bg-blue-50 p-3">
                <p class="text-[9px] font-medium uppercase text-slate-500">Producto afectado</p>
                <p class="mt-2 text-xs font-semibold" data-carrito-error-producto></p>
                <p class="mt-2 text-[11px] text-slate-700">
                    Solicitadas: <span data-carrito-error-solicitadas></span>
                    &nbsp;·&nbsp;
                    Disponibles ahora: <span data-carrito-error-disponibles></span>
                </p>
                <p class="mt-2 border-t border-blue-100 pt-2 text-[10px] text-slate-500">
                    La disponibilidad puede cambiar.
                </p>
            </div>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <a
                    href="{{ route('tienda.carrito.index') }}"
                    class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 px-3 text-[11px] font-semibold hover:bg-slate-50"
                >
                    Volver al carrito
                </a>
                <a
                    href="{{ route('tienda.catalogo.index') }}"
                    class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-3 text-[11px] font-semibold text-white hover:bg-blue-700"
                    data-carrito-error-revisar
                >
                    Revisar disponibilidad
                </a>
            </div>
        </dialog>
        <footer class="mt-10 border-t border-slate-200 bg-slate-100">
            <div class="mx-auto flex max-w-[1440px] flex-wrap justify-between gap-2 px-5 py-2.5 text-xs text-slate-500 lg:px-[4.7rem]">
                <span>© ElectroFix Santa Cruz · Repuestos, herramientas e insumos</span>
                <span>Ayuda · Información de compra</span>
            </div>
        </footer>
    </body>
</html>
