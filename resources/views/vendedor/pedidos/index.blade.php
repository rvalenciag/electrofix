@extends('layouts.panel')

@section('title', 'Pedidos web')
@section('panel_heading', 'Pedidos web')

@section('content')
    @php
        $filtroActual = request('filtro', 'todos');
        $filtros = ['todos' => 'Todos', 'compras' => 'Compras', 'reservas' => 'Reservas', 'saldo' => 'Con saldo', 'por_entregar' => 'Por entregar'];
        $tarjetas = [
            ['Pedidos por preparar', $indicadores->preparar, 'Requieren gestión', 'preparar.svg'],
            ['Listos para retiro', $indicadores->listos, 'Esperando al cliente', 'listo.svg'],
            ['Reservas pendientes', $indicadores->reservas, 'Saldo por completar', 'reservas.svg'],
            ['Envíos despachados', $indicadores->envios, 'Total despachados', 'envios.svg'],
        ];
    @endphp
    <section class="w-full pt-5" data-gestion-pedidos-listado>
        <h2 class="sr-only">Pedidos web</h2>
        <div class="grid gap-[18px] sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($tarjetas as [$titulo, $cantidad, $descripcion, $icono])
                <article class="relative h-[116px] rounded-[13px] border border-slate-300 bg-white p-4 shadow-[0_4px_14px_rgba(15,23,42,0.09)]">
                    <img src="{{ asset('images/pedidos-web/'.$icono) }}" alt="" class="absolute right-4 top-4">
                    <h3 class="text-xs font-medium text-slate-500">{{ $titulo }}</h3>
                    <p class="mt-2 text-[27px] font-bold leading-8 text-slate-900">{{ $cantidad }}</p>
                    <p class="mt-2 text-[11px] font-medium text-blue-600">{{ $descripcion }}</p>
                </article>
            @endforeach
        </div>

        <form
            method="GET"
            action="{{ route('vendedor.pedidos.index') }}"
            class="mt-[29px] grid gap-4 md:grid-cols-[minmax(0,1fr)_214px_269px]"
            data-gestion-pedidos-form
        >
            <input type="hidden" name="filtro" value="{{ $filtroActual }}">
            <div class="relative">
                <label class="sr-only" for="buscar-pedido-web">Buscar pedido o cliente</label>
                <img src="{{ asset('images/pedidos-web/buscar.svg') }}" alt="" class="absolute left-3 top-3">
                <input
                    id="buscar-pedido-web"
                    name="buscar"
                    type="search"
                    value="{{ request('buscar') }}"
                    placeholder="Buscar por número de pedido o cliente..."
                    class="h-[45px] w-full rounded-[10px] border border-slate-300 bg-white pl-11 pr-4 text-xs text-slate-900 placeholder:text-slate-500 focus:border-blue-600 focus:outline-none"
                >
            </div>
            <label class="sr-only" for="estado-pedido-web">Filtrar por estado</label>
            <select id="estado-pedido-web" name="estado" class="h-[45px] rounded-[10px] border border-slate-300 bg-white px-4 text-xs font-medium">
                <option value="todos">Estado: Todos</option>
                @foreach ($estados as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="orden-pedido-web">Ordenar por fecha</label>
            <select id="orden-pedido-web" name="orden" class="h-[45px] rounded-[10px] border border-slate-300 bg-white px-4 text-xs font-medium">
                <option value="recientes" @selected(request('orden', 'recientes') === 'recientes')>Fecha: Recientes</option>
                <option value="antiguos" @selected(request('orden') === 'antiguos')>Fecha: Antiguos</option>
            </select>
            <button type="submit" class="rounded-[9px] bg-blue-600 px-5 py-3 text-xs font-semibold text-white" data-gestion-pedidos-submit>Buscar</button>
        </form>
        <p class="sr-only" role="status" aria-live="polite" data-gestion-pedidos-status></p>
        <div class="mt-[19px] flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap gap-[10px]" aria-label="Filtros rápidos de pedidos">
                @foreach ($filtros as $valor => $etiqueta)
                    <a
                        href="{{ route('vendedor.pedidos.index', array_merge(request()->except('page'), ['filtro' => $valor])) }}"
                        data-gestion-pedidos-filtro="{{ $valor }}"
                        @if ($filtroActual === $valor) aria-current="page" @endif
                        @class([
                            'rounded-[9px] border px-5 py-[10px] text-xs font-semibold',
                            'border-blue-600 bg-blue-600 text-white' => $filtroActual === $valor,
                            'border-slate-300 bg-white text-slate-500 hover:bg-slate-50' => $filtroActual !== $valor,
                        ])
                    >{{ $etiqueta }}</a>
                @endforeach
            </nav>
            <p class="text-[11px] font-medium text-slate-500">Mostrando {{ $compras->total() }} pedidos</p>
        </div>

        <div class="mt-5 overflow-x-auto rounded-[13px] border border-slate-300 bg-white shadow-[0_4px_14px_rgba(15,23,42,0.09)]">
            <table class="w-full min-w-[900px] table-fixed text-left">
                <thead class="h-[53px] bg-slate-100 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="w-[21%] px-[18px]">Pedido / Cliente</th>
                        <th class="w-[11%] px-2">Tipo</th>
                        <th class="w-[19%] px-2">Importe y pago</th>
                        <th class="w-[16%] px-2">Estado</th>
                        <th class="w-[18%] px-2">Entrega</th>
                        <th class="w-[15%] px-2">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($compras as $compra)
                        @php
                            $saldo = max(0, (float) $compra->total - (float) $compra->monto_confirmado);
                            $nombreCliente = $compra->cliente ? trim($compra->cliente->nombres.' '.$compra->cliente->apellidos) : 'Cliente registrado';
                            $color = match ($compra->estado) {
                                'PENDIENTE', 'PENDIENTE_PAGO' => 'bg-amber-50 text-amber-700',
                                'EN_PREPARACION' => 'bg-blue-50 text-blue-600',
                                'LISTO_PARA_RETIRO', 'ENTREGADO' => 'bg-emerald-50 text-emerald-700',
                                'CANCELADO' => 'bg-red-50 text-red-700',
                                default => 'bg-slate-50 text-slate-500',
                            };
                        @endphp
                        <tr class="h-[74px] border-t border-slate-200 even:bg-slate-50">
                            <td class="px-[18px] py-3">
                                <p class="text-[13px] font-semibold text-slate-900">{{ $compra->codigo_compra ?: 'PED-'.$compra->id }}</p>
                                <p class="mt-2 text-[11px] text-slate-500">{{ $nombreCliente }} · {{ $compra->fecha_hora?->format('d/m') }}</p>
                            </td>
                            <td class="px-2"><span class="rounded-full bg-slate-50 px-4 py-2 text-[11px] font-semibold text-slate-500">{{ (float) $compra->anticipo > 0 ? 'Reserva' : 'Compra' }}</span></td>
                            <td class="px-2">
                                <p class="text-sm font-semibold text-slate-900">Bs {{ number_format((float) $compra->total, 2, ',', '.') }}</p>
                                <p class="mt-2 text-[11px] font-medium {{ $saldo > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    @if ($compra->tiene_pago_pendiente) QR pendiente
                                    @elseif ($saldo > 0) Saldo: Bs {{ number_format($saldo, 2, ',', '.') }}
                                    @else Pagado completamente
                                    @endif
                                </p>
                            </td>
                            <td class="px-2"><span class="inline-block rounded-full px-4 py-1.5 text-center text-[11px] font-semibold {{ $color }}">{{ $estados[$compra->estado] ?? $compra->estado }}</span></td>
                            <td class="px-2 text-xs font-medium text-slate-500">{{ $compra->modalidad_entrega === 'ENVIO' ? 'Envío solicitado' : 'Retiro en tienda' }}</td>
                            <td class="px-2"><a href="{{ route('vendedor.pedidos.show', $compra->id) }}" class="inline-block rounded-[8px] bg-blue-50 px-4 py-3 text-xs font-semibold text-blue-600 hover:bg-blue-100">Ver detalle &nbsp; →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No se encontraron pedidos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5" data-gestion-pedidos-paginacion>
            {{ $compras->links('pagination.electrofix', ['nombreElementos' => 'pedidos']) }}
        </div>
    </section>
@endsection
