@props(['imagen' => null, 'nombre'])

<div {{ $attributes->class(['flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100']) }}>
    @if ($imagen)
        <img
            src="{{ \App\Support\ImagenProducto::url($imagen->ruta_url) }}"
            alt="Fotografía de {{ $nombre }}"
            class="size-full object-contain"
        >
    @else
        <span class="text-[10px] font-semibold text-slate-400" aria-hidden="true">
            EF
        </span>
    @endif
</div>
