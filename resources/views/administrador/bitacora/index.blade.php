@extends('layouts.panel')

@section('title', 'Bitácora')
@section('panel_heading', 'Bitácora de actividades')

@section('content')
    @php
        $etiqueta = static fn (string $valor): string => str($valor)
            ->replace('_', ' ')
            ->lower()
            ->ucfirst()
            ->toString();
    @endphp

    <section class="mx-auto w-full max-w-[1440px] space-y-4" aria-label="Bitácora de actividades">
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ([
                ['Eventos registrados', $resumen['eventos'], 'En el período consultado', 'text-blue-600'],
                ['Movimientos de stock', $resumen['movimientos'], 'Incluidos en la bitácora', 'text-emerald-600'],
                ['Procesos automáticos', $resumen['automaticos'], 'Eventos generados por sistema', 'text-violet-600'],
            ] as [$titulo, $cantidad, $subtitulo, $color])
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-[0_3px_11px_rgba(5,15,36,0.05)]">
                    <p class="text-xs font-medium text-slate-500">{{ $titulo }}</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                        {{ number_format($cantidad, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-[11px] font-medium {{ $color }}">{{ $subtitulo }}</p>
                </article>
            @endforeach
        </div>

        <form
            method="GET"
            action="{{ route('admin.bitacora.index') }}"
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-3 shadow-[0_3px_11px_rgba(5,15,36,0.05)]"
        >
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <label class="text-xs font-semibold text-slate-600">
                    Usuario
                    <select
                        name="usuario"
                        class="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-normal text-slate-900"
                    >
                        <option value="">Todos los usuarios</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario->id }}" @selected($filtros['usuario'] === (string) $usuario->id)>
                                {{ $usuario->nombres }} {{ $usuario->apellidos }}
                            </option>
                        @endforeach
                        <option value="sistema" @selected($filtros['usuario'] === 'sistema')>Sistema</option>
                        <option value="no-identificado" @selected($filtros['usuario'] === 'no-identificado')>
                            No identificado
                        </option>
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Módulo
                    <select
                        name="modulo"
                        class="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-normal text-slate-900"
                    >
                        <option value="">Todos los módulos</option>
                        @foreach ($modulos as $modulo)
                            <option value="{{ $modulo }}" @selected($filtros['modulo'] === $modulo)>
                                {{ $etiqueta($modulo) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Acción
                    <select
                        name="accion"
                        class="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-normal text-slate-900"
                    >
                        <option value="">Todas las acciones</option>
                        @foreach ($acciones as $accion)
                            <option value="{{ $accion }}" @selected($filtros['accion'] === $accion)>
                                {{ $etiqueta($accion) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Desde
                    <input
                        type="date"
                        name="desde"
                        value="{{ $filtros['desde'] }}"
                        class="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-normal text-slate-900"
                    >
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Hasta
                    <input
                        type="date"
                        name="hasta"
                        value="{{ $filtros['hasta'] }}"
                        class="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-normal text-slate-900"
                    >
                </label>
            </div>
            @if ($errors?->any())
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif
            <div class="flex flex-wrap justify-end gap-2">
                <a
                    href="{{ route('admin.bitacora.index') }}"
                    class="inline-flex h-10 items-center rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                >
                    Limpiar filtros
                </a>
                <button
                    type="submit"
                    class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                >
                    Aplicar filtros
                </button>
            </div>
        </form>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_3px_11px_rgba(5,15,36,0.05)]">
            <header class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                <h2 class="text-sm font-bold text-slate-900">Registro de actividades</h2>
                <span class="text-xs text-slate-500">
                    {{ number_format($registros->total(), 0, ',', '.') }} eventos encontrados
                </span>
            </header>
            <div class="overflow-x-auto px-3">
                <table class="w-full min-w-[800px] border-separate border-spacing-y-1 text-left text-xs">
                    <thead class="bg-slate-100 text-[11px] font-semibold text-slate-500">
                        <tr>
                            <th class="rounded-l-lg px-3 py-3">Fecha y responsable</th>
                            <th class="px-3 py-3">Módulo</th>
                            <th class="px-3 py-3">Acción</th>
                            <th class="px-3 py-3">Detalle</th>
                            <th class="px-3 py-3">Origen</th>
                            <th class="rounded-r-lg px-3 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $registro)
                            @php
                                $usuarioEtiqueta = app(\App\Services\Administrador\BitacoraService::class)
                                    ->usuarioEtiqueta($registro);
                            @endphp
                            <tr class="border-b border-slate-100 text-slate-700">
                                <td class="px-3 py-2">
                                    <div class="font-semibold text-slate-900">
                                        {{ app(\App\Services\Administrador\BitacoraService::class)->fechaLocal($registro->fecha_hora) }}
                                    </div>
                                    <div class="mt-1 text-[10px] text-slate-500">{{ $usuarioEtiqueta }}</div>
                                </td>
                                <td class="px-3 py-2">{{ $etiqueta($registro->modulo) }}</td>
                                <td class="px-3 py-2">{{ $etiqueta($registro->accion) }}</td>
                                <td class="max-w-[260px] truncate px-3 py-2 text-slate-500">
                                    {{ $registro->detalle ?: '—' }}
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex min-w-[78px] justify-center rounded-full bg-blue-50 px-3 py-1 text-[10px] font-semibold text-blue-700">
                                        {{ $registro->id_usuario !== null ? 'Usuario' : ($usuarioEtiqueta === 'Sistema' ? 'Sistema' : 'No identificado') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <a
                                        href="{{ route('admin.bitacora.index', [...request()->query(), 'registro' => $registro->id]) }}"
                                        class="inline-flex min-h-8 items-center justify-center rounded-md border border-slate-300 px-3 text-[10px] font-semibold text-blue-700 hover:bg-blue-50"
                                    >
                                        Ver detalle
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">
                                    No se encontraron registros para los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-xs text-slate-500">
                <span>
                    @if ($registros->total() > 0)
                        Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }}
                        de {{ number_format($registros->total(), 0, ',', '.') }} eventos
                    @else
                        Mostrando 0 eventos
                    @endif
                </span>
                <div class="flex items-center gap-2">
                    <span>Por página</span>
                    <span class="rounded-md border border-slate-300 px-3 py-2">10</span>
                    {{ $registros->links('administrador.bitacora.pagination') }}
                </div>
            </footer>
        </section>

        @if ($registroNoDisponible)
            <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                El registro solicitado ya no está disponible. Puedes continuar consultando el listado.
            </div>
        @endif

        @if ($registroDetalle)
            <div
                class="fixed inset-0 z-50 flex justify-end bg-slate-950/40"
                role="dialog"
                aria-modal="true"
                aria-labelledby="detalle-bitacora-titulo"
            >
                <a
                    href="{{ route('admin.bitacora.index', request()->except('registro')) }}"
                    class="absolute inset-0"
                    aria-label="Cerrar detalle"
                ></a>
                <aside class="relative h-full w-full max-w-[480px] overflow-y-auto bg-white p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Detalle de actividad</p>
                            <h2 id="detalle-bitacora-titulo" class="mt-2 text-xl font-bold text-slate-900">
                                {{ $etiqueta($registroDetalle->accion) }}
                            </h2>
                        </div>
                        <a
                            href="{{ route('admin.bitacora.index', request()->except('registro')) }}"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600"
                        >
                            Cerrar
                        </a>
                    </div>
                    <dl class="mt-6 divide-y divide-slate-100 text-sm">
                        <div class="grid grid-cols-[130px_1fr] gap-3 py-3">
                            <dt class="text-slate-500">Fecha del evento</dt>
                            <dd class="font-medium text-slate-900">{{ $registroDetalle->fecha_etiqueta }}</dd>
                        </div>
                        <div class="grid grid-cols-[130px_1fr] gap-3 py-3">
                            <dt class="text-slate-500">Responsable</dt>
                            <dd class="font-medium text-slate-900">{{ $registroDetalle->usuario_etiqueta }}</dd>
                        </div>
                        <div class="grid grid-cols-[130px_1fr] gap-3 py-3">
                            <dt class="text-slate-500">Módulo</dt>
                            <dd class="font-medium text-slate-900">{{ $etiqueta($registroDetalle->modulo) }}</dd>
                        </div>
                        <div class="grid grid-cols-[130px_1fr] gap-3 py-3">
                            <dt class="text-slate-500">Acción</dt>
                            <dd class="font-medium text-slate-900">{{ $etiqueta($registroDetalle->accion) }}</dd>
                        </div>
                        <div class="grid grid-cols-[130px_1fr] gap-3 py-3">
                            <dt class="text-slate-500">Detalle</dt>
                            <dd class="whitespace-pre-line font-medium text-slate-900">{{ $registroDetalle->detalle ?: '—' }}</dd>
                        </div>
                    </dl>

                    @if ($registroDetalle->id_movimiento_stock)
                        @if ($registroDetalle->movimiento_id)
                            <section class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                <h3 class="text-sm font-bold text-slate-900">Movimiento de inventario</h3>
                                <dl class="mt-3 space-y-3 text-sm">
                                    <div>
                                        <dt class="text-xs text-slate-500">Producto o variante</dt>
                                        <dd class="font-medium text-slate-900">
                                            {{ $registroDetalle->producto ?: 'Producto no disponible' }}
                                            @if ($registroDetalle->variante)
                                                · {{ $registroDetalle->variante }}
                                            @endif
                                            @if ($registroDetalle->codigo_variante)
                                                <span class="text-slate-500">({{ $registroDetalle->codigo_variante }})</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <dt class="text-xs text-slate-500">Cantidad</dt>
                                            <dd class="font-semibold text-slate-900">
                                                {{ $registroDetalle->movimiento_cantidad > 0 ? '+' : '' }}{{ $registroDetalle->movimiento_cantidad }}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-slate-500">Motivo</dt>
                                            <dd class="font-medium text-slate-900">{{ $etiqueta($registroDetalle->movimiento_motivo) }}</dd>
                                        </div>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-500">Responsable del movimiento</dt>
                                        <dd class="font-medium text-slate-900">{{ $registroDetalle->responsable_etiqueta }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-500">Fecha del movimiento</dt>
                                        <dd class="font-medium text-slate-900">{{ $registroDetalle->movimiento_fecha_etiqueta }}</dd>
                                    </div>
                                </dl>
                            </section>
                        @else
                            <p role="status" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                                El movimiento de inventario relacionado ya no está disponible.
                            </p>
                        @endif
                    @endif
                </aside>
            </div>
        @endif
    </section>
@endsection
