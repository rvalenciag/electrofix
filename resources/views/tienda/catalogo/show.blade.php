@extends('layouts.tienda')

@section('title', $producto->nombre)

@section('content')
    <div
        class="mx-auto max-w-[1440px] px-5 pb-8 pt-6 lg:px-[4.7rem]"
        data-detalle-producto
        data-producto="{{ $producto->id }}"
        data-producto-nombre="{{ $producto->nombre }}"
        data-variante-seleccionada="{{ $seleccionada->id }}"
        aria-busy="false"
    >
        <p class="sr-only" role="status" aria-live="polite" data-detalle-estado></p>
        @if (session('estado'))
            <p
                class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                role="status"
            >
                {{ session('estado') }}
            </p>
        @endif
        @if ($errors->any())
            <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">
                <p>No se pudo agregar el producto:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <nav aria-label="Ruta de navegación" class="text-xs text-slate-500">
            <a href="{{ route('tienda.catalogo.index') }}" class="hover:text-blue-700">Inicio / Catálogo</a>
            / {{ $producto->categoria?->nombre }} / {{ $producto->nombre }}
        </nav>
        <form
            method="GET"
            action="{{ route('tienda.catalogo.show', $producto->id) }}"
            class="mt-5"
            data-detalle-form
        >
            @if ($variantes->count() === 1)
                <input type="hidden" name="variante" value="{{ $seleccionada->id }}">
            @endif
            <div class="grid gap-5 lg:grid-cols-2">
                <section class="rounded-[14px] border border-slate-200 bg-white p-4 shadow-md" aria-label="Galería del producto">
                    <div class="flex h-[320px] items-center justify-center overflow-hidden rounded-lg bg-slate-50 sm:h-[360px]">
                        @if ($seleccionada->imagenes->isNotEmpty())
                            <img
                                src="{{ \App\Support\ImagenProducto::url($seleccionada->imagenes->first()->ruta_url) }}"
                                alt="{{ $producto->nombre }} — {{ $seleccionada->nombre }}"
                                class="size-full object-contain"
                                data-imagen-principal
                            >
                        @else
                            <p class="px-6 text-center text-sm text-slate-500">
                                No hay fotografías disponibles para esta variante.
                            </p>
                        @endif
                    </div>
                    @if ($seleccionada->imagenes->count() > 1)
                        <div class="mt-4 grid grid-cols-4 gap-2" aria-label="Fotografías adicionales">
                            @foreach ($seleccionada->imagenes as $indice => $imagen)
                                <button
                                    type="button"
                                    class="flex h-20 items-center justify-center overflow-hidden rounded-lg border
                                        {{ $loop->first ? 'border-2 border-blue-600' : 'border-slate-200' }}"
                                    aria-label="Ver fotografía {{ $indice + 1 }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                    data-miniatura
                                    data-src="{{ \App\Support\ImagenProducto::url($imagen->ruta_url) }}"
                                    data-alt="{{ $producto->nombre }} — {{ $seleccionada->nombre }}, fotografía {{ $indice + 1 }}"
                                >
                                    <img
                                        src="{{ \App\Support\ImagenProducto::url($imagen->ruta_url) }}"
                                        alt=""
                                        class="size-full object-contain"
                                        loading="lazy"
                                    >
                                </button>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="rounded-[14px] border border-slate-200 bg-white p-5 shadow-md sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-[10px] font-semibold uppercase text-blue-800">
                            {{ $producto->categoria?->nombre }} / {{ $seleccionada->marca?->nombre }}
                        </span>
                        @if ($seleccionada->qr_inicial_vencido)
                            <span class="rounded-lg bg-amber-50 px-3 py-1.5 text-[10px] font-semibold text-amber-800">
                                Disponibilidad en revisión
                            </span>
                        @elseif ((int) $seleccionada->unidades_disponibles > 0)
                            <span class="rounded-lg bg-emerald-50 px-3 py-1.5 text-[10px] font-semibold text-emerald-800">
                                Disponible
                            </span>
                        @else
                            <span class="rounded-lg bg-red-50 px-3 py-1.5 text-[10px] font-semibold text-red-700">
                                Agotado
                            </span>
                        @endif
                    </div>
                    <h1 class="mt-4 text-2xl font-bold">{{ $producto->nombre }} — {{ $seleccionada->nombre }}</h1>
                    @if ($producto->modelo)
                        <p class="mt-2 text-xs text-slate-500">
                            Compatible con {{ $producto->modelo }}
                        </p>
                    @endif
                    @if ($seleccionada->descripcion)
                        <p class="mt-3 text-sm text-slate-600">{{ $seleccionada->descripcion }}</p>
                    @endif

                    @if ($variantes->count() > 1)
                        <fieldset class="mt-5">
                            <legend class="mb-2 text-xs font-semibold">Selecciona la variante</legend>
                            <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($variantes as $variante)
                                    @php
                                        $agotada = (int) $variante->unidades_disponibles <= 0
                                            || $variante->qr_inicial_vencido;
                                    @endphp
                                    <label
                                        class="cursor-pointer rounded-[10px] border p-3
                                            {{ $variante->id === $seleccionada->id ? 'border-2 border-blue-600 bg-blue-50' : 'border-slate-200' }}
                                            {{ $agotada ? 'bg-slate-50' : 'bg-white' }}"
                                    >
                                        <input
                                            type="radio"
                                            name="variante"
                                            value="{{ $variante->id }}"
                                            class="sr-only"
                                            @checked($variante->id === $seleccionada->id)
                                            data-seleccionar-variante
                                            data-disponibles="{{ max(0, (int) $variante->unidades_disponibles) }}"
                                            data-revision="{{ $variante->qr_inicial_vencido ? 'true' : 'false' }}"
                                            data-url="{{ route('tienda.catalogo.show', ['producto' => $producto->id, 'variante' => $variante->id]) }}"
                                        >
                                        <span class="block text-sm font-semibold">{{ $variante->nombre }}</span>
                                        <span class="mt-1 block text-[10px] text-slate-500">{{ $variante->calidad ?: 'Variante' }}</span>
                                        <span class="mt-2 block font-bold">
                                            Bs {{ number_format((float) $variante->precio, 2, ',', '.') }}
                                        </span>
                                        <span class="mt-2 block text-[10px] {{ $agotada ? 'text-red-700' : 'text-emerald-700' }}">
                                            @if ($variante->qr_inicial_vencido)
                                                Disponibilidad en revisión
                                            @elseif ($agotada)
                                                Agotado
                                            @else
                                                {{ $variante->unidades_disponibles }} disponibles
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <noscript>
                                <button
                                    type="submit"
                                    class="mt-3 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white"
                                >
                                    Ver variante seleccionada
                                </button>
                            </noscript>
                        </fieldset>
                    @endif

                    <p class="mt-6 text-3xl font-bold text-blue-600">
                        Bs {{ number_format((float) $seleccionada->precio, 2, ',', '.') }}
                    </p>
                    @if ($seleccionada->qr_inicial_vencido)
                        <p class="mt-1 text-xs text-amber-800">
                            Estamos verificando la disponibilidad antes de confirmar existencias.
                        </p>
                    @elseif ((int) $seleccionada->unidades_disponibles > 0)
                        <p class="mt-1 text-xs font-medium text-emerald-700">
                            {{ $seleccionada->unidades_disponibles }} unidades disponibles
                        </p>
                    @else
                        <p class="mt-1 text-xs font-medium text-red-700">Agotado</p>
                    @endif
                    @if (auth()->user()?->rol === 'CLIENTE' && (int) auth()->user()->estado === 1)
                        <div class="mt-5">
                            <label
                                class="mb-2 block text-[13px] font-semibold"
                                for="cantidad-producto"
                            >
                                Cantidad
                            </label>
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex h-[46px] w-[184px] items-center justify-between rounded-[9px] border border-slate-300 bg-white">
                                    <button
                                        type="button"
                                        form="agregar-carrito-form"
                                        class="h-full w-12 text-[23px] font-medium hover:bg-slate-50"
                                        aria-label="Reducir cantidad"
                                        data-detalle-cantidad-restar
                                    >
                                        −
                                    </button>
                                    <input
                                        id="cantidad-producto"
                                        type="number"
                                        name="cantidad"
                                        form="agregar-carrito-form"
                                        min="1"
                                        max="2147483647"
                                        value="1"
                                        class="h-full w-12 appearance-none border-0 bg-transparent p-0 text-center text-[17px] font-semibold focus:outline-none focus:ring-0"
                                        data-cantidad
                                    >
                                    <button
                                        type="button"
                                        form="agregar-carrito-form"
                                        class="h-full w-12 text-[23px] font-medium hover:bg-slate-50"
                                        aria-label="Aumentar cantidad"
                                        data-detalle-cantidad-sumar
                                    >
                                        +
                                    </button>
                                </div>
                                @if (! $seleccionada->qr_inicial_vencido && (int) $seleccionada->unidades_disponibles > 0)
                                    <button
                                        type="submit"
                                        form="agregar-carrito-form"
                                        class="inline-flex min-h-[46px] min-w-[210px] flex-1 items-center justify-center gap-2 rounded-[9px] bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"
                                    >
                                        <img
                                            src="{{ asset('images/iconos/agregar-carrito.svg') }}"
                                            alt=""
                                            width="22"
                                            height="22"
                                        >
                                        Agregar al carrito
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        disabled
                                        aria-describedby="carrito-no-disponible"
                                        class="inline-flex min-h-[46px] min-w-[210px] flex-1 cursor-not-allowed items-center justify-center gap-2 rounded-[9px] bg-blue-600 px-4 text-sm font-semibold text-white opacity-60"
                                    >
                                        Agregar al carrito
                                    </button>
                                @endif
                            </div>
                        </div>
                        <p id="carrito-no-disponible" class="mt-2 text-xs text-slate-600">
                            La disponibilidad se verificará nuevamente al agregar.
                        </p>
                    @elseif (! auth()->check())
                        <a
                            href="{{ route('sesion.create') }}"
                            class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-[10px] bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"
                        >
                            Inicia sesión para agregar al carrito
                        </a>
                    @else
                        <button
                            type="button"
                            disabled
                            class="mt-5 inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center rounded-[10px] bg-blue-600 px-4 text-sm font-semibold text-white opacity-60"
                        >
                            Solo clientes pueden usar el carrito
                        </button>
                    @endif
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <div class="rounded-lg bg-blue-50 p-3">
                            <p class="flex items-center gap-2 text-xs font-semibold text-slate-800">
                                <img
                                    src="{{ asset('images/iconos/pago-qr.svg') }}"
                                    alt=""
                                    width="22"
                                    height="22"
                                >
                                Pago con QR
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">Compra de forma segura</p>
                        </div>
                        <div class="rounded-lg bg-blue-50 p-3">
                            <p class="flex items-center gap-2 text-xs font-semibold text-slate-800">
                                <img
                                    src="{{ asset('images/iconos/retiro-envio.svg') }}"
                                    alt=""
                                    width="22"
                                    height="22"
                                >
                                Retiro o envío
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">Consulta modalidades de entrega</p>
                        </div>
                    </div>
                </section>

                <section class="rounded-[14px] border border-slate-200 bg-white p-5 shadow-md sm:p-6">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <img
                            src="{{ asset('images/iconos/especificaciones.svg') }}"
                            alt=""
                            width="23"
                            height="23"
                        >
                        Especificaciones técnicas
                    </h2>
                    @if ($especificaciones->isEmpty())
                        <p class="mt-4 text-sm text-slate-500">No hay especificaciones registradas para esta variante.</p>
                    @else
                        <dl class="mt-4 divide-y divide-slate-200">
                            @foreach ($especificaciones as $especificacion)
                                <div class="grid grid-cols-2 gap-3 px-3 py-2 text-xs odd:bg-slate-50">
                                    <dt class="font-medium">{{ $especificacion->nombre }}</dt>
                                    <dd class="text-slate-600">
                                        {{ $especificacion->valor }}{{ $especificacion->unidad ? ' '.$especificacion->unidad : '' }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    <h2 class="mt-6 flex items-center gap-2 border-t border-slate-200 pt-4 text-sm font-bold">
                        <img
                            src="{{ asset('images/iconos/equipo-compatible.svg') }}"
                            alt=""
                            width="21"
                            height="21"
                        >
                        Equipos compatibles
                    </h2>
                    @if ($compatibilidades->isEmpty())
                        <p class="mt-3 text-xs text-slate-500">No hay compatibilidades registradas.</p>
                    @else
                        <ul class="mt-3 space-y-2 text-xs text-slate-700">
                            @foreach ($compatibilidades as $compatibilidad)
                                <li>
                                    {{ $compatibilidad->marca }} · {{ $compatibilidad->nombre }}
                                    {{ $compatibilidad->modelo }}
                                    @if ($compatibilidad->observacion)
                                        — {{ $compatibilidad->observacion }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="rounded-[14px] border border-slate-200 bg-white p-5 shadow-md sm:p-6">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <img
                            src="{{ asset('images/iconos/descripcion.svg') }}"
                            alt=""
                            width="22"
                            height="22"
                        >
                        Descripción del producto
                    </h2>
                    <p class="mt-3 text-sm text-slate-600">
                        {{ $producto->descripcion ?: 'No hay una descripción registrada para este producto.' }}
                    </p>
                    <div class="mt-5 rounded-xl bg-blue-50 p-4">
                        <h3 class="flex items-center gap-2 text-sm font-semibold">
                            <img
                                src="{{ asset('images/iconos/contenido.svg') }}"
                                alt=""
                                width="23"
                                height="23"
                            >
                            Variante seleccionada
                        </h3>
                        <p class="mt-2 text-xs text-slate-600">{{ $seleccionada->nombre }}</p>
                        @if ($seleccionada->descripcion)
                            <p class="mt-2 text-xs text-slate-600">{{ $seleccionada->descripcion }}</p>
                        @endif
                    </div>
                    <div class="mt-3 rounded-xl bg-amber-100 p-4">
                        <h3 class="flex items-center gap-2 text-sm font-semibold">
                            <img
                                src="{{ asset('images/iconos/indicaciones.svg') }}"
                                alt=""
                                width="23"
                                height="23"
                            >
                            Indicaciones
                        </h3>
                        <p class="mt-2 text-xs text-slate-700">
                            Verifica el modelo y la variante antes de realizar una compra.
                        </p>
                    </div>
                </section>
            </div>
        </form>
        @if (auth()->user()?->rol === 'CLIENTE' && (int) auth()->user()->estado === 1)
            <form
                id="agregar-carrito-form"
                method="POST"
                action="{{ route('tienda.carrito.store') }}"
                data-carrito-agregar
            >
                @csrf
                <input
                    type="hidden"
                    name="variante"
                    value="{{ $seleccionada->id }}"
                    data-disponibles="{{ max(0, (int) $seleccionada->unidades_disponibles) }}"
                    data-revision="{{ $seleccionada->qr_inicial_vencido ? 'true' : 'false' }}"
                    data-carrito-variante
                >
            </form>
        @endif
    </div>
@endsection
