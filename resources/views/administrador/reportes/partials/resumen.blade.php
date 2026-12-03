@php
    $cards = [
        ['Ingresos cobrados', 'Bs '.number_format($resumen['total'], 2, ',', '.'), 'Del período seleccionado', 'text-blue-600'],
        ['Venta original web', 'Bs '.number_format($resumen['web'], 2, ',', '.'), 'Compras vigentes confirmadas', 'text-emerald-600'],
        ['Venta original POS', 'Bs '.number_format($resumen['pos'], 2, ',', '.'), 'Compras vigentes confirmadas', 'text-blue-600'],
        ['Reservas canceladas', $resumen['canceladas'], 'Por vencimiento comercial', 'text-amber-700'],
    ];
    $maxCanal = max(1, $canales['Web']['importe'], $canales['POS']['importe']);
    $maxMetodo = max(1, $metodos->max('importe'));
@endphp

<div class="reportes-kpis mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($cards as [$titulo, $valor, $pie, $color])
        <article class="reportes-kpi">
            <h2>{{ $titulo }}</h2>
            <p class="reportes-kpi-valor">{{ $valor }}</p>
            <p class="{{ $color }}">{{ $pie }}</p>
        </article>
    @endforeach
</div>

<div class="reportes-graficos mb-4 grid gap-4 xl:grid-cols-[1fr_1.03fr]">
    <section class="reportes-card min-h-[330px]" aria-labelledby="ingresos-canal-titulo">
        <h2 id="ingresos-canal-titulo" class="reportes-card-titulo">Ingresos cobrados por canal</h2>
        <p class="mb-4 text-[11px] text-slate-500">Pagos confirmados dentro del período</p>
        <div class="reportes-barras-canal">
            @foreach ($canales as $canal => $datos)
                <div class="reportes-barra-canal">
                    <div
                        class="reportes-barra-canal-valor {{ $canal === 'Web' ? 'bg-emerald-600' : 'bg-blue-600' }}"
                        style="height: {{ max(3, (int) round($datos['importe'] / $maxCanal * 152)) }}px"
                        role="img"
                        aria-label="{{ $canal }}: Bs {{ number_format($datos['importe'], 2, ',', '.') }}"
                    ></div>
                    <strong>Bs {{ number_format($datos['importe'], 2, ',', '.') }}</strong>
                    <span>{{ $canal }} · {{ $datos['pagos'] }} pagos</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="reportes-card min-h-[330px]" aria-labelledby="ingresos-metodo-titulo">
        <h2 id="ingresos-metodo-titulo" class="reportes-card-titulo">Cobros por método de pago</h2>
        <div class="mt-8 space-y-7">
            @foreach ($metodos as $metodo)
                <div class="reportes-barra-fila">
                    <span>{{ $metodo['nombre'] }}</span>
                    <div class="reportes-barra-pista">
                        <div
                            class="reportes-barra-relleno {{ $loop->first ? 'bg-emerald-600' : ($loop->last ? 'bg-teal-500' : 'bg-blue-600') }}"
                            style="width: {{ $metodo['porcentaje'] }}%"
                        ></div>
                    </div>
                    <strong>Bs {{ number_format($metodo['importe'], 2, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
        <p class="mt-9 border-t border-slate-200 pt-3 text-[11px] font-semibold text-slate-500">
            Total cobrado: Bs {{ number_format($resumen['total'], 2, ',', '.') }}
        </p>
    </section>
</div>

<div class="reportes-graficos grid gap-4 xl:grid-cols-2">
    <section class="reportes-card" aria-labelledby="consolidado-canal-titulo">
        <h2 id="consolidado-canal-titulo" class="reportes-card-titulo mb-4">Consolidado por canal</h2>
        <div class="reportes-table-wrap">
            <table class="reportes-table">
                <thead><tr><th>Canal</th><th class="text-right">Ventas vigentes</th><th class="text-right">Monto cobrado</th></tr></thead>
                <tbody>
                    @foreach ($canales as $canal => $datos)
                        <tr>
                            <td>{{ $canal }}</td>
                            <td class="text-right">{{ $datos['cantidad'] }}</td>
                            <td class="text-right">Bs {{ number_format($datos['importe'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Ventas vigentes · cobros confirmados</td>
                        <td class="text-right">{{ $canales['Web']['cantidad'] + $canales['POS']['cantidad'] }}</td>
                        <td class="text-right">Bs {{ number_format($canales['Web']['importe'] + $canales['POS']['importe'], 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="mt-3 text-[11px] text-slate-500">
            Los cobros incluyen anticipos no reembolsables de reservas canceladas y cobros adicionales por cambios.
            El importe original de compras vigentes se muestra por separado arriba.
        </p>
    </section>
    <section class="reportes-card" aria-labelledby="detalle-metodo-titulo">
        <h2 id="detalle-metodo-titulo" class="reportes-card-titulo mb-4">Detalle de ingresos por método</h2>
        <div class="reportes-table-wrap">
            <table class="reportes-table">
                <thead><tr><th>Método</th><th class="text-right">Monto cobrado</th><th class="text-right">Participación</th></tr></thead>
                <tbody>
                    @foreach ($metodos as $metodo)
                        <tr>
                            <td>{{ $metodo['nombre'] }}</td>
                            <td class="text-right">Bs {{ number_format($metodo['importe'], 2, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($metodo['porcentaje'], 1, ',', '.') }} %</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><td>Total cobrado</td><td class="text-right">Bs {{ number_format($resumen['total'], 2, ',', '.') }}</td><td class="text-right">100 %</td></tr></tfoot>
            </table>
        </div>
    </section>
</div>
