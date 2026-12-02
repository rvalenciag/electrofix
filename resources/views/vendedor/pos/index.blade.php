@extends('layouts.panel')

@section('title', 'Punto de venta')
@section('panel_heading', 'Punto de venta (POS)')

@section('content')
    <div class="pos-screen">
        @if (session('status'))
            <div role="status" class="pos-status-message">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="pos-error-message">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($comprobante)
            <section data-comprobante class="pos-receipt" aria-labelledby="comprobante-titulo">
                <div class="pos-receipt-heading">
                    <div>
                        <p class="pos-receipt-eyebrow">Venta confirmada</p>
                        <h2 id="comprobante-titulo">Comprobante digital · #{{ $comprobante->id }}</h2>
                        <p>{{ \Illuminate\Support\Carbon::parse($comprobante->fecha_hora)->format('d/m/Y H:i') }}</p>
                    </div>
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
                </div>
                <p class="mt-3 text-sm text-slate-700">
                    Vendedor: {{ $comprobante->vendedor_nombres }} {{ $comprobante->vendedor_apellidos }}
                    · Pago: {{ $comprobante->metodo_pago }}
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
        @endif

        <div class="pos-workspace">
            <section class="pos-catalog-panel" aria-label="Catálogo rápido POS">
                <form method="GET" action="{{ route('vendedor.pos.index') }}" class="pos-search-row">
                    <label class="pos-search-field" for="pos-buscar">
                        <img src="{{ asset('images/iconos/buscar-pos.svg') }}" alt="">
                        <input
                            id="pos-buscar"
                            name="buscar"
                            type="search"
                            value="{{ request('buscar') }}"
                            placeholder="Buscar por nombre, código, marca o modelo..."
                            autocomplete="off"
                        >
                    </label>
                    <label class="sr-only" for="pos-categoria">Filtrar por categoría</label>
                    <select id="pos-categoria" name="categoria" class="pos-filter-select">
                        <option value="">Filtrar ▾</option>
                        @foreach ($categorias as $categoria)
                            <option
                                value="{{ $categoria->id }}"
                                @selected((string) request('categoria') === (string) $categoria->id)
                            >
                                {{ $categoria->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" data-pos-search-submit class="pos-search-submit">
                        Buscar
                    </button>
                </form>
                <div class="pos-category-chips" aria-label="Categorías">
                    <a
                        href="{{ route('vendedor.pos.index') }}"
                        @class(['pos-category-chip', 'pos-category-chip--active' => ! request('categoria')])
                        data-pos-category=""
                    >
                        Todos
                    </a>
                    @foreach ($categorias->take(4) as $categoria)
                        <a
                            href="{{ route('vendedor.pos.index', ['categoria' => $categoria->id]) }}"
                            @class([
                                'pos-category-chip',
                                'pos-category-chip--active' => (string) request('categoria') === (string) $categoria->id,
                            ])
                            data-pos-category="{{ $categoria->id }}"
                        >
                            {{ $categoria->nombre }}
                        </a>
                    @endforeach
                </div>
                <p id="pos-productos-estado" class="sr-only" role="status" aria-live="polite"></p>
                <div id="pos-productos" class="pos-product-grid">
                    @include('vendedor.pos.partials.productos', ['variantes' => $variantes])
                </div>
                <div id="pos-paginacion">
                    @include('vendedor.pos.partials.paginacion', ['variantes' => $variantes])
                </div>
            </section>

            <aside class="pos-ticket-panel" aria-labelledby="ticket-titulo">
                <div class="pos-ticket-heading">
                    <h2 id="ticket-titulo">Ticket de venta</h2>
                    <form method="POST" action="{{ route('vendedor.pos.ticket') }}">
                        @csrf
                        <input type="hidden" name="accion" value="vaciar">
                        <button type="submit" class="pos-clear-ticket">
                            <img src="{{ asset('images/iconos/eliminar.svg') }}" alt="">
                            Vaciar
                        </button>
                    </form>
                </div>

                <form
                    id="pos-cliente-form"
                    method="POST"
                    action="{{ route('vendedor.pos.ticket') }}"
                    class="pos-client-form"
                >
                    @csrf
                    <input type="hidden" name="accion" value="cliente">
                    <label for="pos-cliente">Código de Cliente (opcional)</label>
                    <div class="pos-client-input">
                        <img src="{{ asset('images/iconos/cliente.svg') }}" alt="">
                        <input
                            id="pos-cliente"
                            name="codigo_cliente"
                            value="{{ $cliente }}"
                            placeholder="CLI-000124"
                            autocomplete="off"
                        >
                        <button type="submit" aria-label="Asociar cliente">
                            <img src="{{ asset('images/iconos/buscar-pos.svg') }}" alt="">
                        </button>
                    </div>
                    <p id="pos-cliente-estado" class="pos-client-status" role="status" aria-live="polite">
                        @if ($cliente)
                            {{ $cliente }}
                            <button
                                type="button"
                                data-pos-remove-client
                                class="pos-remove-client"
                            >· Quitar</button>
                        @endif
                    </p>
                </form>

                <div id="pos-ticket" class="pos-ticket-content">
                    @include('vendedor.pos.partials.ticket')
                </div>

                <div class="pos-checkout">
                    <p class="pos-total-label">Total de la venta</p>
                    <p class="pos-total-value" data-pos-total>{{ $totalTexto }}</p>

                    <form
                        id="pos-metodo-form"
                        method="POST"
                        action="{{ route('vendedor.pos.ticket') }}"
                        data-pos-method-form
                    >
                        @csrf
                        <input type="hidden" name="accion" value="metodo">
                        <fieldset class="pos-payment-method">
                            <legend>Método de pago</legend>
                            <label>
                                <input
                                    type="radio"
                                    name="metodo_pago"
                                    value="EFECTIVO"
                                    @checked($metodoPago === 'EFECTIVO')
                                >
                                <span>Efectivo</span>
                            </label>
                            <label>
                                <input
                                    type="radio"
                                    name="metodo_pago"
                                    value="QR"
                                    @checked($metodoPago === 'QR')
                                >
                                <span>QR presencial</span>
                            </label>
                        </fieldset>
                        <button type="submit" class="pos-method-submit">
                            Actualizar método de pago
                        </button>
                    </form>
                    <form
                        id="pos-venta-form"
                        method="POST"
                        action="{{ route('vendedor.pos.store') }}"
                        class="pos-sale-form"
                    >
                        @csrf
                        <input type="hidden" name="revision" value="{{ $revision }}">
                        <input
                            type="hidden"
                            name="nonce"
                            value="{{ (string) \Illuminate\Support\Str::uuid() }}"
                        >
                        <input
                            type="hidden"
                            name="metodo_pago"
                            value="{{ $metodoPago }}"
                        >
                        <label class="pos-cash-confirm no-js-only">
                            <input
                                id="pos-confirmar-pago"
                                type="checkbox"
                                name="confirmar_pago"
                                value="1"
                                required
                            >
                            <span>Confirmo manualmente que recibí el pago completo.</span>
                        </label>
                        <button
                            type="submit"
                            @disabled($lineas === [])
                            class="pos-register-sale"
                        >
                            <img src="{{ asset('images/iconos/cobrar.svg') }}" alt="">
                            Registrar venta
                        </button>
                    </form>
                </div>

                <form
                    method="POST"
                    action="{{ route('vendedor.pos.cancelar') }}"
                    class="pos-cancel-form"
                >
                    @csrf
                    <button type="submit">Cancelar venta</button>
                </form>
            </aside>
        </div>

        <div id="pos-stock-overlay" class="pos-dialog-overlay" hidden>
            <section
                class="pos-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="pos-stock-title"
                aria-describedby="pos-stock-description"
            >
                <h2 id="pos-stock-title">Disponibilidad insuficiente</h2>
                <p id="pos-stock-description" class="pos-dialog-description">
                    No hay unidades disponibles para completar el ticket.
                </p>
                <div class="pos-stock-detail">
                    <h3 id="pos-stock-product">Disponibilidad actualizada</h3>
                    <p id="pos-stock-quantities"></p>
                    <p>La disponibilidad puede cambiar.</p>
                </div>
                <div class="pos-dialog-actions">
                    <button type="button" data-pos-stock-close class="pos-secondary-button">
                        Volver al ticket
                    </button>
                    <button type="button" data-pos-stock-refresh class="pos-primary-button">
                        Revisar disponibilidad
                    </button>
                </div>
            </section>
        </div>

        <div id="pos-qr-overlay" class="pos-dialog-overlay" hidden>
            <section
                class="pos-dialog pos-dialog--qr"
                role="dialog"
                aria-modal="true"
                aria-labelledby="pos-qr-title"
            >
                <h2 id="pos-qr-title">Confirmar pago QR presencial</h2>
                <div class="pos-qr-received">
                    <p>Total recibido: <strong data-pos-qr-total>{{ $totalTexto }}</strong></p>
                    <label>
                        <input id="pos-qr-confirmed" type="checkbox">
                        <span>Confirmo que el pago QR fue recibido.</span>
                    </label>
                </div>
                <p class="pos-qr-explanation">
                    El pago se realiza con el QR físico del local y se verifica manualmente por el vendedor.
                </p>
                <div class="pos-dialog-actions">
                    <button type="button" data-pos-qr-close class="pos-secondary-button">
                        Volver al ticket
                    </button>
                    <button type="button" data-pos-qr-confirm class="pos-primary-button">
                        Confirmar venta
                    </button>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pos.js')
@endpush
