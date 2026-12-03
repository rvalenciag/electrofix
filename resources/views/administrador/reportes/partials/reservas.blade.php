@php
    $cards = [
        ['Reservas realizadas', $resumen['realizadas'], 'Anticipo confirmado en el período'],
        ['Completadas', $resumen['completadas'], 'Pagadas al 100 %, sin exigir entrega'],
        ['Canceladas', $resumen['canceladas'], 'Por vencimiento comercial'],
        ['Tasa de finalización', number_format($resumen['finalizacion'], 1, ',', '.').' %', $resumen['completadas_cohorte'].' completadas de '.$resumen['realizadas'].' realizadas'],
    ];
    $maxEstado = max(1, collect($estadoReservas)->max('cantidad'));
    $maxCancelacion = max(1, $cancelacionesSemana->max('cantidad'));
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

<div class="reportes-graficos mb-4 grid gap-4 xl:grid-cols-2">
    <section class="reportes-card min-h-[346px]" aria-labelledby="estado-reservas-titulo">
        <h2 id="estado-reservas-titulo" class="reportes-card-titulo">Estado de las reservas</h2>
        <p class="mb-6 text-[11px] text-slate-500">Realizadas en el período; finalización calculada por cohorte</p>
        <div class="space-y-7">
            @foreach ($estadoReservas as $estado)
                <div class="reportes-barra-fila">
                    <span>{{ $estado['nombre'] }}</span>
                    <div class="reportes-barra-pista">
                        <div
                            class="reportes-barra-relleno {{ $estado['color'] === 'amber' ? 'bg-amber-700' : ($estado['color'] === 'green' ? 'bg-emerald-600' : 'bg-blue-600') }}"
                            style="width: {{ (int) round($estado['cantidad'] / $maxEstado * 100) }}%"
                        ></div>
                    </div>
                    <strong>{{ $estado['cantidad'] }}</strong>
                </div>
            @endforeach
        </div>
        <p class="mt-7 border-t border-slate-200 pt-3 text-[11px] text-slate-500">Activas ahora con plazo vigente: {{ $resumen['activas'] }}</p>
    </section>
    <section class="reportes-card min-h-[346px]" aria-labelledby="cancelaciones-semana-titulo">
        <h2 id="cancelaciones-semana-titulo" class="reportes-card-titulo">Cancelaciones por semana</h2>
        <p class="mb-6 text-[11px] text-slate-500">Reservas confirmadas vencidas; QR inicial expirado excluido</p>
        <div class="space-y-5">
            @forelse ($cancelacionesSemana as $semana)
                <div class="reportes-barra-fila">
                    <span>{{ $semana['etiqueta'] }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-amber-700" style="width: {{ (int) round($semana['cantidad'] / $maxCancelacion * 100) }}%"></div>
                    </div>
                    <strong>{{ $semana['cantidad'] }}</strong>
                </div>
            @empty
                <p class="reportes-vacio">No hay reservas canceladas por vencimiento en el período.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="reportes-card" aria-labelledby="detalle-reservas-titulo">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h2 id="detalle-reservas-titulo" class="reportes-card-titulo">Detalle de reservas del período</h2>
        <form method="GET" action="{{ route('admin.reportes.index') }}" class="reportes-buscar">
            <input type="hidden" name="vista" value="reservas">
            <input type="hidden" name="periodo" value="{{ $filtros['periodo'] }}">
            <input type="hidden" name="desde" value="{{ $filtros['desde'] }}">
            <input type="hidden" name="hasta" value="{{ $filtros['hasta'] }}">
            <label class="sr-only" for="buscar-reserva">Buscar pedido o cliente</label>
            <input id="buscar-reserva" type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Buscar pedido o cliente...">
            <button type="submit" class="sr-only">Buscar</button>
        </form>
    </div>
    <div class="reportes-table-wrap">
        <table class="reportes-table">
            <thead><tr><th>Pedido</th><th>Cliente</th><th>Realizada</th><th>Cancelación / vencimiento</th><th class="text-right">Total</th><th class="text-right">Anticipo</th><th class="text-right">Saldo</th><th>Vencimiento</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse ($reservas as $reserva)
                    <tr>
                        <td>{{ $reserva->codigo }}</td>
                        <td>{{ trim(($reserva->nombres ?? '').' '.($reserva->apellidos ?? '')) ?: 'Sin asociar' }}</td>
                        <td>{{ \Carbon\CarbonImmutable::parse($reserva->realizada_en)->setTimezone('America/La_Paz')->format('d/m/Y') }}</td>
                        <td>{{ $reserva->cancelada_en }}</td>
                        <td class="text-right">Bs {{ number_format((float) $reserva->total, 2, ',', '.') }}</td>
                        <td class="text-right">Bs {{ number_format((float) $reserva->total_confirmado, 2, ',', '.') }}</td>
                        <td class="text-right">Bs {{ number_format(max(0, (float) $reserva->total - (float) $reserva->total_confirmado), 2, ',', '.') }}</td>
                        <td>{{ $reserva->fecha_hora_vencimiento ? \Carbon\CarbonImmutable::parse($reserva->fecha_hora_vencimiento)->setTimezone('America/La_Paz')->format('d/m/Y') : '—' }}</td>
                        <td>
                            <span class="reportes-badge {{ $reserva->etiqueta_estado === 'Completada' ? 'reportes-badge-verde' : ($reserva->etiqueta_estado === 'Cancelada' ? 'reportes-badge-rojo' : 'reportes-badge-azul') }}">
                                {{ $reserva->etiqueta_estado }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="reportes-vacio">No hay reservas realizadas en el período seleccionado.</td></tr>
                @endforelse
            </tbody>
            @if ($reservas->count() > 0)
                <tfoot><tr><td colspan="7">{{ $reservas->count() }} reservas mostradas</td><td colspan="2">{{ $resumen['completadas'] }} completadas · {{ $resumen['canceladas'] }} canceladas</td></tr></tfoot>
            @endif
        </table>
    </div>
    {{ $reservas->links('pagination.electrofix', ['nombreElementos' => 'reservas']) }}
</section>
