@extends('layouts.tienda')

@section('title', 'Carrito')

@section('content')
    <div
        class="mx-auto max-w-[1440px] px-5 pb-10 pt-5 lg:px-[4.7rem]"
        data-carrito
        data-busy="false"
    >
        <nav aria-label="Ruta de navegación" class="text-xs text-slate-500">
            <a href="{{ route('tienda.catalogo.index') }}" class="hover:text-blue-700">Inicio</a>
            <span aria-hidden="true"> / </span>
            <span>Carrito de compras</span>
        </nav>

        <div class="mt-7 flex items-center gap-3">
            <img
                src="{{ asset('images/iconos/carrito-titulo.svg') }}"
                alt=""
                width="33"
                height="33"
                class="size-[33px]"
            >
            <h1 class="text-[29px] font-bold leading-tight text-slate-900">Tu carrito</h1>
        </div>

        <p class="sr-only" role="status" aria-live="polite" data-carrito-estado></p>
        @if ($pedidoPendiente)
            <div class="mt-5 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                Tienes un pedido pendiente de pago simulado.
                <a
                    href="{{ route('tienda.carrito.pagos.show', $pedidoPendiente) }}"
                    class="font-semibold underline"
                >
                    Consultar pedido #{{ $pedidoPendiente }}
                </a>
                antes de crear otro si no recibiste la respuesta anterior.
            </div>
        @endif
        @if ($errors->any())
            <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">
                <p>No se pudo actualizar el carrito:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($carrito['items'] === [])
            <section
                class="mx-auto mt-[64px] flex min-h-[482px] max-w-[901px] flex-col items-center rounded-[17px] border border-slate-300 bg-white px-6 pb-10 pt-[52px] text-center"
                data-carrito-vacio
            >
                <img
                    src="{{ asset('images/iconos/carrito-vacio.svg') }}"
                    alt=""
                    width="65"
                    height="65"
                >
                <h2 class="mt-[45px] text-[25px] font-bold text-slate-900">
                    Tu carrito está vacío
                </h2>
                <p class="mt-5 text-sm text-slate-500">
                    Todavía no agregaste productos. Explora nuestro catálogo y encuentra lo que necesitas.
                </p>
                <a
                    href="{{ route('tienda.catalogo.index') }}"
                    class="mt-11 inline-flex min-h-[49px] w-[285px] max-w-full items-center justify-center rounded-[10px] bg-blue-600 px-5 text-[15px] font-semibold text-white hover:bg-blue-700"
                >
                    Ver catálogo
                </a>
            </section>
        @else
            <div
                class="mt-[47px] grid items-start gap-5 xl:grid-cols-[minmax(0,861px)_minmax(340px,408px)]"
                data-carrito-layout
            >
                <section
                    class="rounded-[14px] border border-slate-300 bg-white p-4"
                    aria-label="Productos seleccionados"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-300 px-1 pb-4">
                        <h2 class="text-xl font-bold text-slate-900" data-carrito-productos>
                            Productos ({{ count($carrito['items']) }})
                        </h2>
                        <a
                            href="{{ route('tienda.catalogo.index') }}"
                            class="text-xs font-semibold text-blue-600 hover:underline"
                        >
                            ←&nbsp; Seguir comprando
                        </a>
                    </div>

                    <div class="mt-3 space-y-[10px]" data-carrito-items>
                        @foreach ($carrito['items'] as $item)
                            @php
                                $estadoDisponible = $item['estado'] === 'disponible';
                                $estadoRevision = $item['estado'] === 'revision';
                            @endphp
                            <article
                                class="grid min-h-[124px] grid-cols-[88px_minmax(0,1fr)] gap-x-3 rounded-[10px] border border-slate-300 p-2 sm:grid-cols-[125px_minmax(0,1fr)_139px_100px_34px] sm:gap-x-3"
                                data-carrito-item="{{ $item['id'] }}"
                                data-producto-id="{{ $item['producto_id'] }}"
                                data-disponibles="{{ $item['disponibles'] }}"
                                data-estado="{{ $item['estado'] }}"
                            >
                                @if ($item['imagen'])
                                    <img
                                        src="{{ asset($item['imagen']) }}"
                                        alt=""
                                        class="row-span-2 h-[104px] w-[88px] rounded-lg object-contain sm:w-[125px]"
                                        width="125"
                                        height="104"
                                    >
                                @else
                                    <div class="row-span-2 flex h-[104px] w-[88px] items-center justify-center rounded-lg bg-slate-100 text-[10px] text-slate-500 sm:w-[125px]">
                                        Sin imagen
                                    </div>
                                @endif

                                <div class="min-w-0 self-start pt-1 sm:row-span-2">
                                    <h3 class="truncate text-sm font-semibold text-slate-900" data-producto-nombre>
                                        {{ $item['producto'] }}
                                    </h3>
                                    <p class="mt-1 truncate text-[11px] text-slate-500">
                                        {{ $item['nombre'] }}
                                    </p>
                                    <span
                                        class="mt-3 inline-flex min-h-[27px] max-w-full items-center rounded-full px-3 text-[11px] font-medium
                                            {{ $estadoDisponible ? 'bg-emerald-100 text-emerald-800' : ($estadoRevision ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-800') }}"
                                        data-linea-mensaje
                                    >
                                        @if ($estadoDisponible)
                                            ●&nbsp; {{ $item['disponibles'] }} disponibles
                                        @elseif ($estadoRevision)
                                            Disponibilidad en revisión
                                        @else
                                            ●&nbsp; {{ $item['disponibles'] }} disponibles ahora
                                        @endif
                                    </span>
                                    @if ($item['mensaje'])
                                        <p class="mt-1 text-[11px] text-amber-900" data-linea-detalle>
                                            {{ $item['mensaje'] }}
                                        </p>
                                    @endif
                                </div>

                                <div class="col-start-2 row-start-2 mt-2 sm:col-start-3 sm:row-start-1 sm:mt-0">
                                    <p class="text-[11px] text-slate-500">Precio unitario</p>
                                    <p class="mt-1 text-base font-bold text-slate-900">
                                        Bs <span data-precio>{{ $item['precio_texto'] }}</span>
                                    </p>
                                    @if ($item['estado'] !== 'inactiva')
                                        <form
                                            method="POST"
                                            action="{{ route('tienda.carrito.update', $item['id']) }}"
                                            data-carrito-actualizar
                                            class="mt-3"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <label class="sr-only" for="cantidad-carrito-{{ $item['id'] }}">
                                                Cantidad de {{ $item['producto'] }}
                                            </label>
                                            <div class="flex h-[38px] w-[139px] max-w-full items-center justify-between rounded-lg border border-slate-300">
                                                <button
                                                    type="button"
                                                    class="h-full w-10 text-[22px] font-medium text-slate-700 hover:bg-slate-50"
                                                    aria-label="Reducir cantidad"
                                                    data-cantidad-restar
                                                >
                                                    −
                                                </button>
                                                <input
                                                    id="cantidad-carrito-{{ $item['id'] }}"
                                                    type="number"
                                                    name="cantidad"
                                                    min="1"
                                                    max="2147483647"
                                                    value="{{ $item['cantidad'] }}"
                                                    class="h-full min-w-0 w-12 appearance-none border-0 bg-transparent p-0 text-center text-sm font-semibold focus:outline-none focus:ring-0"
                                                    data-cantidad
                                                >
                                                <button
                                                    type="button"
                                                    class="h-full w-10 text-[22px] font-medium text-slate-700 hover:bg-slate-50"
                                                    aria-label="Aumentar cantidad"
                                                    data-cantidad-sumar
                                                >
                                                    +
                                                </button>
                                            </div>
                                            <button
                                                type="submit"
                                                class="mt-2 min-h-8 rounded-md border border-slate-300 px-2 text-xs font-semibold hover:bg-slate-50"
                                                data-carrito-submit
                                            >
                                                Actualizar
                                            </button>
                                        </form>
                                    @else
                                        <p class="mt-3 text-sm font-semibold">{{ $item['cantidad'] }} unidades</p>
                                    @endif
                                </div>

                                <div class="col-start-2 row-start-3 mt-2 sm:col-start-4 sm:row-start-1 sm:mt-0">
                                    <p class="text-[11px] text-slate-500">Subtotal</p>
                                    <p class="mt-1 text-[17px] font-bold text-slate-900">
                                        Bs <span data-subtotal>{{ $item['subtotal_texto'] }}</span>
                                    </p>
                                </div>

                                <form
                                    method="POST"
                                    action="{{ route('tienda.carrito.destroy', $item['id']) }}"
                                    data-carrito-eliminar
                                    class="col-start-2 row-start-4 justify-self-end sm:col-start-5 sm:row-start-1 sm:mt-[62px]"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="flex size-[34px] items-center justify-center rounded-lg bg-red-100 hover:bg-red-200"
                                        aria-label="Eliminar {{ $item['producto'] }} del carrito"
                                    >
                                        <img
                                            src="{{ asset('images/iconos/eliminar.svg') }}"
                                            alt=""
                                            width="20"
                                            height="20"
                                        >
                                    </button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                </section>

                <aside class="rounded-[14px] border border-slate-300 bg-white p-[22px]">
                    <h2 class="border-b border-slate-300 pb-4 text-xl font-bold text-slate-900">
                        Resumen de compra
                    </h2>
                    <dl class="space-y-4 py-6 text-[13px]">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Productos diferentes</dt>
                            <dd class="font-semibold text-slate-900" data-carrito-distintos>
                                {{ count($carrito['items']) }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Unidades</dt>
                            <dd class="font-semibold text-slate-900" data-carrito-unidades>
                                {{ $carrito['cantidad'] }}
                            </dd>
                        </div>
                    </dl>
                    <div class="space-y-4 border-t border-slate-300 py-5 text-[13px]">
                        <p class="flex justify-between gap-4">
                            <span class="text-slate-500">Subtotal de productos</span>
                            <span class="font-semibold text-slate-900">
                                Bs <span data-carrito-subtotal>{{ $carrito['total_texto'] }}</span>
                            </span>
                        </p>
                        <p class="flex justify-between gap-4">
                            <span class="text-slate-500">Entrega</span>
                            <span class="text-slate-500">Por definir</span>
                        </p>
                    </div>
                    <div class="mt-1 flex min-h-[73px] items-center justify-between gap-2 rounded-[10px] bg-blue-50 px-4">
                        <span class="text-sm font-semibold text-slate-900">Total de productos</span>
                        <span class="text-[26px] font-bold text-blue-600">
                            Bs <span data-carrito-total>{{ $carrito['total_texto'] }}</span>
                        </span>
                    </div>
                    <a
                        href="{{ route('tienda.carrito.checkout.show') }}"
                        class="mt-4 flex min-h-[49px] w-full items-center justify-center rounded-[10px] bg-blue-600 px-4 text-[15px] font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
                    >
                        Continuar compra
                    </a>
                </aside>
            </div>

            @if ($recomendaciones !== [])
                <section
                    class="mt-8 max-w-[861px] rounded-[14px] border border-slate-300 bg-white p-4"
                    data-carrito-recomendaciones
                >
                    <h2 class="text-[17px] font-bold text-slate-900">También te puede interesar</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Productos disponibles del catálogo</p>
                    <div class="mt-4 grid gap-2 sm:grid-cols-3">
                        @foreach ($recomendaciones as $recomendacion)
                            <a
                                href="{{ route('tienda.catalogo.show', $recomendacion['producto_id']) }}"
                                class="grid min-h-[94px] grid-cols-[76px_minmax(0,1fr)] items-center gap-2 rounded-[9px] border border-slate-300 bg-slate-50 p-2 hover:border-blue-400"
                            >
                                @if ($recomendacion['imagen'])
                                    <img
                                        src="{{ asset($recomendacion['imagen']) }}"
                                        alt=""
                                        width="76"
                                        height="77"
                                        class="h-[77px] w-[76px] rounded-lg object-contain"
                                    >
                                @else
                                    <span class="flex h-[77px] w-[76px] items-center justify-center rounded-lg bg-white text-[10px] text-slate-500">
                                        Sin imagen
                                    </span>
                                @endif
                                <span class="min-w-0">
                                    <span class="block truncate text-xs font-semibold text-slate-900">
                                        {{ $recomendacion['nombre'] }}
                                    </span>
                                    <span class="mt-1 block text-[13px] font-bold text-slate-900">
                                        Bs {{ $recomendacion['precio_texto'] }}
                                    </span>
                                    <span class="mt-1 block text-[11px] font-semibold text-blue-600">
                                        Ver producto&nbsp; →
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
        <template data-carrito-vacio-template>
            <section
                class="mx-auto mt-[64px] flex min-h-[482px] max-w-[901px] flex-col items-center rounded-[17px] border border-slate-300 bg-white px-6 pb-10 pt-[52px] text-center"
                data-carrito-vacio
            >
                <img
                    src="{{ asset('images/iconos/carrito-vacio.svg') }}"
                    alt=""
                    width="65"
                    height="65"
                >
                <h2 class="mt-[45px] text-[25px] font-bold text-slate-900">
                    Tu carrito está vacío
                </h2>
                <p class="mt-5 text-sm text-slate-500">
                    Todavía no agregaste productos. Explora nuestro catálogo y encuentra lo que necesitas.
                </p>
                <a
                    href="{{ route('tienda.catalogo.index') }}"
                    class="mt-11 inline-flex min-h-[49px] w-[285px] max-w-full items-center justify-center rounded-[10px] bg-blue-600 px-5 text-[15px] font-semibold text-white hover:bg-blue-700"
                >
                    Ver catálogo
                </a>
            </section>
        </template>
    </div>
@endsection
