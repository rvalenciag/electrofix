@forelse ($variantes as $variante)
    <x-producto.card-pos :variante="$variante" />
@empty
    <div class="pos-empty-results">
        <p class="font-semibold text-slate-800">No se encontraron productos</p>
        <p class="mt-1 text-sm text-slate-500">Prueba otra búsqueda o categoría.</p>
    </div>
@endforelse
