<div class="pos-ticket-lines">
    @forelse ($lineas as $linea)
        @php
            $nombreTicket = mb_strtolower($linea['producto'].' '.$linea['nombre']);
            $imagenTicket = $linea['imagen'] ?: match (true) {
                str_contains($nombreTicket, 'galaxy a14') => '/images/pos/pantalla-galaxy-a14.jpg',
                str_contains($nombreTicket, 'iphone 11') => '/images/pos/bateria-iphone-11.jpg',
                str_contains($nombreTicket, 'uv559') => '/images/pos/flux-mechanic-uv559.jpg',
                str_contains($nombreTicket, 'sugon t26d') => '/images/pos/estacion-sugon-t26d.jpg',
                str_contains($nombreTicket, 'redmi n12') => '/images/pos/flex-redmi-n12.jpg',
                str_contains($nombreTicket, 'c210') => '/images/pos/puntas-c210.jpg',
                default => null,
            };
        @endphp
        <article class="pos-ticket-line">
            <div class="pos-ticket-image">
                @if ($imagenTicket)
                    <img src="{{ $imagenTicket }}" alt="" loading="lazy">
                @else
                    <span aria-hidden="true">{{ mb_strtoupper(mb_substr($linea['producto'], 0, 1)) }}</span>
                @endif
            </div>
            <div class="pos-ticket-info">
                <h3 class="pos-ticket-name">{{ $linea['producto'] }}</h3>
                <p class="pos-ticket-detail">
                    {{ $linea['nombre'] }}
                    · {{ $linea['cantidad'] }}
                    {{ $linea['cantidad'] === 1 ? 'unidad' : 'unidades' }}
                </p>
                <p class="pos-ticket-unit">
                    Bs {{ number_format((float) $linea['precio'], fmod((float) $linea['precio'], 1) === 0.0 ? 0 : 2, ',', '.') }}/u
                </p>
            </div>
            <form method="POST" action="{{ route('vendedor.pos.ticket') }}" class="pos-ticket-remove-form">
                @csrf
                <input type="hidden" name="accion" value="quitar">
                <input type="hidden" name="variante_id" value="{{ $linea['id'] }}">
                <button
                    type="submit"
                    class="pos-ticket-remove"
                    aria-label="Quitar {{ $linea['producto'] }} del ticket"
                >
                    <img src="{{ asset('images/iconos/eliminar.svg') }}" alt="">
                </button>
            </form>
            <form method="POST" action="{{ route('vendedor.pos.ticket') }}" class="pos-ticket-quantity-form">
                @csrf
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="variante_id" value="{{ $linea['id'] }}">
                <div class="pos-ticket-quantity js-only">
                    <button
                        type="button"
                        data-pos-quantity-step="-1"
                        aria-label="Reducir cantidad de {{ $linea['producto'] }}"
                    >−</button>
                    <output>{{ $linea['cantidad'] }}</output>
                    <button
                        type="button"
                        data-pos-quantity-step="1"
                        aria-label="Aumentar cantidad de {{ $linea['producto'] }}"
                    >+</button>
                </div>
                <label class="sr-only" for="cantidad-{{ $linea['id'] }}">Cantidad de {{ $linea['producto'] }}</label>
                <input
                    id="cantidad-{{ $linea['id'] }}"
                    class="pos-ticket-quantity-fallback no-js-only"
                    type="number"
                    name="cantidad"
                    data-pos-quantity-value
                    min="1"
                    max="{{ max(1, $linea['disponible']) }}"
                    value="{{ $linea['cantidad'] }}"
                    required
                >
                <button type="submit" class="pos-ticket-update no-js-only">Actualizar</button>
            </form>
            <p class="pos-ticket-subtotal">
                Bs {{ number_format(
                    (float) $linea['precio'] * $linea['cantidad'],
                    fmod((float) $linea['precio'] * $linea['cantidad'], 1) === 0.0 ? 0 : 2,
                    ',',
                    '.',
                ) }}
            </p>
            @if ($linea['qr_vencido'] || $linea['disponible'] < $linea['cantidad'])
                <p class="pos-ticket-stock-error">
                    {{ $linea['qr_vencido'] ? 'Disponibilidad en revisión' : 'Stock insuficiente' }}
                </p>
            @endif
        </article>
    @empty
        <p class="pos-ticket-empty">Aún no hay productos en el ticket.</p>
    @endforelse
</div>
