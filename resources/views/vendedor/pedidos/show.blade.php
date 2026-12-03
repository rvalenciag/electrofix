@extends('layouts.panel')

@section('title', 'Detalle de pedido')
@section('panel_heading', 'Pedido '.($pedido->compra->codigo_compra ?: 'PED-'.$pedido->compra->id))

@section('content')
    @php
        $compra = $pedido->compra;
        $codigo = $compra->codigo_compra ?: 'PED-'.$compra->id;
        $reserva = (float) $compra->anticipo > 0;
        $nombreCliente = $compra->cliente ? trim($compra->cliente->nombres.' '.$compra->cliente->apellidos) : 'Cliente registrado';
        $puedeOperar = $compra->estado !== 'PENDIENTE_PAGO'
            && ($compra->estado !== 'CANCELADO' || (auth()->user()->rol === 'ADMINISTRADOR' && $pedido->qr_inicial_expirado));
        $hitos = [
            [$reserva ? 'Reserva confirmada' : 'Compra confirmada', ! in_array($compra->estado, ['PENDIENTE_PAGO', 'CANCELADO'], true)],
            [$reserva ? 'Anticipo recibido' : 'Pago confirmado', $pedido->pagado > 0],
            ['En preparación', in_array($compra->estado, ['EN_PREPARACION', 'LISTO_PARA_RETIRO', 'DESPACHADO', 'ENTREGADO'], true)],
            [$compra->modalidad_entrega === 'ENVIO' ? 'Despachado' : 'Listo para retiro', in_array($compra->estado, ['LISTO_PARA_RETIRO', 'DESPACHADO', 'ENTREGADO'], true)],
            ['Entregado', $compra->estado === 'ENTREGADO'],
        ];
        $caja = 'rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)]';
    @endphp
    <section class="w-full">
        <a href="{{ route('vendedor.pedidos.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">‹ &nbsp;Volver a Pedidos web</a>
        @if (session('estado'))
            <p class="mt-4 rounded-[9px] bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('estado') }}</p>
        @endif
        @if ($errors->any())
            <div class="mt-4 rounded-[9px] bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div class="mt-4 flex min-h-[74px] flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="sr-only">Detalle de pedido {{ $codigo }}</h2>
                <p class="text-[13px] text-slate-500">
                    {{ $reserva ? 'Reserva web' : 'Compra web' }} · {{ $compra->fecha_hora?->format('d/m/Y') }} ·
                    {{ $compra->modalidad_entrega === 'ENVIO' ? 'Envío solicitado' : 'Retiro en tienda' }}
                </p>
            </div>
            <div class="flex flex-col items-end gap-3">
                <span class="min-w-[132px] rounded-full bg-amber-50 px-4 py-1.5 text-center text-[11px] font-semibold text-amber-700">{{ $estados[$compra->estado] ?? $compra->estado }}</span>
                @if ($reserva && $pedido->saldo > 0 && $compra->fecha_hora_vencimiento && $compra->estado !== 'CANCELADO')
                    <p class="flex items-center gap-2 rounded-[8px] bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700">
                        <img src="{{ asset('images/pedidos-web/advertencia.svg') }}" alt="">
                        Vence: {{ $compra->fecha_hora_vencimiento->format('d/m/Y · H:i') }}
                    </p>
                @endif
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,686fr)_minmax(0,406fr)]">
            <section class="{{ $caja }} min-h-[369px]">
                <h3 class="flex items-center gap-3 text-[18px] font-bold text-slate-900">
                    <img src="{{ asset('images/pedidos-web/pedido.svg') }}" alt=""> Información del pedido
                </h3>
                <p class="mt-5 text-[13px] font-semibold text-slate-900">Cliente: {{ $nombreCliente }}</p>
                <p class="mt-2 text-xs text-slate-500">Teléfono: {{ $compra->cliente?->telefono ?: 'No registrado' }}</p>
                @if ($compra->datos_envio)
                    <p class="mt-2 text-xs text-slate-500">Dirección: {{ $compra->datos_envio }}</p>
                @endif
                <div class="mt-5 border-t border-slate-200 pt-4">
                    <h4 class="text-sm font-semibold text-slate-900">{{ $reserva ? 'Productos reservados' : 'Productos del pedido' }}</h4>
                    <div class="mt-3 divide-y divide-slate-200">
                        @foreach ($pedido->detalles as $detalle)
                            <article class="grid grid-cols-[69px_minmax(0,1fr)_auto] items-start gap-x-5 py-3">
                                <div class="flex h-[71px] w-[69px] shrink-0 items-center justify-center overflow-hidden rounded-[8px] bg-slate-50">
                                    @if ($detalle->imagen)
                                        <img src="{{ $detalle->imagen }}" alt="" class="h-full w-full object-contain">
                                    @else
                                        <span class="text-center text-[10px] text-slate-400">Sin imagen</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-semibold text-slate-900">{{ $detalle->producto }}</p>
                                    <p class="mt-2 text-[11px] text-slate-500">{{ $detalle->variante }} · {{ $detalle->cantidad }} {{ $detalle->cantidad === 1 ? 'unidad' : 'unidades' }}</p>
                                </div>
                                <p class="text-sm font-bold text-slate-900">Bs {{ number_format((float) $detalle->precio_unitario * $detalle->cantidad, 2, ',', '.') }}</p>
                                @foreach ($detalle->cambios as $cambio)
                                    @php
                                        $diferenciaCambio = max(
                                            0,
                                            (float) $cambio->precio_reemplazo - (float) $detalle->precio_unitario,
                                        );
                                    @endphp
                                    <div class="col-start-2 col-end-4 min-w-0">
                                        <details class="group mt-2">
                                            <summary class="flex cursor-pointer list-none flex-wrap items-center gap-2 rounded-md focus:outline-2 focus:outline-offset-2 focus:outline-blue-700 [&::-webkit-details-marker]:hidden">
                                                <span class="inline-flex min-h-[29px] items-center rounded-full bg-emerald-100 px-3 text-[11px] font-semibold text-emerald-800">
                                                    Cambiado
                                                    <span class="ml-1 transition-transform group-open:rotate-180" aria-hidden="true">⌄</span>
                                                </span>
                                                <span class="text-[11px] font-semibold text-blue-600 group-open:hidden">
                                                    Ver detalle del cambio
                                                </span>
                                                <span class="hidden text-[11px] font-semibold text-blue-600 group-open:inline">
                                                    Ocultar detalle
                                                </span>
                                            </summary>

                                            <div class="mt-2 flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white">
                                                    @if ($cambio->imagen)
                                                        <img
                                                            src="{{ $cambio->imagen }}"
                                                            alt=""
                                                            class="size-full object-contain"
                                                        >
                                                    @else
                                                        <span class="text-center text-[9px] text-slate-400">
                                                            Sin imagen
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="break-words text-[12px] font-semibold leading-5 text-slate-900">
                                                        {{ $cambio->producto }} — {{ $cambio->variante }}
                                                    </p>
                                                    <p class="mt-1 text-[10px] text-slate-500">
                                                        {{ $cambio->codigo }}
                                                    </p>
                                                    <p class="mt-1 text-[10px] font-medium text-blue-700">
                                                        Diferencia abonada:
                                                        Bs {{ number_format($diferenciaCambio, 2, ',', '.') }}
                                                    </p>
                                                </div>
                                                <p class="shrink-0 text-right text-xs font-bold text-slate-900">
                                                    Bs {{ number_format((float) $cambio->precio_reemplazo, 2, ',', '.') }}
                                                </p>
                                            </div>
                                        </details>
                                    </div>
                                @endforeach
                            </article>
                        @endforeach
                    </div>
                </div>
                @if ($pedido->unidades_liberadas > 0)
                    <p class="mt-3 text-xs text-amber-700">Unidades liberadas: {{ $pedido->unidades_liberadas }}</p>
                @endif
            </section>

            <section class="{{ $caja }} min-h-[369px]">
                <h3 class="border-b border-slate-200 pb-4 text-[17px] font-bold text-slate-900">Seguimiento del pedido</h3>
                <ol class="mt-5">
                    @foreach ($hitos as [$etiqueta, $completado])
                        <li class="relative flex min-h-[51px] items-start gap-4 text-[13px] {{ $completado ? 'font-semibold text-slate-900' : 'text-slate-500' }}">
                            @if (! $loop->last)<span class="absolute left-[10px] top-[25px] h-[23px] w-[2px] {{ $completado && $hitos[$loop->index + 1][1] ? 'bg-emerald-700' : 'bg-slate-300' }}"></span>@endif
                            <span class="flex size-[22px] shrink-0 items-center justify-center rounded-full border border-slate-300 {{ $completado ? 'bg-emerald-50' : 'bg-slate-50' }}">
                                @if ($completado)<img src="{{ asset('images/pedidos-web/completado.svg') }}" alt="Completado">@endif
                            </span>
                            <span class="pt-0.5">{{ $etiqueta }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="{{ $caja }} min-h-[192px]">
                <h3 class="flex items-center gap-3 text-[17px] font-bold text-slate-900"><img src="{{ asset('images/pedidos-web/cobro.svg') }}" alt=""> Resumen del pago</h3>
                <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                    @foreach ([[$reserva ? 'Total de la reserva' : 'Total de la compra', (float) $compra->total, false], ['Pago confirmado', $pedido->pagado, false], ['Saldo pendiente', $pedido->saldo, true]] as [$etiqueta, $monto, $saldo])
                        <div class="min-h-[87px] rounded-[9px] border border-slate-300 p-3 {{ $saldo ? 'bg-amber-50' : 'bg-slate-50' }}">
                            <dt class="text-xs font-medium text-slate-500">{{ $etiqueta }}</dt>
                            <dd class="mt-2 text-[22px] font-bold {{ $saldo ? 'text-amber-700' : 'text-slate-900' }}">Bs {{ number_format($monto, 2, ',', '.') }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @if ($puedeOperar)
                <section class="{{ $caja }} self-start">
                    <h3 class="text-[17px] font-bold text-slate-900">Acciones disponibles</h3>
                    <div class="mt-4 space-y-3">
                        @if ($compra->estado === 'PENDIENTE')
                            @include('vendedor.pedidos._operacion', ['operacion' => 'preparar', 'etiqueta' => 'Marcar en preparación'])
                        @endif
                        @if ($compra->estado === 'EN_PREPARACION' && $compra->modalidad_entrega === 'RETIRO')
                            @include('vendedor.pedidos._operacion', ['operacion' => 'listo', 'etiqueta' => 'Marcar listo para retiro'])
                        @endif
                        @if ($pedido->saldo > 0 && $reserva && $compra->estado !== 'CANCELADO')
                            <button type="button" data-abrir-dialogo="dialogo-pago-saldo" class="w-full rounded-[9px] border border-slate-300 bg-white px-4 py-3 text-[13px] font-semibold text-blue-600 hover:bg-blue-50">Registrar pago de saldo</button>
                            @include('vendedor.pedidos._pago-saldo')
                            <p class="text-[11px] text-slate-500">Entrega habilitada solo con pago completo.</p>
                        @endif
                        @if ($compra->estado === 'LISTO_PARA_RETIRO' && $compra->modalidad_entrega === 'RETIRO' && $pedido->saldo <= 0)
                            @include('vendedor.pedidos._operacion', ['operacion' => 'entregar', 'etiqueta' => 'Confirmar entrega'])
                        @endif
                        @if ($compra->modalidad_entrega === 'ENVIO' && in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION'], true) && $pedido->saldo <= 0)
                            @include('vendedor.pedidos._operacion', ['operacion' => 'despachar', 'etiqueta' => 'Registrar despacho'])
                        @endif
                        @if (auth()->user()->rol === 'ADMINISTRADOR' && $compra->estado === 'CANCELADO' && $pedido->qr_inicial_expirado)
                            <p class="rounded-[8px] bg-amber-50 p-3 text-xs text-amber-800">Confirma externamente el abono recibido antes de solicitar la reactivación.</p>
                            @include('vendedor.pedidos._operacion', ['operacion' => 'reactivar', 'etiqueta' => 'Confirmar pago y reactivar'])
                        @endif
                    </div>
                </section>
            @endif
            <section class="{{ $caja }} lg:col-span-2">
                <h3 class="text-base font-bold text-slate-900">Historial de gestión</h3>
                <ol class="mt-3 space-y-2">
                    @forelse ($pedido->historial as $evento)
                        <li class="text-xs text-slate-700">
                            <time class="mr-3 text-slate-500">{{ \Illuminate\Support\Carbon::parse($evento->fecha_hora)->format('d/m · H:i') }}</time>
                            {{ $evento->detalle ?: str_replace('_', ' ', $evento->accion) }}
                        </li>
                    @empty
                        <li class="text-xs text-slate-500">Aún no hay movimientos de gestión registrados.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </section>
@endsection
