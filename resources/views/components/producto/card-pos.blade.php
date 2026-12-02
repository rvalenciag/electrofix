@props(['variante'])

@php
    $textoProducto = mb_strtolower($variante->producto_nombre.' '.$variante->nombre);
    $imagenDeDiseno = match (true) {
        str_contains($textoProducto, 'galaxy a14') => '/images/pos/pantalla-galaxy-a14.jpg',
        str_contains($textoProducto, 'iphone 11') => '/images/pos/bateria-iphone-11.jpg',
        str_contains($textoProducto, 'uv559') => '/images/pos/flux-mechanic-uv559.jpg',
        str_contains($textoProducto, 'sugon t26d') => '/images/pos/estacion-sugon-t26d.jpg',
        str_contains($textoProducto, 'redmi n12') => '/images/pos/flex-redmi-n12.jpg',
        str_contains($textoProducto, 'c210') => '/images/pos/puntas-c210.jpg',
        default => null,
    };
    $imagen = \App\Support\ImagenProducto::url($variante->imagen_url) ?: $imagenDeDiseno;
    $estadoStock = $variante->qr_inicial_vencido
        ? 'revision'
        : ((int) $variante->unidades_disponibles < 1
            ? 'agotado'
            : ((int) $variante->unidades_disponibles <= (int) $variante->stock_minimo
                ? 'poco'
                : 'disponible'));
@endphp

<article class="pos-product-card">
    <div class="pos-product-image">
        @if ($imagen)
            <img src="{{ $imagen }}" alt="" loading="lazy">
        @else
            <span aria-hidden="true">{{ mb_strtoupper(mb_substr($variante->producto_nombre, 0, 1)) }}</span>
        @endif
    </div>
    <h3 class="pos-product-name">{{ $variante->producto_nombre }}</h3>
    <p class="pos-product-detail">
        {{ $variante->nombre }}
        @if ($variante->calidad)
            · {{ $variante->calidad }}
        @endif
    </p>
    <p
        @class([
            'pos-product-stock',
            'pos-product-stock--available' => $estadoStock === 'disponible',
            'pos-product-stock--low' => $estadoStock === 'poco',
            'pos-product-stock--empty' => $estadoStock === 'agotado',
            'pos-product-stock--review' => $estadoStock === 'revision',
        ])
    >
        @if ($estadoStock === 'revision')
            Disponibilidad en revisión
        @else
            ● {{ $variante->unidades_disponibles }}
            {{ $variante->unidades_disponibles === 1 ? 'disponible' : 'disponibles' }}
        @endif
    </p>
    <div class="pos-product-footer">
        <p class="pos-product-price">
            Bs {{ number_format((float) $variante->precio, fmod((float) $variante->precio, 1) === 0.0 ? 0 : 2, ',', '.') }}
        </p>
        <form method="POST" action="{{ route('vendedor.pos.ticket') }}">
            @csrf
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="variante_id" value="{{ $variante->id }}">
            <input type="hidden" name="cantidad" value="1">
            <button
                type="submit"
                @disabled($estadoStock === 'agotado' || $estadoStock === 'revision')
                class="pos-product-add"
                aria-label="Agregar {{ $variante->producto_nombre }} al ticket"
            >
                + Agregar
            </button>
        </form>
    </div>
</article>
