@extends('layouts.tienda')

@section('title', isset($tipoPago) && $tipoPago === 'saldo' ? 'Liquidar saldo de reserva' : 'Estado del pedido')

@section('content')
    @php
        $tipoPago = $tipoPago ?? 'inicial';
        $pagoSaldo = $tipoPago === 'saldo';
        $compra = $pedido->compra;
        $pago = $pedido->pago;
        $pendiente = $pagoSaldo
            ? $pago?->estado === 'PENDIENTE'
            : $compra->estado === 'PENDIENTE_PAGO' && $pago?->estado === 'PENDIENTE';
        $reserva = (float) $compra->anticipo > 0;
        $expirado = $pedido->qr_expirado && ! $pendiente;
        $vencimiento = $pendiente
            ? \Illuminate\Support\Carbon::parse($pago->fecha_vencimiento_qr)
            : null;
        $vencimientoLocal = $vencimiento?->copy()->timezone('America/La_Paz');
        $esperaAdicional = $pendiente && now()->greaterThanOrEqualTo($vencimiento);
        $qrSimulacion = [
            '#######...#.#....#....#######',
            '#.....#.#.#........#..#.....#',
            '#.###.#.....#...#..##.#.###.#',
            '#.###.#.###.#...##....#.###.#',
            '#.###.#..#....###..##.#.###.#',
            '#.....#.##.##.#..#....#.....#',
            '#######.#.#.#.#.#.#.#.#######',
            '.........###..######.........',
            '#####.####.#....#.##.#.#.#.#.',
            '..#..#....#.##..##.#####.###.',
            '#.##..#.#.#..######.....##...',
            '#.#.##.#....##.##.##.###.....',
            '#.....#..##.#.#..#.#.####.#..',
            '....#...#......###...#.....#.',
            '#....##.#..##...#.#....##.##.',
            '..#.#....###..##.#.##..#.....',
            '..###.#.####...#.###.#...##..',
            '#.##.....#..###...#.##....#.#',
            '#.##..##..#..###..#####..####',
            '#..#....#.#.##...###..#.##.#.',
            '#..##.####..#.##.#..#####..##',
            '........#.#....#.##.#...#.###',
            '#######.#####...#..##.#.#####',
            '#.....#...##..##..#.#...###.#',
            '#.###.#.##.#....#.#.#####..##',
            '#.###.#.##..###..#....#.###..',
            '#.###.#.###..##.#####.#.#.##.',
            '#.....#.###.##...#...####..##',
            '#######.###.#.#..#######...#.',
        ];
    @endphp
    <section
        class="mx-auto -mb-10 max-w-[1440px] px-5 pb-[30px] pt-6 sm:px-8 lg:px-[76px]"
        @if ($pendiente && ! $pagoSaldo)
            data-pago-pendiente
            data-reserva="{{ $reserva ? 'true' : 'false' }}"
            data-estado-url="{{ route('tienda.carrito.pagos.estado', $compra->id) }}"
            data-vencimiento="{{ $vencimiento->toIso8601String() }}"
            data-servidor="{{ now()->toIso8601String() }}"
        @endif
    >
        @if (session('estado'))
            <p class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900" role="status">
                {{ session('estado') }}
            </p>
        @endif
        @if ($errors->any())
            <p class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-900" role="alert">
                {{ $errors->first() }}
            </p>
        @endif
        <nav class="text-xs leading-5 text-slate-500" aria-label="Ruta de navegación">
            @if ($pagoSaldo)
                Inicio&nbsp; / &nbsp;Mi cuenta&nbsp; / &nbsp;
                <a href="{{ route('tienda.pedidos.show', $compra->id) }}" class="hover:text-blue-700">Pedido</a>
                &nbsp; / &nbsp;Liquidar saldo
            @else
                Inicio&nbsp; / &nbsp;Carrito&nbsp; / &nbsp;Finalizar compra&nbsp; / &nbsp;Pago
            @endif
        </nav>
        <header class="mt-3">
            <h1 class="text-[30px] font-bold leading-9 text-slate-900">
                {{ $pagoSaldo ? 'Liquidar saldo mediante QR' : ($expirado ? 'No pudimos confirmar tu pago' : ($compra->estado === 'PENDIENTE' ? 'Pedido confirmado' : 'Pago mediante QR')) }}
            </h1>
            <p class="mt-1 text-sm leading-5 text-slate-500" data-pago-subtitulo>
                @if ($pagoSaldo)
                    Paga el saldo pendiente de tu reserva vigente. Este QR es de prueba y no realiza un cobro real.
                @elseif ($expirado)
                    El plazo para pagar terminó sin confirmación.
                @elseif ($esperaAdicional)
                    El QR venció. Se conserva una espera adicional de 2 minutos; la confirmación es simulada.
                @elseif ($pendiente)
                    {{ $reserva ? 'Este QR de prueba corresponde al anticipo de tu reserva.' : 'Este QR de prueba corresponde al pago de tu compra.' }}
                @else
                    Consulta el estado de tu pedido.
                @endif
            </p>
        </header>

        <div class="mt-[45px] grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            <section
                class="min-h-[518px] rounded-[15px] border border-slate-300 bg-white p-6 shadow-[0_4px_13px_rgba(15,23,42,0.07)]
                    lg:sticky lg:top-[95px] lg:self-start"
            >
                <h2 class="flex items-center gap-3 text-[19px] font-bold leading-6 text-slate-900">
                    <img
                        src="{{ asset('images/iconos/pago-qr-diseno.svg') }}"
                        alt=""
                        width="24"
                        height="24"
                    >
                    <span data-pago-titulo>
                        {{ $expirado ? 'Pago expirado' : ($esperaAdicional ? 'Esperando confirmación del pago' : ($pendiente ? 'Código QR de prueba' : 'Estado del pedido')) }}
                    </span>
                </h2>

                @if ($pendiente && !$esperaAdicional)
                    <div
                        class="mx-auto mt-7 flex size-[350px] max-w-full items-center justify-center rounded-[15px] border border-slate-200 bg-white p-6"
                        data-pago-qr
                    >
                        @if ($pago->qr_data_url)
                            <img
                                src="{{ $pago->qr_data_url }}"
                                alt="Código QR de prueba; la confirmación del pago es simulada"
                                class="max-h-full max-w-full object-contain"
                            >
                        @else
                            <svg
                                viewBox="0 0 45 45"
                                width="300"
                                height="300"
                                role="img"
                                aria-label="Código QR genérico de simulación; no permite realizar pagos"
                                class="max-w-full"
                                shape-rendering="crispEdges"
                            >
                                <rect width="45" height="45" fill="white"></rect>
                                @foreach ($qrSimulacion as $fila => $contenido)
                                    @for ($columna = 0; $columna < strlen($contenido); $columna++)
                                        @if ($contenido[$columna] === '#')
                                            <rect
                                                x="{{ $columna + 4 }}"
                                                y="{{ $fila + 2 }}"
                                                width="1"
                                                height="1"
                                                fill="#0f172a"
                                            ></rect>
                                        @endif
                                    @endfor
                                @endforeach
                            </svg>
                        @endif
                    </div>
                    <p class="mt-3 text-center text-xs text-slate-500" data-pago-qr-caption>
                        QR de prueba: no se realiza ningún cobro real. Confirma la demostración con el botón.
                    </p>
                    <div
                        class="mx-auto mt-7 flex h-[350px] max-w-full w-[350px] flex-col items-center justify-center rounded-[15px] border border-slate-200 bg-amber-50 text-center"
                        data-pago-espera
                        @if (!$esperaAdicional) hidden @endif
                    >
                        <p class="text-[17px] font-bold text-amber-600">QR vencido</p>
                        <p class="mt-4 text-sm text-slate-700">Tiempo de verificación: hasta <span data-pago-espera-tiempo>02:00</span></p>
                    </div>
                @elseif ($esperaAdicional)
                    <div class="mx-auto mt-7 flex h-[350px] max-w-full w-[350px] flex-col items-center justify-center rounded-[15px] border border-slate-200 bg-amber-50 text-center" data-pago-espera>
                        <p class="text-[17px] font-bold text-amber-600">QR vencido</p>
                        <p class="mt-4 text-sm text-slate-700">
                            Tiempo de verificación: hasta <span data-pago-espera-tiempo>02:00</span>
                        </p>
                    </div>
                @elseif ($expirado)
                    <div class="mx-auto mt-7 flex h-[350px] max-w-full w-[350px] flex-col items-center justify-center rounded-[15px] border border-slate-200 bg-red-50 px-6 text-center">
                        <p class="text-[17px] font-bold text-red-600">Pago expirado</p>
                        <p class="mt-3 max-w-[220px] border-t border-red-100 pt-3 text-xs text-slate-700">
                            Si pagaste, no vuelvas a hacerlo. Comunícate con la tienda para revisar tu operación.
                        </p>
                        <p class="mt-5 text-xs font-semibold text-slate-900">Pedido: {{ $compra->id }}</p>
                        <p class="mt-3 text-xs text-slate-500">Contacto: teléfono de la tienda</p>
                    </div>
                @else
                    <div class="mx-auto mt-7 flex h-[350px] max-w-full w-[350px] items-center justify-center rounded-[15px] border border-slate-200 bg-white text-center">
                        <p class="px-6 text-sm text-slate-600">
                            Pedido confirmado. Este estado proviene de una simulación y no representa dinero recibido.
                        </p>
                    </div>
                @endif
            </section>

            <section class="relative min-h-[518px] rounded-[15px] border border-slate-300 bg-white p-6 shadow-[0_4px_13px_rgba(15,23,42,0.07)]">
                <h2 class="flex items-center gap-3 text-[19px] font-bold leading-6 text-slate-900">
                    <img
                        src="{{ asset('images/iconos/banco.svg') }}"
                        alt=""
                        width="24"
                        height="24"
                    >
                    <span>Resumen del pago</span>
                </h2>
                <div class="mt-4 border-t border-slate-300"></div>

                <dl class="mt-3 space-y-3 text-[13px]">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Modalidad de compra</dt>
                        <dd class="text-right font-semibold text-slate-900">
                            {{ $reserva ? 'Reserva del 50 %' : 'Compra directa' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Pedido</dt>
                        <dd class="text-right font-semibold text-slate-900">
                            PED-{{ str_pad((string) $compra->id, 6, '0', STR_PAD_LEFT) }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-slate-200 pt-3">
                    <h3 class="text-sm font-bold text-slate-900">Productos del pedido</h3>
                    <div
                        class="mt-2 grid grid-cols-[minmax(0,1fr)_42px_76px] gap-2 px-2 text-[10px] text-slate-500
                            sm:grid-cols-[minmax(0,1fr)_54px_86px]"
                    >
                        <span>Artículo</span>
                        <span class="text-center">Cant.</span>
                        <span class="text-right">Subtotal</span>
                    </div>
                    <ul class="mt-1 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-slate-50 px-2">
                        @foreach ($pedido->detalles as $detalle)
                            <li
                                class="grid grid-cols-[minmax(0,1fr)_42px_76px] items-center gap-2 py-2 text-[11px]
                                    sm:grid-cols-[minmax(0,1fr)_54px_86px] sm:text-xs"
                            >
                                <span class="min-w-0 break-words font-medium text-slate-900">
                                    {{ $detalle->producto }} — {{ $detalle->nombre ?? $detalle->variante }}
                                </span>
                                <span class="text-center text-slate-500">x{{ $detalle->cantidad }}</span>
                                <span class="text-right font-semibold text-slate-900">
                                    Bs {{ number_format((float) $detalle->precio_unitario * (int) $detalle->cantidad, 2, ',', '.') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Total del pedido</dt>
                        <dd class="font-semibold text-slate-900">
                            Bs {{ number_format((float) $compra->total, 2, ',', '.') }}
                        </dd>
                    </div>
                    @if ($reserva)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Anticipo pagado</dt>
                            <dd class="font-semibold text-slate-900">
                                Bs {{ number_format((float) $compra->anticipo, 2, ',', '.') }}
                            </dd>
                        </div>
                    @endif
                    @if ($pagoSaldo)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Saldo pendiente de esta reserva</dt>
                            <dd class="text-right font-semibold text-slate-900">
                                Bs {{ number_format((float) $pedido->saldo, 2, ',', '.') }}
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-3 border-t border-slate-300"></div>
                <div class="pt-3 text-center">
                    <p class="text-sm font-semibold text-slate-500" data-pago-importe-label>
                        {{ $expirado ? 'Importe del intento expirado' : ($esperaAdicional ? 'Importe del intento de pago' : 'Importe a pagar ahora') }}
                    </p>
                    <p class="mt-2 text-[42px] font-bold leading-[50px] text-blue-600">
                        Bs {{ number_format((float) ($pago?->monto ?? 0), 2, ',', '.') }}
                    </p>
                </div>

                @if ($pendiente && ! $pagoSaldo)
                    <div
                        class="mt-6 rounded-[12px] bg-blue-50 px-4 py-4 text-center"
                        data-pago-estado
                    >
                        <p class="flex items-center justify-center gap-3 text-sm font-semibold text-blue-600" role="status" aria-live="polite" data-pago-tiempo>
                            <img
                                src="{{ asset('images/iconos/en-espera.svg') }}"
                                alt=""
                                width="23"
                                height="23"
                            >
                            <span data-pago-mensaje>
                                Pago pendiente · {{ $esperaAdicional ? '02:00 de espera adicional' : 'QR válido hasta '.$vencimientoLocal->format('H:i') }}
                            </span>
                        </p>
                        <p class="mt-2 text-xs text-slate-500" data-pago-ayuda>
                            {{ $esperaAdicional ? 'No generes otro pago; se verificará la transacción.' : 'La confirmación del pago se mostrará automáticamente.' }}
                        </p>
                    </div>
                @elseif ($pendiente && $pagoSaldo)
                    <div class="mt-6 rounded-[12px] bg-blue-50 px-4 py-4 text-center">
                        <p class="text-sm font-semibold text-blue-600" role="status">
                            QR de saldo pendiente · válido hasta {{ $vencimientoLocal->format('H:i') }}
                        </p>
                        <p class="mt-2 text-xs text-slate-600">
                            Si vence este QR, tu reserva seguirá vigente hasta su propio vencimiento.
                            No se realiza ningún cobro real.
                        </p>
                    </div>
                @elseif ($expirado)
                    <div class="mt-6 rounded-[12px] bg-red-50 px-4 py-5 text-center">
                        <p class="text-sm font-semibold text-red-600">
                            {{ $pagoSaldo ? 'Intento de pago del saldo expirado' : 'Pago expirado · pedido cancelado' }}
                        </p>
                        <p class="mt-2 text-xs text-slate-500">
                            @if ($pagoSaldo)
                                El vencimiento de este QR no cancela por sí solo la reserva. Vuelve al pedido para consultar las opciones disponibles.
                            @else
                                Si ya pagaste, comunícate con la tienda.
                            @endif
                        </p>
                    </div>
                @endif

                @if ($pendiente)
                    <div class="mt-4 flex flex-wrap justify-end gap-3">
                        <form
                            method="POST"
                            action="{{ $pagoSaldo
                                ? route('tienda.pedidos.pago-saldo.confirmar', $compra->id)
                                : route('tienda.carrito.pagos.confirmar', $compra->id) }}"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="min-h-10 rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
                            >
                                Confirmar simulación
                            </button>
                        </form>
                        @if (! $pagoSaldo)
                            <form method="POST" action="{{ route('tienda.carrito.pagos.cancelar', $compra->id) }}">
                                @csrf
                                <button
                                    type="submit"
                                    data-pago-cancelar
                                    @disabled($esperaAdicional)
                                    aria-describedby="pago-cancelar-ayuda"
                                    class="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400 disabled:hover:bg-slate-100"
                                >
                                    Cancelar pedido
                                </button>
                            </form>
                            <p
                                id="pago-cancelar-ayuda"
                                data-pago-cancelar-ayuda
                                @unless ($esperaAdicional)
                                    hidden
                                @endunless
                                class="basis-full text-right text-[11px] text-slate-500"
                            >
                                Al comenzar la espera adicional ya no puedes cancelar el pedido.
                            </p>
                        @endif
                    </div>
                @endif
            </section>
        </div>

        @if ($pendiente && !$esperaAdicional)
            <section
                class="mt-6 min-h-[110px] rounded-[15px] border border-slate-300 bg-white px-5 py-4 shadow-[0_4px_13px_rgba(15,23,42,0.07)]"
                data-pago-instrucciones
            >
                <h2 class="text-[17px] font-bold text-slate-900">¿Cómo realizar el pago?</h2>
                <ol class="mt-2 grid grid-cols-1 gap-3 text-xs text-slate-900 sm:grid-cols-3">
                    <li class="rounded-[10px] bg-slate-50 px-3 py-2">1. Este QR pertenece al entorno de pruebas y no es pagable.</li>
                    <li class="rounded-[10px] bg-slate-50 px-3 py-2">2. Usa «Confirmar simulación» para completar la demostración.</li>
                    <li class="rounded-[10px] bg-slate-50 px-3 py-2">3. La confirmación no representa dinero recibido.</li>
                </ol>
            </section>
        @endif

        @if ($pendiente)
            <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <a
                    href="{{ $pagoSaldo
                        ? route('tienda.pedidos.pago-saldo.show', $compra->id)
                        : route('tienda.carrito.pagos.show', $compra->id) }}"
                    class="font-semibold text-blue-700 underline"
                >
                    Actualizar estado
                </a>
                <a
                    href="{{ $pagoSaldo
                        ? route('tienda.pedidos.show', $compra->id)
                        : route('tienda.catalogo.index') }}"
                    class="font-semibold text-blue-700 underline"
                >
                    {{ $pagoSaldo ? 'Volver al pedido' : 'Volver al catálogo' }}
                </a>
            </div>
        @elseif ($pagoSaldo)
            <a
                href="{{ route('tienda.pedidos.show', $compra->id) }}"
                class="mt-3 inline-block text-sm font-semibold text-blue-700 underline"
            >
                Volver al pedido
            </a>
        @elseif ($expirado)
            <a href="{{ route('tienda.catalogo.index') }}" class="mt-4 inline-block text-sm font-semibold text-blue-700 underline">
                Volver al catálogo
            </a>
        @endif
    </section>
@endsection
