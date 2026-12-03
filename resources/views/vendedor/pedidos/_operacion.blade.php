<form method="POST" action="{{ route('vendedor.pedidos.operar', $compra->id) }}">
    @csrf
    <input type="hidden" name="operacion" value="{{ $operacion }}">
    <button
        type="submit"
        class="w-full rounded-[8px] bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700"
    >
        {{ $etiqueta }}
    </button>
</form>
