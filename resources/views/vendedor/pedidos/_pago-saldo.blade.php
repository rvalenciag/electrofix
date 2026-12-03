<dialog
    id="dialogo-pago-saldo"
    class="m-auto w-[min(565px,calc(100%-2rem))] rounded-[13px] border border-slate-300 bg-white p-0 shadow-[0_8px_30px_rgba(15,23,42,0.2)] backdrop:bg-slate-900/35"
    aria-labelledby="titulo-dialogo-pago"
>
    <form method="POST" action="{{ route('vendedor.pedidos.operar', $compra->id) }}" class="p-6">
        @csrf
        <input type="hidden" name="operacion" value="pago_saldo">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <h3 id="titulo-dialogo-pago" class="text-[22px] font-bold text-slate-900">Registrar pago de saldo</h3>
                <p class="mt-1 text-xs text-slate-500">Reserva {{ $codigo }}</p>
            </div>
            <button type="button" data-cerrar-dialogo aria-label="Cerrar" class="rounded-[6px] bg-slate-50 p-1.5">
                <img src="{{ asset('images/pedidos-web/cerrar.svg') }}" alt="">
            </button>
        </div>
        <div class="mt-5 rounded-[9px] border border-slate-300 bg-slate-50 px-4 py-3">
            <p class="text-xs text-slate-500">Saldo pendiente</p>
            <p class="mt-1 text-[26px] font-bold text-slate-900">Bs {{ number_format($pedido->saldo, 2, ',', '.') }}</p>
        </div>
        <fieldset class="mt-5">
            <legend class="text-[13px] font-semibold text-slate-900">Medio de pago</legend>
            <div class="mt-2 grid gap-4 sm:grid-cols-2">
                @foreach ([['EFECTIVO', 'Efectivo', 'efectivo.svg'], ['QR', 'QR presencial', 'qr.svg']] as [$valor, $etiqueta, $icono])
                    <label class="flex min-h-[67px] cursor-pointer items-center gap-3 rounded-[9px] border border-slate-300 px-4 text-[13px] font-semibold text-slate-900 has-checked:border-blue-600 has-checked:bg-blue-50 has-checked:text-blue-600">
                        <input type="radio" name="metodo_pago" value="{{ $valor }}" @checked($valor === 'EFECTIVO') required class="size-5 accent-blue-600">
                        <img src="{{ asset('images/pedidos-web/'.$icono) }}" alt="">
                        {{ $etiqueta }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="mt-5 flex gap-3 rounded-[9px] bg-blue-50 p-3 text-xs leading-5 text-slate-800">
            <img src="{{ asset('images/pedidos-web/informacion.svg') }}" alt="" class="self-start">
            <p>Confirma solo después de recibir el dinero o verificar el abono por QR presencial.</p>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-[181fr_320fr]">
            <button type="button" data-cerrar-dialogo class="min-h-[49px] rounded-[9px] border border-slate-300 bg-white text-[13px] font-semibold text-slate-900">Cancelar</button>
            <button type="submit" class="min-h-[49px] rounded-[9px] bg-blue-600 px-4 text-[13px] font-semibold text-white hover:bg-blue-700">Confirmar pago recibido</button>
        </div>
    </form>
</dialog>
