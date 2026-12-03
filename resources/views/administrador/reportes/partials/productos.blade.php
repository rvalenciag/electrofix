@php
    $cards = [
        ['Unidades vendidas', $resumen['unidades'], 'Ventas confirmadas durante el período'],
        ['Variantes vendidas', $resumen['articulos'], 'Con al menos una unidad vendida'],
        ['Sin ventas', $resumen['sin_ventas'], 'Variantes activas sin ventas'],
        ['Más vendido', $resumen['mas_vendido']?->producto ?? '—', ($resumen['mas_vendido']?->unidades_vendidas ?? 0).' unidades vendidas'],
    ];
    $maxTop = max(1, $masVendidos->max('unidades_vendidas'));
    $maxLow = max(1, $menosVendidos->max('unidades_vendidas'));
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
    <section class="reportes-card min-h-[346px]" aria-labelledby="mas-vendidos-titulo">
        <h2 id="mas-vendidos-titulo" class="reportes-card-titulo">Artículos más vendidos</h2>
        <p class="mb-5 text-[11px] text-slate-500">Variantes ordenadas por unidades vendidas</p>
        <div class="space-y-5">
            @forelse ($masVendidos as $producto)
                <div class="reportes-barra-fila">
                    <span>{{ $producto->producto }} · {{ $producto->variante }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-blue-600" style="width: {{ (int) round($producto->unidades_vendidas / $maxTop * 100) }}%"></div>
                    </div>
                    <strong>{{ $producto->unidades_vendidas }}</strong>
                </div>
            @empty
                <p class="reportes-vacio">No hay variantes vendidas en el período seleccionado.</p>
            @endforelse
        </div>
    </section>
    <section class="reportes-card min-h-[346px]" aria-labelledby="menos-vendidos-titulo">
        <h2 id="menos-vendidos-titulo" class="reportes-card-titulo">Menos vendidos</h2>
        <p class="mb-5 text-[11px] text-slate-500">Variantes con ventas y menor cantidad vendida; sin umbrales</p>
        <div class="space-y-5">
            @forelse ($menosVendidos as $producto)
                <div class="reportes-barra-fila">
                    <span>{{ $producto->producto }} · {{ $producto->variante }}</span>
                    <div class="reportes-barra-pista">
                        <div class="reportes-barra-relleno bg-amber-700" style="width: {{ (int) round($producto->unidades_vendidas / $maxLow * 100) }}%"></div>
                    </div>
                    <strong>{{ $producto->unidades_vendidas }}</strong>
                </div>
            @empty
                <p class="reportes-vacio">No hay variantes vendidas en el período seleccionado.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="reportes-card" aria-labelledby="rendimiento-productos-titulo">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="rendimiento-productos-titulo" class="reportes-card-titulo">Rendimiento de productos del período</h2>
            <p class="mt-1 text-[11px] text-slate-500">Las unidades reservadas se muestran separadas y no se suman como ventas.</p>
        </div>
        <form method="GET" action="{{ route('admin.reportes.index') }}" class="reportes-buscar">
            <input type="hidden" name="vista" value="productos">
            <input type="hidden" name="periodo" value="{{ $filtros['periodo'] }}">
            <input type="hidden" name="desde" value="{{ $filtros['desde'] }}">
            <input type="hidden" name="hasta" value="{{ $filtros['hasta'] }}">
            <label class="sr-only" for="buscar-producto">Buscar artículo, variante o código</label>
            <input id="buscar-producto" type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Buscar artículo, variante o código...">
            <button type="submit" class="sr-only">Buscar</button>
        </form>
    </div>
    <div class="reportes-table-wrap">
        <table class="reportes-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto / variante</th>
                    <th>Categoría</th>
                    <th>Calidad</th>
                    <th class="text-right">Vendidas</th>
                    <th class="text-right">Reservadas*</th>
                    <th class="text-right">Importe original vendido</th>
                    <th class="text-right">Stock</th>
                    <th>Rotación</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($productos as $producto)
                    <tr>
                        <td>{{ $producto->codigo }}</td>
                        <td>{{ $producto->producto }} · {{ $producto->variante }}</td>
                        <td>{{ $producto->categoria }}</td>
                        <td>{{ $producto->calidad ?: '—' }}</td>
                        <td class="text-right font-semibold">{{ $producto->unidades_vendidas }}</td>
                        <td class="text-right">{{ $producto->unidades_reservadas }}</td>
                        <td class="text-right">Bs {{ number_format($producto->ingresos, 2, ',', '.') }}</td>
                        <td class="text-right">{{ $producto->stock }}</td>
                        <td>
                            @if ($producto->unidades_vendidas > 0)
                                Con ventas
                            @elseif ($producto->estado_variante === 'ACTIVO' && $producto->estado_producto === 'ACTIVO')
                                Sin ventas
                            @else
                                Sin ventas · inactivo
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="reportes-vacio">No hay variantes activas que mostrar.</td></tr>
                @endforelse
            </tbody>
            @if ($productos->count() > 0)
                <tfoot>
                    <tr>
                        <td colspan="4">Subtotal de {{ $productos->count() }} variantes mostradas</td>
                        <td class="text-right">{{ $productos->getCollection()->sum('unidades_vendidas') }}</td>
                        <td class="text-right">{{ $productos->getCollection()->sum('unidades_reservadas') }}</td>
                        <td class="text-right">Bs {{ number_format((float) $productos->getCollection()->sum('ingresos'), 2, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    <p class="mt-3 text-[11px] text-slate-500">
        *Unidades de movimientos iniciales de reserva en el período; no se suman a las ventas ni indican reservas vigentes.
    </p>
    {{ $productos->links('pagination.electrofix', ['nombreElementos' => 'variantes']) }}
</section>
