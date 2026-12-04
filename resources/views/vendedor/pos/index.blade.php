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
                        <span class="pos-client-prefix" aria-hidden="true">CLI-</span>
                        <input
                            id="pos-cliente"
                            name="codigo_cliente"
                            value="{{ $cliente ? preg_replace('/^CLI-/i', '', $cliente) : '' }}"
                            placeholder="000124"
                            inputmode="numeric"
                            pattern="[0-9]{6,16}"
                            maxlength="16"
                            autocomplete="off"
                            aria-describedby="pos-cliente-ayuda"
                        >
                        <button type="submit" aria-label="Asociar cliente">
                            <img src="{{ asset('images/iconos/buscar-pos.svg') }}" alt="">
                        </button>
                    </div>
                    <p id="pos-cliente-ayuda" class="sr-only">
                        Escribe los números que aparecen después de CLI- en el código del cliente.
                    </p>
                    <p id="pos-cliente-estado" class="pos-client-status" role="status" aria-live="polite">
                        @if ($cliente)
                            {{ $clienteNombre ?? 'Cliente asociado' }}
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
                            class="pos-register-sale pos-register-sale-trigger"
                        >
                            <img src="{{ asset('images/iconos/cobrar.svg') }}" alt="">
                            Registrar venta
                        </button>
                    </form>
                    <details class="pos-sale-review-fallback no-js-only">
                        <summary>Revisar venta antes de confirmar</summary>
                        <div class="pos-sale-review-fallback-content">
                            @include('vendedor.pos.partials.revision-venta', ['idPrefijo' => 'fallback'])
                        </div>
                        <button
                            type="submit"
                            form="pos-venta-form"
                            @disabled($lineas === [])
                            class="pos-primary-button"
                        >
                            Confirmar venta
                        </button>
                    </details>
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

        <div
            id="pos-sale-review-overlay"
            class="pos-sale-review-overlay"
            data-pos-sale-review-overlay
            hidden
        >
            <button
                type="button"
                class="pos-sale-review-backdrop"
                aria-label="Cerrar revisión de venta"
                data-pos-sale-review-close
            ></button>
            <aside
                class="pos-sale-review-panel"
                role="dialog"
                aria-modal="true"
                aria-labelledby="pos-sale-review-title"
                tabindex="-1"
            >
                <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                    <div>
                        <h2 id="pos-sale-review-title" class="text-lg font-bold text-slate-900">
                            Detalle de venta
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Revisa los datos antes de confirmar la operación presencial.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded p-1 text-lg font-semibold leading-none text-slate-500 hover:bg-slate-100 focus:outline-2 focus:outline-blue-600"
                        aria-label="Cerrar detalle de venta"
                        data-pos-sale-review-focus
                        data-pos-sale-review-close
                    >
                        ×
                    </button>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto" data-pos-sale-review-content>
                    @include('vendedor.pos.partials.revision-venta', ['idPrefijo' => 'modal'])
                </div>

                <p
                    class="mt-2 text-sm text-red-700"
                    role="alert"
                    data-pos-sale-review-error
                    hidden
                ></p>
                <label
                    class="pos-review-qr-confirmation"
                    data-pos-review-qr-confirmation
                    hidden
                >
                    <input type="checkbox" data-pos-review-qr-confirmed>
                    <span>Confirmo que recibí el pago QR presencial por el total indicado.</span>
                </label>
                <div class="mt-4 flex gap-2 border-t border-slate-200 pt-3">
                    <button
                        type="button"
                        class="pos-secondary-button flex-1"
                        data-pos-sale-review-close
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        class="pos-primary-button flex-1"
                        data-pos-sale-confirm
                    >
                        Confirmar venta
                    </button>
                </div>
                <p class="mt-2 text-center text-xs text-slate-500">
                    La venta se registrará solo al confirmar.
                </p>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pos.js')
@endpush
