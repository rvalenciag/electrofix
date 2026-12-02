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
                        <a
                            href="{{ route('tienda.pedidos.index') }}"
                            class="hidden text-sm font-semibold text-slate-100 hover:text-blue-300 sm:inline"
                        >
                            Mis pedidos
                        </a>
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
                            Iniciar sesión para usar el carrito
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
                        <a
                            href="{{ route('perfil.show') }}"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-100 hover:text-blue-300"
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
                        </a>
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
