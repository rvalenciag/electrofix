@extends('layouts.tienda')

@section('title', 'Catálogo de productos')

@section('content')
    <div
        class="mx-auto max-w-[1440px] px-5 pb-8 pt-6 lg:px-[4.7rem]"
        data-catalogo-listado
        aria-busy="false"
    >
        <p class="sr-only" role="status" aria-live="polite" data-catalogo-estado></p>
        <p class="text-xs text-slate-500">Inicio / Catálogo</p>
        <h1 class="mt-4 text-3xl font-bold tracking-tight">Catálogo de productos</h1>
        <section class="relative mt-7 overflow-hidden rounded-[17px] bg-slate-900 px-8 py-5 text-white">
            <p class="text-xs font-semibold text-blue-300">ELECTROFIX SANTA CRUZ · CATÁLOGO ONLINE</p>
            <h2 class="mt-2 text-2xl font-bold">Todo para tu taller en un solo lugar</h2>
            <p class="mt-1 text-xs text-slate-300">Repuestos, herramientas e insumos para tus reparaciones.</p>
            <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 w-44 overflow-hidden">
                <span class="absolute -right-1 -top-10 h-[171px] w-[172px] rounded-full bg-blue-800"></span>
                <span class="absolute right-[71px] top-[14px] h-[87px] w-[55px] rounded-[11px] bg-blue-50"></span>
                <span class="absolute right-[77px] top-[24px] h-[66px] w-[43px] rounded-[7px] bg-blue-300"></span>
                <span class="absolute right-[92px] top-[19px] h-[3px] w-[13px] rounded-sm bg-slate-900"></span>
                <span class="absolute right-[27px] top-[47px] size-[35px] rounded-[9px] bg-emerald-500"></span>
            </div>
        </section>

        <form
            method="GET"
            action="{{ route('tienda.catalogo.index') }}"
            id="catalogo-filtros-form"
            class="mt-7"
            data-catalogo-filtros
        >
            <div class="grid items-start gap-6 lg:grid-cols-[263px_minmax(0,1fr)]">
                <aside class="rounded-2xl border border-slate-300 bg-white p-5 shadow-md lg:sticky lg:top-20 lg:max-h-[calc(100vh-5rem)] lg:self-start lg:overflow-y-auto">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold">Filtros</h2>
                        <a
                            href="{{ route('tienda.catalogo.index') }}"
                            class="text-xs font-semibold text-blue-700 underline underline-offset-2"
                        >
                            Limpiar
                        </a>
                    </div>
                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <label for="catalogo-categoria" class="text-[11px] font-bold text-slate-500">CATEGORÍA</label>
                        <select
                            id="catalogo-categoria"
                            name="categoria"
                            class="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs"
                        >
                            <option value="">Todas las categorías</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected(($filtros['categoria'] ?? '') == $categoria->id)>
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-4">
                        <label for="catalogo-marca" class="text-[11px] font-bold text-slate-500">MARCA</label>
                        <select
                            id="catalogo-marca"
                            name="marca"
                            class="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs"
                        >
                            <option value="">Todas las marcas</option>
                            @foreach ($marcas as $marca)
                                <option value="{{ $marca->id }}" @selected(($filtros['marca'] ?? '') == $marca->id)>
                                    {{ $marca->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-4">
                        <label for="catalogo-equipo" class="text-[11px] font-bold text-slate-500">MODELO COMPATIBLE</label>
                        <select
                            id="catalogo-equipo"
                            name="equipo"
                            class="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs"
                        >
                            <option value="">Todos los equipos</option>
                            @foreach ($equipos as $equipo)
                                <option value="{{ $equipo->id }}" @selected(($filtros['equipo'] ?? '') == $equipo->id)>
                                    {{ $equipo->marca }} · {{ $equipo->nombre }} {{ $equipo->modelo }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-4">
                        <label for="catalogo-calidad" class="text-[11px] font-bold text-slate-500">CALIDAD</label>
                        <select
                            id="catalogo-calidad"
                            name="calidad"
                            class="mt-2 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs"
                        >
                            <option value="">Todas las calidades</option>
                            @foreach ($calidades as $calidad)
                                <option value="{{ $calidad }}" @selected(($filtros['calidad'] ?? '') === $calidad)>
                                    {{ $calidad }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-5 border-t border-slate-200 pt-4">
                        <span class="text-[11px] font-bold text-slate-500">PRECIO</span>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label class="text-[11px] text-slate-500">
                                Mínimo (Bs)
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    name="precio_min"
                                    value="{{ $filtros['precio_min'] ?? '' }}"
                                    class="mt-1 h-9 w-full rounded-lg border border-slate-200 px-2 text-xs text-slate-900"
                                >
                            </label>
                            <label class="text-[11px] text-slate-500">
                                Máximo (Bs)
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    name="precio_max"
                                    value="{{ $filtros['precio_max'] ?? '' }}"
                                    class="mt-1 h-9 w-full rounded-lg border border-slate-200 px-2 text-xs text-slate-900"
                                >
                            </label>
                        </div>
                    </div>
                    <label class="mt-4 flex min-h-10 cursor-pointer items-center gap-2 rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-800">
                        <input
                            type="checkbox"
                            name="disponibles"
                            value="1"
                            @checked($filtros['disponibles'] ?? false)
                            class="size-4 rounded border-slate-300 text-blue-600 focus:ring-blue-600"
                        >
                        Solo disponibles
                    </label>
                </aside>

                <section aria-labelledby="catalogo-resultados">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 id="catalogo-resultados" class="text-xl font-semibold">Productos destacados</h2>
                        <p class="text-xs text-slate-500">
                            {{ $productos->total() }} {{ $productos->total() === 1 ? 'artículo' : 'artículos' }}
                        </p>
                    </div>
                    @if ($productos->isEmpty())
                        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center">
                            <h3 class="font-semibold">No se encontraron resultados</h3>
                            <p class="mt-2 text-sm text-slate-600">Prueba con otra búsqueda o cambia los filtros.</p>
                        </div>
                    @else
                        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($productos as $producto)
                                <x-producto.card-tienda
                                    :producto="$producto"
                                    :variante="$producto->variantesPublicas->first()"
                                />
                            @endforeach
                        </div>
                        <div class="mt-6" data-catalogo-paginacion>
                            {{ $productos->onEachSide(1)->links('pagination.electrofix', ['nombreElementos' => 'productos']) }}
                        </div>
                    @endif
                </section>
            </div>
        </form>
    </div>
@endsection
