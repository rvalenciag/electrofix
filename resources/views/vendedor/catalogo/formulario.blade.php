@extends('layouts.panel')

@section('title', $modo === 'crear' ? 'Registrar producto' : 'Editar variante')
@section('panel_heading', $modo === 'crear' ? 'Registrar producto' : 'Editar variante')

@section('content')
    @php
        $categoriaSeleccionada = old(
            'producto.id_categoria_producto',
            $producto?->id_categoria_producto ?? $productoInicial['id_categoria_producto'] ?? null,
        );
        $esEdicion = $modo === 'editar';
    @endphp

    <div class="mx-auto w-full max-w-6xl space-y-5">
        <a
            href="{{ $cancelarUrl }}"
            class="inline-flex min-h-8 items-center rounded-sm text-xs font-semibold text-blue-700 hover:text-blue-900 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
        >
            ‹ Volver al catálogo
        </a>

        @if ($errors->any())
            <div
                role="alert"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                <p class="font-semibold">Revisa los datos antes de continuar.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            id="formulario-catalogo"
            method="POST"
            action="{{ $action }}"
            enctype="multipart/form-data"
            data-catalogo-form
            data-modo="{{ $modo }}"
            data-create-action="{{ route('vendedor.catalogo.store') }}"
            data-existing-action-template="{{ route('vendedor.variantes.store', ['producto' => '__PRODUCTO__']) }}"
            data-sugerencias-url="{{ route('vendedor.catalogo.sugerencias') }}"
        >
            @csrf
            @if ($esEdicion)
                @method('PUT')
            @endif

            <input
                type="hidden"
                name="producto_existente_id"
                value="{{ $esEdicion ? $producto->id : old('producto_existente_id', $productoInicial['id'] ?? '') }}"
                data-producto-existente-id
            >

            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.45fr)_minmax(280px,0.85fr)]">
                <div class="space-y-5">
                    <section
                        aria-labelledby="identificacion-titulo"
                        class="space-y-5 rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)] sm:p-6"
                    >
                        <h2
                            id="identificacion-titulo"
                            class="text-base font-bold"
                        >
                            1. Identificación del producto
                        </h2>

                        @if ($esEdicion)
                            <div>
                                <label
                                    for="producto-nombre-lectura"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Nombre del producto
                                </label>
                                <input
                                    id="producto-nombre-lectura"
                                    type="text"
                                    value="{{ $producto->nombre }}"
                                    readonly
                                    class="h-11 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-xs text-slate-700"
                                >
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="producto-categoria-lectura"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Categoría
                                    </label>
                                    <select
                                        id="producto-categoria-lectura"
                                        disabled
                                        aria-readonly="true"
                                        class="h-11 w-full appearance-none rounded-lg border border-slate-300 bg-slate-50 px-3 text-xs text-slate-700"
                                    >
                                        <option selected>{{ $producto->categoria->nombre }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label
                                        for="producto-modelo-lectura"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Modelo del producto
                                    </label>
                                    <input
                                        id="producto-modelo-lectura"
                                        type="text"
                                        value="{{ $producto->modelo }}"
                                        readonly
                                        class="h-11 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-xs text-slate-700"
                                    >
                                </div>
                            </div>

                            <div>
                                <label
                                    for="producto-descripcion-lectura"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Descripción del producto
                                </label>
                                <textarea
                                    id="producto-descripcion-lectura"
                                    rows="4"
                                    readonly
                                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-3 text-xs text-slate-700"
                                >{{ $producto->descripcion }}</textarea>
                            </div>
                        @else
                            <div class="relative">
                                <label
                                    for="producto-nombre"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Nombre del producto
                                </label>
                                <input
                                    id="producto-nombre"
                                    name="producto[nombre]"
                                    type="search"
                                    value="{{ old('producto.nombre', $productoInicial['nombre'] ?? '') }}"
                                    maxlength="160"
                                    autocomplete="off"
                                    required
                                    aria-describedby="producto-sugerencias-ayuda"
                                    aria-controls="lista-sugerencias-producto"
                                    aria-expanded="false"
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    data-producto-nombre
                                >
                                <p
                                    id="producto-sugerencias-ayuda"
                                    class="mt-1 text-[11px] text-slate-500"
                                >
                                    Escribe para buscar productos existentes. Las sugerencias no guardan cambios.
                                </p>
                                <ul
                                    id="lista-sugerencias-producto"
                                    class="absolute inset-x-0 top-full z-20 mt-1 hidden max-h-64 overflow-y-auto rounded-lg border border-slate-200 bg-white p-1 shadow-xl"
                                    role="listbox"
                                    aria-label="Productos existentes"
                                    data-producto-sugerencias
                                ></ul>
                                <p
                                    class="mt-2 hidden rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800"
                                    role="status"
                                    data-producto-seleccionado
                                ></p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="producto-categoria"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Categoría
                                    </label>
                                    <select
                                        id="producto-categoria"
                                        name="producto[id_categoria_producto]"
                                        required
                                        data-producto-categoria
                                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                        <option value="">Selecciona una categoría</option>
                                        @foreach ($categorias as $categoria)
                                            <option
                                                value="{{ $categoria->id }}"
                                                @selected((string) $categoriaSeleccionada === (string) $categoria->id)
                                            >
                                                {{ $categoria->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('producto.id_categoria_producto')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label
                                        for="producto-modelo"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Modelo del producto
                                    </label>
                                    <input
                                        id="producto-modelo"
                                        name="producto[modelo]"
                                        type="text"
                                        value="{{ old('producto.modelo', $productoInicial['modelo'] ?? '') }}"
                                        maxlength="120"
                                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                        data-producto-modelo
                                    >
                                </div>
                            </div>

                            <div>
                                <label
                                    for="producto-descripcion"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Descripción del producto
                                </label>
                                <textarea
                                    id="producto-descripcion"
                                    name="producto[descripcion]"
                                    rows="2"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    data-producto-descripcion
                                >{{ old('producto.descripcion', $productoInicial['descripcion'] ?? '') }}</textarea>
                            </div>
                        @endif
                    </section>

                    <section
                        aria-labelledby="datos-comerciales-titulo"
                        class="space-y-5 rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)] sm:p-6"
                    >
                        <h2
                            id="datos-comerciales-titulo"
                            class="text-base font-bold"
                        >
                            2. Datos comerciales del producto
                        </h2>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    for="variante-nombre"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Nombre de la variante
                                </label>
                                <input
                                    id="variante-nombre"
                                    name="nombre"
                                    type="text"
                                    value="{{ old('nombre', $variante?->nombre) }}"
                                    maxlength="160"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                            </div>
                            <div>
                                <label
                                    for="variante-codigo"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Código único
                                </label>
                                <input
                                    id="variante-codigo"
                                    name="codigo"
                                    type="text"
                                    value="{{ old('codigo', $variante?->codigo) }}"
                                    maxlength="80"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                            </div>
                            <div>
                                <label
                                    for="variante-calidad"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Calidad
                                </label>
                                <input
                                    id="variante-calidad"
                                    name="calidad"
                                    type="text"
                                    value="{{ old('calidad', $variante?->calidad) }}"
                                    maxlength="100"
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                            </div>
                            <div>
                                <label
                                    for="variante-marca"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Marca <span class="text-red-700">(obligatoria)</span>
                                </label>
                                <select
                                    id="variante-marca"
                                    name="id_marca"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                                    <option value="">Selecciona una marca</option>
                                    @foreach ($marcas as $marca)
                                        <option
                                            value="{{ $marca->id }}"
                                            @selected((string) old('id_marca', $variante?->id_marca) === (string) $marca->id)
                                        >
                                            {{ $marca->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label
                                    for="variante-precio"
                                    class="mb-2 block text-xs font-semibold"
                                >
                                    Precio (Bs)
                                </label>
                                <input
                                    id="variante-precio"
                                    name="precio"
                                    type="number"
                                    min="0.01"
                                    max="9999999999.99"
                                    step="0.01"
                                    value="{{ old('precio', $variante?->precio) }}"
                                    required
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                            </div>
                            @if (auth()->user()->rol === 'ADMINISTRADOR')
                                <div>
                                    <label
                                        for="variante-stock-minimo"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Stock mínimo
                                    </label>
                                    <input
                                        id="variante-stock-minimo"
                                        name="stock_minimo"
                                        type="number"
                                        min="0"
                                        max="2147483647"
                                        step="1"
                                        value="{{ old('stock_minimo', $variante?->stock_minimo ?? 0) }}"
                                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                </div>
                            @endif
                            @if ($esEdicion)
                                <div>
                                    <label
                                        for="stock-comercial"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Stock comercial
                                    </label>
                                    <input
                                        id="stock-comercial"
                                        type="number"
                                        value="{{ $variante->stock }}"
                                        readonly
                                        class="h-11 w-full rounded-lg border border-slate-300 bg-blue-50 px-3 text-xs text-slate-600"
                                    >
                                    <p class="mt-1 text-[11px] text-slate-500">
                                        Solo lectura; los cambios de inventario se registran por separado.
                                    </p>
                                </div>
                            @else
                                <div>
                                    <label
                                        for="stock-inicial"
                                        class="mb-2 block text-xs font-semibold"
                                    >
                                        Stock inicial (opcional)
                                    </label>
                                    <input
                                        id="stock-inicial"
                                        name="stock_inicial"
                                        type="number"
                                        min="0"
                                        max="2147483647"
                                        step="1"
                                        value="{{ old('stock_inicial', 0) }}"
                                        class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    >
                                </div>
                            @endif
                        </div>

                        <div>
                            <label
                                for="variante-descripcion"
                                class="mb-2 block text-xs font-semibold"
                            >
                                Descripción comercial del producto
                            </label>
                            <textarea
                                id="variante-descripcion"
                                name="descripcion"
                                rows="10"
                                class="w-full rounded-lg border border-slate-300 px-3 py-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >{{ old('descripcion', $variante?->descripcion) }}</textarea>
                            <div class="mt-2 space-y-2 text-[11px] leading-relaxed text-slate-500">
                                <p>
                                    Escribe primero una descripción breve. Para agregar secciones, escribe el título
                                    en una línea y debajo agrega cada elemento comenzando con un guion:
                                </p>
                                <ul class="list-inside list-disc space-y-1">
                                    <li>
                                        <code class="rounded bg-slate-100 px-1 py-0.5 font-semibold text-slate-700">
                                            ## Contenido incluido
                                        </code>
                                    </li>
                                    <li>
                                        <code class="rounded bg-slate-100 px-1 py-0.5 font-semibold text-slate-700">
                                            - Pieza principal
                                        </code>
                                    </li>
                                    <li>
                                        <code class="rounded bg-slate-100 px-1 py-0.5 font-semibold text-slate-700">
                                            - Accesorios
                                        </code>
                                    </li>
                                </ul>
                                <p>Etiquetas disponibles:</p>
                                <ul class="list-inside list-disc space-y-1">
                                    <li>Contenido incluido</li>
                                    <li>Indicaciones</li>
                                    <li>Instalación</li>
                                    <li>Precauciones</li>
                                    <li>Garantía</li>
                                    <li>Compatibilidad</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section
                        aria-labelledby="especificaciones-titulo"
                        class="space-y-5 rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)] sm:p-6"
                    >
                        <h2
                            id="especificaciones-titulo"
                            class="text-base font-bold"
                        >
                            3. Especificaciones y compatibilidad
                        </h2>

                        @if ($esEdicion)
                            <div class="grid gap-4 sm:grid-cols-2">
                                @foreach ($producto->categoria->campos as $campo)
                                    @php
                                        $valorCampo = old(
                                            "especificaciones.{$campo->id}",
                                            $valoresEspecificacion[$campo->id] ?? '',
                                        );
                                    @endphp
                                    <div>
                                        <label
                                            for="especificacion-{{ $campo->id }}"
                                            class="mb-2 block text-xs font-semibold"
                                        >
                                            {{ $campo->nombre }}
                                            @if ($campo->unidad)
                                                ({{ $campo->unidad }})
                                            @endif
                                            @if ($campo->obligatorio)
                                                <span class="text-red-700">(obligatorio)</span>
                                            @endif
                                        </label>
                                        @if ($campo->tipo_dato === 'BOOLEANO')
                                            <select
                                                id="especificacion-{{ $campo->id }}"
                                                name="especificaciones[{{ $campo->id }}]"
                                                class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                            >
                                                <option value="">Sin especificar</option>
                                                <option value="true" @selected($valorCampo === 'true')>Sí</option>
                                                <option value="false" @selected($valorCampo === 'false')>No</option>
                                            </select>
                                        @else
                                            <input
                                                id="especificacion-{{ $campo->id }}"
                                                name="especificaciones[{{ $campo->id }}]"
                                                type="{{ match ($campo->tipo_dato) {
                                                    'ENTERO' => 'number',
                                                    'DECIMAL' => 'number',
                                                    'FECHA' => 'date',
                                                    default => 'text',
                                                } }}"
                                                @if ($campo->tipo_dato === 'ENTERO') step="1" @endif
                                                @if ($campo->tipo_dato === 'DECIMAL') step="any" @endif
                                                value="{{ $valorCampo }}"
                                                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                            >
                                        @endif
                                        <x-form.error :name="'especificaciones.'.$campo->id" />
                                    </div>
                                @endforeach
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Los valores obligatorios que ya estaban ausentes pueden conservarse si no cambias las especificaciones.
                            </p>
                        @else
                            <div
                                class="grid gap-4 sm:grid-cols-2"
                                data-especificaciones
                            >
                                <p class="text-xs text-slate-500" data-especificaciones-vacio>
                                    Selecciona una categoría para mostrar sus campos.
                                </p>
                            </div>
                        @endif

                        @unless ($esEdicion)
                            <template data-campos-por-categoria>
                                {!! json_encode(
                                    $camposPorCategoria,
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
                                ) !!}
                            </template>
                            <template data-valores-especificacion-inicial>
                                {!! json_encode(
                                    old('especificaciones', []),
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
                                ) !!}
                            </template>
                            <template data-producto-inicial>
                                {!! json_encode(
                                    $productoInicial,
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
                                ) !!}
                            </template>
                        @endunless

                        @if (! $esEdicion)
                            <fieldset
                                class="space-y-3"
                                data-compatibilidad
                            >
                                <legend class="text-xs font-semibold">Equipos compatibles</legend>
                                <label
                                    for="buscar-equipo-compatible"
                                    class="sr-only"
                                >
                                    Buscar equipos por marca, nombre o modelo
                                </label>
                                <input
                                    id="buscar-equipo-compatible"
                                    type="search"
                                    placeholder="Buscar equipo por marca o modelo..."
                                    class="h-11 w-full rounded-lg border border-slate-300 px-3 text-xs focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                    data-equipo-buscar
                                >
                                <div
                                    class="flex flex-wrap gap-2"
                                    aria-live="polite"
                                    data-equipo-seleccionados
                                ></div>
                                <div
                                    class="grid max-h-48 gap-2 overflow-y-auto sm:grid-cols-2"
                                    data-equipo-lista
                                >
                                    @forelse ($equipos as $equipo)
                                        <label
                                            class="flex min-h-10 items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs"
                                            data-equipo-opcion
                                        >
                                            <input
                                                type="checkbox"
                                                name="compatibilidad[]"
                                                value="{{ $equipo->id }}"
                                                @checked(in_array((int) $equipo->id, array_map('intval', old('compatibilidad', [])), true))
                                                class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-600"
                                            >
                                            <span data-equipo-nombre>{{ $equipo->marca->nombre }} {{ $equipo->nombre }} {{ $equipo->modelo }}</span>
                                        </label>
                                    @empty
                                        <p class="text-xs text-slate-500">No hay equipos registrados para seleccionar.</p>
                                    @endforelse
                                </div>
                            </fieldset>
                            <p
                                class="hidden rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800"
                                data-compatibilidad-existente
                            >
                                Se conservarán las compatibilidades actuales del producto seleccionado.
                            </p>
                        @endif
                    </section>
                </div>

                <aside class="space-y-5">
                    <section
                        aria-labelledby="fotografias-titulo"
                        class="space-y-4 rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)]"
                    >
                        <h2
                            id="fotografias-titulo"
                            class="text-base font-bold"
                        >
                            4. Fotografías del artículo
                        </h2>
                        <p class="text-[11px] text-slate-500">
                            JPG, JPEG, PNG o WebP. Hasta cinco fotografías de 5 MB cada una.
                        </p>

                        <div
                            class="flex h-48 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                            data-imagen-principal
                        >
                            @if ($esEdicion && $variante->imagenes->isNotEmpty())
                                <img
                                    src="{{ \App\Support\ImagenProducto::url($variante->imagenes->first()->ruta_url) }}"
                                    alt="Vista previa de {{ $variante->producto->nombre }} — {{ $variante->nombre }}"
                                    class="size-full object-contain"
                                >
                            @else
                                <span class="text-xs text-slate-400">Vista previa de la fotografía</span>
                            @endif
                        </div>

                        @if ($esEdicion && $variante->imagenes->isNotEmpty())
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($variante->imagenes as $imagen)
                                    <label class="relative block overflow-hidden rounded-lg border border-slate-200 p-1">
                                        <img
                                            src="{{ \App\Support\ImagenProducto::url($imagen->ruta_url) }}"
                                            alt="Fotografía actual de {{ $variante->nombre }}"
                                            class="aspect-square w-full object-contain"
                                        >
                                        <span class="mt-1 flex items-center gap-1 text-[10px] text-slate-600">
                                            <input
                                                type="checkbox"
                                                name="imagenes_eliminar[]"
                                                value="{{ $imagen->id }}"
                                                class="rounded border-slate-300 text-red-600 focus:ring-red-600"
                                            >
                                            Eliminar
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        <label
                            for="imagenes"
                            class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-600"
                        >
                            <span aria-hidden="true">▧</span>
                            Agregar fotografías
                            <input
                                id="imagenes"
                                name="imagenes[]"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                multiple
                                class="sr-only"
                                data-imagenes-input
                            >
                        </label>
                        <p
                            class="text-[11px] text-slate-500"
                            aria-live="polite"
                            data-imagenes-conteo
                            data-imagenes-existentes="{{ $esEdicion ? $variante->imagenes->count() : 0 }}"
                        >
                            {{ $esEdicion ? $variante->imagenes->count() : 0 }} de 5 fotografías actuales
                        </p>
                        <div
                            class="grid grid-cols-3 gap-2"
                            data-imagenes-preview
                        ></div>

                        <section
                            aria-labelledby="articulo-preview-titulo"
                            class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3"
                        >
                            <h3
                                id="articulo-preview-titulo"
                                class="text-xs font-semibold"
                            >
                                Vista previa del artículo
                            </h3>
                            <p
                                class="text-xs font-semibold text-slate-900"
                                data-preview-nombre
                            >
                                {{ $producto?->nombre ? $producto->nombre.' — ' : '' }}{{ old('nombre', $variante?->nombre) ?: 'Nombre del artículo' }}
                            </p>
                            <p
                                class="text-[11px] text-slate-500"
                                data-preview-detalle
                            >
                                {{ old('calidad', $variante?->calidad) ?: 'Calidad' }} · {{ old('codigo', $variante?->codigo) ?: 'Código' }}
                            </p>
                            <p
                                class="pt-1 text-xl font-bold text-blue-600"
                                data-preview-precio
                            >
                                Bs {{ number_format((float) old('precio', $variante?->precio ?? 0), 2, ',', '.') }}
                            </p>
                        </section>
                    </section>

                    <section
                        aria-label="Acciones del formulario"
                        class="flex flex-col gap-2 rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)] sm:flex-row lg:flex-col"
                    >
                        <a
                            href="{{ $cancelarUrl }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-700"
                        >
                            {{ $esEdicion ? 'Actualizar variante' : 'Registrar producto' }}
                        </button>
                    </section>
                </aside>
            </div>
        </form>
    </div>
@endsection
