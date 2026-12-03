@php
    $cards = [
        ['Ingresos cobrados', 'Bs '.number_format($resumen['total'], 2, ',', '.'), 'Período seleccionado'],
        ['Venta original web', 'Bs '.number_format($resumen['web'], 2, ',', '.'), $resumen['ventas_web'].' ventas vigentes'],
        ['Venta original POS', 'Bs '.number_format($resumen['pos'], 2, ',', '.'), $resumen['ventas_pos'].' ventas vigentes'],
        ['Transacciones', $resumen['transacciones'], $resumen['cantidad_ventas'].' compras · total original Bs '.number_format($resumen['venta_original'], 2, ',', '.') ],
    ];
    $maxSemana = max(1, $ingresosSemana->max('importe'));
    $maxMetodo = max(1, $metodos->max('importe'));
@endphp

<div class="reportes-kpis mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($cards as [$titulo, $valor, $pie])
        <article class="reportes-kpi">
            <h2>{{ $titulo }}</h2>
            <p class="reportes-kpi-valor">{{ $valor }}</p>
            <p class="text-blue-600">{{ $pie }}</p>
        </article>
    @endforeach
</div>

<div class="reportes-graficos mb-4 grid gap-4 xl:grid-cols-[1fr_1.03fr]">
    <section class="reportes-card min-h-[346px]" aria-labelledby="ingresos-semana-titulo">
        <h2 id="ingresos-semana-titulo" class="reportes-card-titulo">Ingresos por semana</h2>
        <p class="mb-5 text-[11px] text-slate-500">Suma de pagos confirmados web, POS y cambios; ventas originales se identifican arriba.</p>
        <div class="space-y-5">
            @forelse ($ingresosSemana as $semana)
                <div class="reportes-barra-fila">
                    <span>{{ $semana['etiqueta'] }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-blue-600" style="width: {{ (int) round($semana['importe'] / $maxSemana * 100) }}%"></div>
                    </div>
                    <strong>Bs {{ number_format($semana['importe'], 2, ',', '.') }}</strong>
                </div>
            @empty
                <p class="reportes-vacio">No hay ingresos confirmados para el período seleccionado.</p>
            @endforelse
        </div>
    </section>
    <section class="reportes-card min-h-[346px]" aria-labelledby="cobros-metodo-titulo">
        <h2 id="cobros-metodo-titulo" class="reportes-card-titulo">Cobros por método de pago</h2>
        <div class="mt-8 space-y-7">
            @foreach ($metodos as $metodo)
                <div class="reportes-barra-fila">
                    <span>{{ $metodo['nombre'] }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-emerald-600" style="width: {{ (int) round($metodo['importe'] / $maxMetodo * 100) }}%"></div>
                    </div>
                    <strong>Bs {{ number_format($metodo['importe'], 2, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
    </section>
</div>

<section class="reportes-card" aria-labelledby="cobros-confirmados-titulo">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h2 id="cobros-confirmados-titulo" class="reportes-card-titulo">Detalle de cobros confirmados</h2>
        <form method="GET" action="{{ route('admin.reportes.index') }}" class="reportes-buscar">
            <input type="hidden" name="vista" value="ventas">
            <input type="hidden" name="periodo" value="{{ $filtros['periodo'] }}">
            <input type="hidden" name="desde" value="{{ $filtros['desde'] }}">
            <input type="hidden" name="hasta" value="{{ $filtros['hasta'] }}">
            <label class="sr-only" for="buscar-cobro">Buscar por pedido, pago o cliente</label>
            <input id="buscar-cobro" type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Buscar por pedido, pago o cliente...">
            <button type="submit" class="sr-only">Buscar</button>
        </form>
    </div>
    <div class="reportes-table-wrap">
        <table class="reportes-table">
            <thead><tr><th>Fecha</th><th>Pago</th><th>Pedido</th><th>Canal</th><th>Concepto</th><th>Método</th><th>Cliente</th><th class="text-right">Importe</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse ($cobros as $pago)
                    <tr>
                        <td>{{ \Carbon\CarbonImmutable::parse($pago->fecha_hora_confirmacion)->setTimezone('America/La_Paz')->format('d/m H:i') }}</td>
                        <td>PAG-{{ str_pad((string) $pago->id, 6, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $pago->codigo_pedido }}</td>
                        <td>{{ $pago->id_vendedor === null ? 'Web' : 'POS' }}</td>
                        <td>{{ $pago->id_cambio_producto === null ? 'Compra' : 'Cambio' }}</td>
                        <td>{{ $pago->metodo_pago === 'QR' ? ($pago->id_vendedor === null ? 'QR web' : 'QR presencial') : 'Efectivo' }}</td>
                        <td>{{ trim(($pago->nombres ?? '').' '.($pago->apellidos ?? '')) ?: 'Sin asociar' }}</td>
                        <td class="text-right font-semibold">Bs {{ number_format((float) $pago->monto, 2, ',', '.') }}</td>
                        <td><span class="reportes-badge reportes-badge-verde">Confirmado</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="reportes-vacio">No hay cobros confirmados para el período seleccionado.</td></tr>
                @endforelse
            </tbody>
            @if ($cobros->count() > 0)
                <tfoot>
                    <tr>
                        <td colspan="7">Subtotal de {{ $cobros->count() }} cobros mostrados</td>
                        <td class="text-right">Bs {{ number_format((float) $cobros->getCollection()->sum('monto'), 2, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    {{ $cobros->links('pagination.electrofix', ['nombreElementos' => 'cobros']) }}
</section>
