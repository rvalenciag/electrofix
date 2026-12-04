@extends('layouts.tienda')

@section('title', 'Detalle del pedido')

@section('content')
    @php
        $compra = $pedido->compra;
        $pagoPendiente = $pedido->pago_pendiente;
        $reserva = (float) $compra->anticipo > 0;
        $cancelado = $compra->estado === 'CANCELADO';
        $pagoInicialExpirado = $cancelado && $pedido->pagado <= 0
            && $pedido->pagos->contains('estado', 'EXPIRADO');
        $puedeSolicitarEnvio = $compra->modalidad_entrega === 'RETIRO'
            && in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
            && $pedido->saldo <= 0;
        $puedePagarSaldo = $reserva
            && in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
            && $pedido->saldo > 0
            && (! $compra->fecha_hora_vencimiento || now()->lessThanOrEqualTo($compra->fecha_hora_vencimiento));
        $puedeConfirmarRecepcion = $compra->modalidad_entrega === 'ENVIO'
            && $compra->estado === 'DESPACHADO';
        $estados = [
            'PENDIENTE_PAGO' => 'Pendiente de pago',
            'PENDIENTE' => 'Pendiente',
            'EN_PREPARACION' => 'En preparación',
            'LISTO_PARA_RETIRO' => 'Listo para retiro',
            'DESPACHADO' => 'Despachado',
            'ENTREGADO' => 'Entregado',
            'CANCELADO' => 'Cancelado',
        ];
        $tipo = $compra->id_vendedor !== null ? 'Venta POS vinculada' : ($reserva ? 'Reserva web' : 'Compra web');
        $pasos = $cancelado
            ? [
                ['Pedido creado', true, false],
                [$pagoInicialExpirado ? 'QR inicial expirado' : 'Pedido cancelado', true, true],
            ]
            : [
                ['Pedido creado', true, false],
                [$reserva ? 'Anticipo recibido' : 'Pago confirmado', $pedido->pagado > 0, false],
                [
                    'En preparación',
                    in_array($compra->estado, ['EN_PREPARACION', 'LISTO_PARA_RETIRO', 'DESPACHADO', 'ENTREGADO'], true),
                    false,
                ],
                [
                    $compra->modalidad_entrega === 'ENVIO' ? 'Despachado' : 'Listo para retiro',
                    in_array($compra->estado, ['LISTO_PARA_RETIRO', 'DESPACHADO', 'ENTREGADO'], true),
                    false,
                ],
                ['Entregado', $compra->estado === 'ENTREGADO', false],
            ];
    @endphp
    <section class="mx-auto max-w-[1440px] px-5 pb-12 pt-6 sm:px-8 lg:px-[76px]">
        @if (session('estado'))
            <p class="mb-5 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="status">
                {{ session('estado') }}
            </p>
        @endif
        @if ($errors->any())
            <p class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                {{ $errors->first() }}
            </p>
        @endif
        <nav class="text-xs text-slate-500" aria-label="Ruta de navegación">
            Inicio&nbsp; / &nbsp;Mi cuenta&nbsp; / &nbsp;
            <a href="{{ route('tienda.pedidos.index') }}" class="hover:text-blue-700">Mis pedidos</a>
            &nbsp; / &nbsp;Detalle
        </nav>
        <header class="mt-5 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-[30px] font-bold leading-9 text-slate-900">Pedido {{ $compra->codigo_compra }}</h1>
                <p class="mt-3 text-sm text-slate-500">
                    {{ $tipo }} · {{ $compra->fecha_hora?->format('d/m/Y') }} ·
                    {{ $compra->modalidad_entrega === 'ENVIO' ? 'Envío solicitado' : 'Retiro en tienda' }}
                </p>
            </div>
            <span class="rounded-full bg-amber-50 px-4 py-1.5 text-xs font-semibold text-amber-700">
                {{ $estados[$compra->estado] ?? $compra->estado }}
            </span>
        </header>

        <div class="mt-7 grid items-start gap-6 lg:grid-cols-[minmax(0,1.82fr)_minmax(300px,1fr)]">
            <section class="rounded-[14px] border border-slate-200 bg-white p-6 shadow-[0_4px_13px_rgba(15,23,42,0.07)]">
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-4">
                    <h2 class="text-lg font-bold text-slate-900">Productos del pedido</h2>
                    <span class="rounded-full bg-blue-50 px-3 py-1.5 text-[11px] font-semibold text-blue-600">
                        {{ $pedido->detalles->sum('cantidad') }} productos
                    </span>
                </div>
                <div class="divide-y divide-slate-200">
                    @foreach ($pedido->detalles as $detalle)
                        <article class="grid grid-cols-[80px_minmax(0,1fr)_auto] items-start gap-x-4 gap-y-0 py-4 sm:grid-cols-[96px_minmax(0,1fr)_auto] sm:gap-x-5">
                            <div
                                class="
                                    flex size-20 shrink-0 items-center justify-center
                                    rounded-[9px] border border-slate-200 bg-slate-50 sm:size-[92px]
                                "
                            >
                                @if ($detalle->imagen)
                                    <img src="{{ $detalle->imagen }}" alt="" class="h-full w-full rounded-[9px] object-contain">
                                @else
                                    <span class="text-center text-xs text-slate-400">Sin imagen</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-semibold text-slate-900">{{ $detalle->producto }}</h3>
                                <p class="mt-2 text-xs text-slate-500">
                                    {{ $detalle->variante }} · {{ $detalle->cantidad }}
                                    {{ $detalle->cantidad === 1 ? 'unidad' : 'unidades' }}
                                </p>
                            </div>
                            <p class="shrink-0 text-right text-sm font-bold text-slate-900 sm:text-base">
                                Bs {{ number_format((float) $detalle->precio_unitario * $detalle->cantidad, 2, ',', '.') }}
                            </p>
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

                                        <div class="relative mt-2 flex min-w-0 items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 before:absolute before:bottom-3 before:left-0 before:top-3 before:w-1 before:rounded-r before:bg-blue-600">
                                            <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white sm:size-16">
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
                                                <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-600">
                                                    Producto entregado como reemplazo
                                                </p>
                                                <p class="mt-1 break-words text-xs font-semibold leading-5 text-slate-900 sm:text-sm">
                                                    {{ $cambio->producto }} — {{ $cambio->variante }}
                                                </p>
                                                <p class="mt-1 text-[10px] text-slate-500 sm:text-[11px]">
                                                    {{ $cambio->codigo }}
                                                </p>
                                                <p class="mt-1 text-[10px] font-medium text-blue-700 sm:text-[11px]">
                                                    Diferencia abonada:
                                                    Bs {{ number_format($diferenciaCambio, 2, ',', '.') }}
                                                </p>
                                            </div>
                                            <p class="shrink-0 text-right text-xs font-bold text-slate-900 sm:text-sm">
                                                Bs {{ number_format((float) $cambio->precio_reemplazo, 2, ',', '.') }}
                                            </p>
                                        </div>
                                    </details>
                                </div>
                            @endforeach
                        </article>
                    @endforeach
                </div>
                <div class="mt-4 border-t border-slate-200 pt-5">
                    <h2 class="text-base font-bold text-slate-900">Resumen del pago</h2>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-[10px] border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-[11px] text-slate-500">Total {{ $reserva ? 'de la reserva' : 'del pedido' }}</dt>
                            <dd class="mt-2 text-xl font-bold text-slate-900">
                                Bs {{ number_format((float) $compra->total, 2, ',', '.') }}
                            </dd>
                        </div>
                        <div class="rounded-[10px] border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-[11px] text-slate-500">Pago confirmado</dt>
                            <dd class="mt-2 text-xl font-bold text-emerald-700">
                                Bs {{ number_format($pedido->pagado, 2, ',', '.') }}
                            </dd>
                        </div>
                        <div class="rounded-[10px] border border-slate-200 bg-amber-50 p-3">
                            <dt class="text-[11px] text-slate-500">
                                {{ $pagoInicialExpirado ? 'Estado del intento QR' : 'Saldo pendiente' }}
                            </dt>
                            <dd class="mt-2 text-xl font-bold {{ $pagoInicialExpirado ? 'text-red-600' : 'text-amber-600' }}">
                                {{ $pagoInicialExpirado ? 'Expirado' : 'Bs '.number_format($pedido->saldo, 2, ',', '.') }}
                            </dd>
                        </div>
                    </dl>
                </div>
                <div class="mt-6 border-t border-slate-200 pt-5">
                    <h2 class="text-base font-bold text-slate-900">Entrega y condiciones</h2>
                    <p class="mt-3 text-xs text-slate-800">
                        @if ($cancelado)
                            Pedido cancelado.
                        @else
                            Modalidad: {{ $compra->modalidad_entrega === 'ENVIO' ? 'envío externo' : 'retiro en tienda' }}
                            · {{ $pedido->saldo > 0 ? 'Saldo pendiente' : 'Pago completo' }}
                        @endif
                    </p>
                    @if ($compra->modalidad_entrega === 'ENVIO' && $compra->datos_envio)
                        <p class="mt-2 whitespace-pre-line text-xs text-slate-500">{{ $compra->datos_envio }}</p>
                    @endif
                    @if ($reserva && $compra->fecha_hora_vencimiento && $pedido->saldo > 0 && ! $cancelado)
                        <p class="mt-2 text-xs text-slate-500">
                            Vence: {{ $compra->fecha_hora_vencimiento->format('d/m/Y H:i') }}
                        </p>
                    @endif
                </div>
                @if ($pedido->pagos->isNotEmpty())
                    <details class="mt-5 border-t border-slate-200 pt-4 text-xs text-slate-600">
                        <summary class="cursor-pointer font-semibold text-slate-900">Ver pagos y comprobante</summary>
                        <div data-comprobante class="mt-3">
                            <p class="font-semibold text-slate-900">Pedido {{ $compra->codigo_compra }}</p>
                            @foreach ($pedido->pagos as $pago)
                                <p class="mt-2">
                                    {{ $pago->fecha_hora?->format('d/m/Y H:i') }} · {{ $pago->metodo_pago }} ·
                                    {{ ucfirst(mb_strtolower($pago->estado)) }} ·
                                    Bs {{ number_format((float) $pago->monto, 2, ',', '.') }}
                                </p>
                            @endforeach
                            @if ($pedido->pagos->contains('estado', 'CONFIRMADO'))
                                <button
                                    type="button"
                                    data-print-receipt
                                    class="mt-3 rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700"
                                >
                                    Imprimir comprobante
                                </button>
                            @endif
                        </div>
                    </details>
                @endif
            </section>

            <aside class="space-y-6">
                <x-pedidos.seguimiento :pasos="$pasos" />
                <section class="rounded-[14px] border border-slate-200 bg-white p-6 shadow-[0_4px_13px_rgba(15,23,42,0.07)]">
                    <h2 class="text-base font-bold text-slate-900">¿Qué puedo hacer ahora?</h2>
                    @if ($pagoInicialExpirado)
                        <p class="mt-4 text-xs text-amber-600">
                            Si realizaste la transacción, comunícate con la tienda. No realices un nuevo pago por este pedido.
                        </p>
                    @elseif ($pagoPendiente && $compra->estado === 'PENDIENTE_PAGO')
                        <p class="mt-4 text-xs text-amber-600">Tienes un pago inicial pendiente.</p>
                        <a
                            href="{{ route('tienda.carrito.pagos.show', $compra->id) }}"
                            class="
                                mt-5 block rounded-[9px] bg-blue-600 px-4 py-3 text-center text-xs
                                font-semibold text-white hover:bg-blue-700
                            "
                        >
                            Consultar pago QR
                        </a>
                    @elseif ($pagoPendiente)
                        <p class="mt-4 text-xs text-amber-600">
                            QR de prueba pendiente; no se realiza un cobro real.
                            Válido hasta {{ $pagoPendiente->fecha_vencimiento_qr?->format('H:i') }}.
                            Se esperan 2 minutos adicionales antes de marcarlo expirado.
                        </p>
                        <a
                            href="{{ route('tienda.pedidos.pago-saldo.show', $compra->id) }}"
                            class="
                                mt-5 block w-full rounded-[9px] bg-blue-600 px-4 py-3 text-center text-xs
                                font-semibold text-white hover:bg-blue-700
                            "
                        >
                            Consultar pago del saldo
                        </a>
                    @elseif ($puedePagarSaldo)
                        <p class="mt-4 text-xs text-amber-600">
                            Tienes Bs {{ number_format($pedido->saldo, 2, ',', '.') }} pendientes de pago.
                        </p>
                        <form method="POST" action="{{ route('tienda.pedidos.pago-saldo.store', $compra->id) }}">
                            @csrf
                            <button
                                class="
                                    mt-5 w-full rounded-[9px] bg-blue-600 px-4 py-3 text-xs font-semibold
                                    text-white hover:bg-blue-700
                                "
                            >
                                Completar pago por QR
                            </button>
                        </form>
                        <p class="mt-4 border-t border-slate-200 pt-4 text-xs text-slate-500">
                            El anticipo no es reembolsable. El QR es de prueba y la confirmación es simulada.
                        </p>
                    @elseif ($puedeSolicitarEnvio)
                        <button
                            type="button"
                            data-dialog-open="solicitar-envio"
                            class="mt-8 w-full rounded-[9px] bg-blue-600 px-4 py-3 text-xs font-semibold text-white hover:bg-blue-700"
                        >
                            Solicitar envío
                        </button>
                        <p class="mt-4 border-t border-slate-200 pt-4 text-xs text-slate-800">
                            Envío posible hasta «Listo para retiro».
                        </p>
                    @elseif ($puedeConfirmarRecepcion)
                        <p class="mt-4 text-xs text-slate-600">
                            ¿Ya recibiste tu pedido? Confirma la recepción para actualizar su seguimiento.
                        </p>
                        <button
                            type="button"
                            data-dialog-open="confirmar-recepcion"
                            class="mt-5 w-full rounded-[9px] bg-blue-600 px-4 py-3 text-xs font-semibold text-white hover:bg-blue-700"
                        >
                            Confirmar recepción
                        </button>
                    @else
                        <p class="mt-4 text-xs text-slate-500">
                            {{ $compra->modalidad_entrega === 'ENVIO' ? 'Solicitud de envío registrada.' : 'Consulta el estado de tu pedido.' }}
                        </p>
                        <a
                            href="{{ route('tienda.pedidos.index') }}"
                            class="
                                mt-5 block rounded-[9px] bg-blue-600 px-4 py-3 text-center text-xs
                                font-semibold text-white hover:bg-blue-700
                            "
                        >
                            Ver mis pedidos
                        </a>
                        @if ($compra->modalidad_entrega === 'ENVIO')
                            <p class="mt-4 border-t border-slate-200 pt-4 text-xs text-slate-500">
                                El costo y la coordinación del envío corren por tu cuenta, fuera de la plataforma.
                            </p>
                        @endif
                    @endif
                </section>
            </aside>
        </div>
        @if ($puedeSolicitarEnvio)
            <dialog
                id="solicitar-envio"
                class="m-auto w-[min(620px,calc(100%-2rem))] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/30"
                @if ($errors->has('direccion'))
                    data-open-on-load="true"
                @endif
            >
                <form
                    method="POST"
                    action="{{ route('tienda.pedidos.envio.store', $compra->id) }}"
                    class="p-6 sm:p-8"
                >
                    @csrf
                    <h2 class="text-2xl font-bold text-slate-900">Solicitar envío externo</h2>
                    <label for="direccion-envio" class="mt-5 block text-xs font-semibold text-slate-900">
                        Dirección de entrega
                    </label>
                    <input
                        id="direccion-envio"
                        name="direccion"
                        type="text"
                        value="{{ old('direccion') }}"
                        required
                        maxlength="2000"
                        placeholder="Calle, número, zona y barrio"
                        class="
                            mt-2 h-12 w-full rounded-[9px] border border-slate-200 px-4 text-sm
                            focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20
                        "
                    >
                    @error('direccion')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    <p class="mt-4 rounded-[9px] bg-blue-50 p-3 text-xs text-slate-800">
                        El costo del envío se coordina con la tienda, fuera de la plataforma, y corre por tu cuenta.
                    </p>
                    <div class="mt-4 flex justify-end gap-3">
                        <button
                            type="button"
                            data-dialog-close
                            class="rounded-[9px] border border-slate-200 px-6 py-3 text-xs font-semibold text-slate-900 hover:bg-slate-50"
                        >
                            Cancelar
                        </button>
                        <button class="rounded-[9px] bg-blue-600 px-6 py-3 text-xs font-semibold text-white hover:bg-blue-700">
                            Confirmar solicitud
                        </button>
                    </div>
                </form>
            </dialog>
        @endif
        @if ($puedeConfirmarRecepcion)
            <dialog
                id="confirmar-recepcion"
                class="m-auto w-[min(520px,calc(100%-2rem))] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/30"
            >
                <form
                    method="POST"
                    action="{{ route('tienda.pedidos.recepcion.confirmar', $compra->id) }}"
                    class="p-6 sm:p-8"
                >
                    @csrf
                    <h2 class="text-xl font-bold text-slate-900">Confirmar recepción</h2>
                    <p class="mt-3 text-sm text-slate-600">
                        ¿Confirmas que recibiste este pedido? Su estado cambiará a «Entregado».
                    </p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            data-dialog-close
                            class="rounded-[9px] border border-slate-200 px-6 py-3 text-xs font-semibold text-slate-900 hover:bg-slate-50"
                        >
                            Cancelar
                        </button>
                        <button
                            class="rounded-[9px] bg-blue-600 px-6 py-3 text-xs font-semibold text-white hover:bg-blue-700"
                        >
                            Confirmar recepción
                        </button>
                    </div>
                </form>
            </dialog>
        @endif
    </section>
@endsection
