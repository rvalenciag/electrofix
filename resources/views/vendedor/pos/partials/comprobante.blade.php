<section data-comprobante class="pos-receipt" aria-labelledby="comprobante-titulo">
    <div class="pos-receipt-heading">
        <div>
            <p class="pos-receipt-eyebrow">Venta confirmada</p>
            <h2 id="comprobante-titulo">Comprobante digital · #{{ $comprobante->id }}</h2>
            <p>{{ \Illuminate\Support\Carbon::parse($comprobante->fecha_hora)->format('d/m/Y H:i') }}</p>
        </div>
        @if ($mostrarAcciones ?? false)
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('vendedor.pos.nueva') }}">
                    @csrf
                    <button
                        type="submit"
                        data-comprobante-close
                        class="pos-secondary-button"
                    >
                        Cerrar comprobante
                    </button>
                </form>
                <form method="POST" action="{{ route('vendedor.pos.nueva') }}">
                    @csrf
                    <button class="pos-primary-button">Comenzar otra venta</button>
                </form>
            </div>
        @endif
    </div>
    <p class="mt-3 text-sm text-slate-700">
        Vendedor: {{ $comprobante->vendedor_nombres }} {{ $comprobante->vendedor_apellidos }}
        · Pago: {{ $comprobante->metodo_pago === 'EFECTIVO' ? 'Efectivo' : 'QR presencial' }}
    </p>
    @if ($comprobante->cliente_codigo)
        <p class="mt-1 text-sm text-slate-700">
            Cliente: {{ $comprobante->cliente_nombres }} {{ $comprobante->cliente_apellidos }}
            · {{ $comprobante->cliente_codigo }}
        </p>
    @endif
    <ul class="mt-3 divide-y divide-slate-200">
        @foreach ($detallesComprobante as $detalle)
            <li class="flex justify-between gap-4 py-2 text-sm">
                <span>
                    {{ $detalle->cantidad }} × {{ $detalle->nombre }}
                    ({{ $detalle->codigo }})
                </span>
                <span>
                    Bs {{ number_format((float) $detalle->precio_unitario, 2, ',', '.') }}
                </span>
            </li>
        @endforeach
    </ul>
    <p class="mt-3 text-right text-lg font-bold">
        Total: Bs {{ number_format((float) $comprobante->total, 2, ',', '.') }}
    </p>
    <p class="mt-1 text-xs text-slate-500">Comprobante digital; no es factura fiscal.</p>
</section>
