@props(['producto', 'variante'])

@php
    $imagen = $variante->imagenes->first();
    $agotado = (int) $variante->unidades_disponibles <= 0 || $variante->qr_inicial_vencido;
    $url = route('tienda.catalogo.show', ['producto' => $producto->id, 'variante' => $variante->id]);
@endphp

<article
    class="overflow-hidden rounded-[14px] border border-slate-300 bg-white p-4 shadow-md"
    data-variante-id="{{ $variante->id }}"
>
    <a href="{{ $url }}" class="block">
        <div class="relative flex h-[150px] items-center justify-center overflow-hidden rounded-xl border border-slate-100 bg-slate-50">
            @if ($imagen)
                <img
                    src="{{ \App\Support\ImagenProducto::url($imagen->ruta_url) }}"
                    alt="{{ $producto->nombre }} — {{ $variante->nombre }}"
                    class="size-full object-contain"
                    loading="lazy"
                >
            @else
                <span class="px-4 text-center text-xs text-slate-500">Imagen no disponible</span>
            @endif
            @if ($agotado)
                <span class="absolute right-2 top-2 rounded-md bg-red-50 px-2 py-1 text-[10px] font-bold text-red-700">
                    {{ $variante->qr_inicial_vencido ? 'DISPONIBILIDAD EN REVISIÓN' : 'SIN STOCK' }}
                </span>
            @endif
        </div>
        <span class="mt-3 inline-flex rounded-lg bg-blue-50 px-2 py-1 text-[10px] font-semibold uppercase text-blue-800">
            {{ $producto->categoria?->nombre }}
        </span>
        <h3 class="mt-2 min-h-11 text-base font-semibold text-slate-900">
            {{ $producto->nombre }} — {{ $variante->nombre }}
        </h3>
        <p class="mt-1 min-h-5 text-xs text-slate-500">
            {{ $variante->calidad ?: $variante->marca?->nombre }}
        </p>
    </a>
    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
        <span class="text-xl font-bold">
            Bs {{ number_format((float) $variante->precio, 2, ',', '.') }}
        </span>
        <a
            href="{{ $url }}"
            class="rounded-[10px] border border-blue-200 bg-blue-50 px-4 py-2.5 text-xs font-semibold text-blue-700 hover:bg-blue-100"
        >
            Ver producto
        </a>
    </div>
    @if (! $agotado)
        <p class="mt-2 text-[11px] font-medium text-emerald-700">
            {{ $variante->unidades_disponibles }} disponibles
        </p>
    @endif
</article>
