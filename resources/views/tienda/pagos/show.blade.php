@extends('layouts.tienda')

@section('title', 'Estado del pedido')

@section('content')
    @php
        $compra = $pedido->compra;
        $pago = $pedido->pago;
        $pendiente = $compra->estado === 'PENDIENTE_PAGO' && $pago?->estado === 'PENDIENTE';
        $montoCentavos = (int) round((float) ($pago?->monto ?? 0) * 100);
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
        class="mx-auto max-w-4xl px-5 py-10"
        @if ($pendiente)
            data-pago-pendiente
            data-estado-url="{{ route('tienda.carrito.pagos.estado', $compra->id) }}"
            data-vencimiento="{{ \Illuminate\Support\Carbon::parse($pago->fecha_vencimiento_qr)->toIso8601String() }}"
            data-servidor="{{ now()->toIso8601String() }}"
        @endif
    >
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
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">Pedido #{{ $compra->id }}</p>
            <h1 class="mt-2 text-3xl font-bold">
                {{ $pendiente ? 'Pago QR pendiente' : ($compra->estado === 'PENDIENTE' ? 'Pedido confirmado' : 'Estado del pedido') }}
            </h1>
            <p class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm font-semibold text-amber-900">
                SIMULACIÓN — no se realiza ningún cobro real.
            </p>
            <p class="mt-4 text-sm text-slate-600">
                Estado: <strong data-estado-compra>{{ str_replace('_', ' ', $compra->estado) }}</strong>
                · Pago: <strong data-estado-pago>{{ $pago?->estado ?? 'No disponible' }}</strong>
            </p>

            <ul class="mt-6 divide-y divide-slate-200 border-y border-slate-200">
                @foreach ($pedido->detalles as $detalle)
                    <li class="flex justify-between gap-4 py-3">
                        <span>{{ $detalle->nombre }} × {{ $detalle->cantidad }}</span>
                        <span class="font-semibold">Bs {{ number_format((float) $detalle->precio_unitario * $detalle->cantidad, 2, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5 flex justify-between text-lg font-bold">
                <span>{{ (float) $compra->anticipo > 0 ? 'Anticipo simulado' : 'Pago simulado' }}</span>
                <span>Bs {{ number_format((float) ($pago?->monto ?? 0), 2, ',', '.') }}</span>
            </p>
            @if ((float) $compra->anticipo > 0)
                <p class="mt-3 flex justify-between text-sm font-semibold text-slate-700">
                    <span>Saldo pendiente</span>
                    <span>Bs {{ number_format((float) $compra->total - (float) $compra->anticipo, 2, ',', '.') }}</span>
                </p>
            @endif

            @if ($pendiente)
                <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-6 text-center">
                    <svg
                        viewBox="0 0 37 37"
                        width="240"
                        height="240"
                        role="img"
                        aria-label="Código QR genérico de simulación, sin cobro real"
                        class="mx-auto max-w-full rounded-lg border border-slate-200 bg-white"
                        shape-rendering="crispEdges"
                    >
                        <rect width="37" height="37" fill="white"></rect>
                        @foreach ($qrSimulacion as $fila => $contenido)
                            @for ($columna = 0; $columna < strlen($contenido); $columna++)
                                @if ($contenido[$columna] === '#')
                                    <rect x="{{ $columna + 4 }}" y="{{ $fila + 4 }}" width="1" height="1" fill="#0f172a"></rect>
                                @endif
                            @endfor
                        @endforeach
                    </svg>
                    <p class="mt-3 font-semibold">QR genérico de simulación</p>
                    <p class="mt-2 text-sm text-slate-600">
                        Este código solo contiene un aviso de simulación. No identifica el pedido ni permite pagar.
                    </p>
                    <code class="mt-3 block break-all text-xs">SIMULACION-ELECTROFIX-{{ $compra->id }}-{{ $montoCentavos }}</code>
                </div>
                <p class="mt-5 rounded-lg bg-blue-50 p-4 text-sm font-semibold text-blue-900" role="status" aria-live="polite" data-pago-tiempo>
                    Pago pendiente. Vigencia hasta {{ \Illuminate\Support\Carbon::parse($pago->fecha_vencimiento_qr)->format('d/m/Y H:i:s') }};
                    después hay 2 minutos adicionales de espera. Actualiza la página para consultar el estado.
                </p>
                <div data-pago-acciones>
                    <form method="POST" action="{{ route('tienda.carrito.pagos.confirmar', $compra->id) }}" class="mt-6">
                        @csrf
                        <button class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-semibold text-white hover:bg-blue-700">
                            Confirmar simulación de pago
                        </button>
                    </form>
                    <form method="POST" action="{{ route('tienda.carrito.pagos.cancelar', $compra->id) }}" class="mt-3">
                        @csrf
                        <button class="min-h-11 w-full rounded-lg border border-slate-300 px-4 font-semibold text-slate-700 hover:bg-slate-50">
                            Cancelar pedido antes de confirmar
                        </button>
                    </form>
                </div>
                <a href="{{ route('tienda.carrito.pagos.show', $compra->id) }}" class="mt-4 inline-block text-sm font-semibold text-blue-700 underline">
                    Actualizar estado
                </a>
            @elseif ($pedido->qr_expirado)
                <p class="mt-5 rounded-lg bg-red-50 p-4 text-sm font-semibold text-red-800" role="alert">
                    El plazo de confirmación terminó y el pedido fue cancelado.
                    Si realizaste una transacción, comunícate con la tienda antes de volver a pagar.
                </p>
            @elseif ($compra->estado === 'PENDIENTE')
                <p class="mt-5 rounded-lg bg-emerald-50 p-4 font-semibold text-emerald-800">
                    Pedido confirmado. Este estado proviene de una simulación y no representa dinero recibido.
                </p>
            @endif
            <a href="{{ route('tienda.catalogo.index') }}" class="mt-6 inline-block text-sm font-semibold text-blue-700 hover:underline">
                Volver al catálogo
            </a>
        </div>
    </section>
@endsection
