@php
    $cards = [
        ['Entradas', $resumen['entradas'].' uds.', 'Stock inicial y reposición'],
        ['Ventas', $resumen['ventas'].' uds.', 'Salidas físicas confirmadas'],
        ['Daños y mermas', $resumen['danos'].' uds.', 'Unidades no disponibles'],
        ['Ajustes', $resumen['ajustes'].' uds.', '+'.$resumen['ajustes_positivos'].' / −'.$resumen['ajustes_negativos'].' uds.'],
    ];
    $maxMov = max(1, collect($movimientosPrincipales)->max('cantidad'));
    $maxDano = max(1, $danosPorCategoria->max('cantidad'));
@endphp

<div class="reportes-kpis mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($cards as [$titulo, $valor, $pie])
        <article class="reportes-kpi">
            <h2>{{ $titulo }}</h2>
            <p class="reportes-kpi-valor">{{ $valor }}</p>
            <p class="text-emerald-600">{{ $pie }}</p>
        </article>
    @endforeach
</div>

<div class="reportes-graficos mb-4 grid gap-4 xl:grid-cols-2">
    <section class="reportes-card min-h-[346px]" aria-labelledby="movimientos-principales-titulo">
        <h2 id="movimientos-principales-titulo" class="reportes-card-titulo">Movimientos principales</h2>
        <p class="mb-6 text-[11px] text-slate-500">Unidades por tipo; no suma disponibilidad como salida física</p>
        <div class="space-y-5">
            @foreach ($movimientosPrincipales as $movimiento)
                <div class="reportes-barra-fila">
                    <span>{{ $movimiento['nombre'] }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-blue-600" style="width: {{ (int) round($movimiento['cantidad'] / $maxMov * 100) }}%"></div>
                    </div>
                    <strong>{{ $movimiento['cantidad'] }}</strong>
                </div>
            @endforeach
        </div>
        <p class="mt-7 border-t border-slate-200 pt-3 text-[11px] text-slate-500">
            Disponibilidad comercial: {{ $resumen['disponibilidad'] }} unidades entre reservas y liberaciones.
        </p>
    </section>
    <section class="reportes-card min-h-[346px]" aria-labelledby="danos-categoria-titulo">
        <h2 id="danos-categoria-titulo" class="reportes-card-titulo">Artículos con daños o mermas</h2>
        <p class="mb-6 text-[11px] text-slate-500">Unidades dañadas agrupadas por categoría</p>
        <div class="space-y-5">
            @forelse ($danosPorCategoria as $categoria)
                <div class="reportes-barra-fila">
                    <span>{{ $categoria->nombre }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-amber-700" style="width: {{ (int) round($categoria->cantidad / $maxDano * 100) }}%"></div>
                    </div>
                    <strong>{{ $categoria->cantidad }}</strong>
                </div>
            @empty
                <p class="reportes-vacio">No hay daños o mermas para el período seleccionado.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="reportes-card" aria-labelledby="detalle-movimientos-titulo">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="detalle-movimientos-titulo" class="reportes-card-titulo">Detalle de movimientos de inventario</h2>
            <p class="mt-1 text-[11px] text-slate-500">Reservas y liberaciones cambian disponibilidad comercial, no son salidas físicas.</p>
        </div>
        <form method="GET" action="{{ route('admin.reportes.index') }}" class="reportes-buscar">
            <input type="hidden" name="vista" value="inventario">
            <input type="hidden" name="periodo" value="{{ $filtros['periodo'] }}">
            <input type="hidden" name="desde" value="{{ $filtros['desde'] }}">
            <input type="hidden" name="hasta" value="{{ $filtros['hasta'] }}">
            <label class="sr-only" for="buscar-movimiento">Buscar artículo, código o responsable</label>
            <input id="buscar-movimiento" type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Buscar artículo, código o responsable...">
            <button type="submit" class="sr-only">Buscar</button>
        </form>
    </div>
    <div class="reportes-table-wrap">
        <table class="reportes-table">
            <thead><tr><th>Fecha</th><th>Artículo / variante</th><th>Código</th><th>Movimiento</th><th>Clasificación</th><th class="text-right">Cantidad</th><th>Responsable</th><th>Referencia</th></tr></thead>
            <tbody>
                @forelse ($movimientos as $movimiento)
                    <tr>
                        <td>{{ \Carbon\CarbonImmutable::parse($movimiento->fecha_hora)->setTimezone('America/La_Paz')->format('d/m H:i') }}</td>
                        <td>{{ $movimiento->producto }} · {{ $movimiento->variante }}</td>
                        <td>{{ $movimiento->codigo }}</td>
                        <td>{{ $movimiento->etiqueta }}</td>
                        <td>{{ $movimiento->clasificacion }}</td>
                        <td class="text-right font-semibold">{{ $movimiento->cantidad > 0 ? '+' : '' }}{{ $movimiento->cantidad }}</td>
                        <td>{{ $movimiento->responsable }}</td>
                        <td>{{ $movimiento->referencia }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="reportes-vacio">No hay movimientos de inventario para el período seleccionado.</td></tr>
                @endforelse
            </tbody>
            @if ($movimientos->count() > 0)
                <tfoot>
                    <tr>
                        <td colspan="5">{{ $movimientos->count() }} movimientos mostrados</td>
                        <td colspan="3">
                            {{ $movimientos->getCollection()->filter(fn ($fila) => $fila->cantidad < 0)->count() }} salidas
                            ·
                            {{ $movimientos->getCollection()->filter(fn ($fila) => $fila->cantidad > 0)->count() }} entradas/retornos
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    {{ $movimientos->links('pagination.electrofix', ['nombreElementos' => 'movimientos']) }}
</section>
