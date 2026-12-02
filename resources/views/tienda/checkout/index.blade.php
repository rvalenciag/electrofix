@extends('layouts.tienda')

@section('title', 'Finalizar compra')

@section('content')
    <section class="mx-auto max-w-[1440px] px-5 py-8 lg:px-[4.7rem]">
        <p class="text-xs text-slate-500">
            <a href="{{ route('tienda.catalogo.index') }}" class="hover:text-blue-700">Inicio</a>
            / <a href="{{ route('tienda.carrito.index') }}" class="hover:text-blue-700">Carrito de compras</a>
            / Finalizar compra
        </p>
        <h1 class="mt-5 text-3xl font-bold text-slate-900">Finalizar compra</h1>

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-8 grid gap-5 lg:grid-cols-[minmax(0,1.8fr)_minmax(320px,1fr)]">
            <form
                method="POST"
                action="{{ route('tienda.carrito.checkout.store') }}"
                class="space-y-5"
                data-checkout-form
                data-total-centavos="{{ $resumen['total_centavos'] }}"
                data-plazo-reserva="{{ $plazoReserva }}"
            >
                @csrf
                <input type="hidden" name="nonce" value="{{ session('tienda.checkout_revision.nonce') }}">
                <fieldset class="rounded-[13px] border border-slate-300 bg-white p-5 shadow-sm">
                    <legend class="px-2 text-lg font-bold">1. Modalidad de compra</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="cursor-pointer rounded-xl border border-slate-300 p-4 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="modalidad_compra" value="DIRECTA" @checked(old('modalidad_compra', 'DIRECTA') === 'DIRECTA') required>
                            <span class="ml-2 font-semibold">Compra directa</span>
                            <span class="mt-2 block text-sm text-slate-600">Pagar el 100 % ahora.</span>
                        </label>
                        <label class="cursor-pointer rounded-xl border border-slate-300 p-4 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="modalidad_compra" value="RESERVA" @checked(old('modalidad_compra') === 'RESERVA') required>
                            <span class="ml-2 font-semibold">Reserva de producto</span>
                            <span class="mt-2 block text-sm text-slate-600">
                                Anticipo del 50 % · Vigencia {{ $plazoReserva ?: 'no configurada' }} horas.
                            </span>
                            <span class="mt-2 block text-sm font-semibold text-red-700">
                                El anticipo no es reembolsable si la reserva vence.
                            </span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="rounded-[13px] border border-slate-300 bg-white p-5 shadow-sm">
                    <legend class="px-2 text-lg font-bold">2. Modalidad de entrega</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="cursor-pointer rounded-xl border border-slate-300 p-4 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="modalidad_entrega" value="RETIRO" @checked(old('modalidad_entrega', 'RETIRO') === 'RETIRO') required>
                            <span class="ml-2 font-semibold">Retiro en tienda</span>
                            <span class="mt-2 block text-sm text-slate-600">Retiras tu pedido en tienda.</span>
                        </label>
                        <label class="cursor-pointer rounded-xl border border-slate-300 p-4 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50" data-envio-option>
                            <input type="radio" name="modalidad_entrega" value="ENVIO" @checked(old('modalidad_entrega') === 'ENVIO') required>
                            <span class="ml-2 font-semibold">Solicitar envío</span>
                            <span class="mt-2 block text-sm text-slate-600">Costo a coordinar y pagar externamente.</span>
                        </label>
                    </div>
                    <label class="mt-4 block" data-direccion>
                        <span class="mb-1 block text-sm font-semibold">Dirección y referencias de entrega</span>
                        <textarea
                            name="datos_envio"
                            rows="3"
                            maxlength="2000"
                            class="w-full rounded-lg border border-slate-300 p-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            placeholder="Calle, número, zona, barrio y referencias..."
                        >{{ old('datos_envio') }}</textarea>
                    </label>
                </fieldset>

                <section class="rounded-[13px] border border-slate-300 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-bold">3. Datos del comprador</h2>
                    <dl class="mt-3 grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-3">
                        <div><dt class="text-xs text-slate-500">NOMBRE</dt><dd class="font-semibold">{{ $usuario->nombres }} {{ $usuario->apellidos }}</dd></div>
                        <div><dt class="text-xs text-slate-500">TELÉFONO</dt><dd class="font-semibold">{{ $usuario->telefono }}</dd></div>
                        <div><dt class="text-xs text-slate-500">CORREO</dt><dd class="break-words font-semibold">{{ $usuario->correo }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-[13px] border border-slate-300 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-bold">4. Resumen del pedido</h2>
                    <ul class="mt-4 divide-y divide-slate-200">
                        @foreach ($resumen['items'] as $item)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <div>
                                    <p class="font-semibold">{{ $item['producto'] }} — {{ $item['nombre'] }}</p>
                                    <p class="text-sm text-slate-500">{{ $item['cantidad'] }} × Bs {{ $item['precio_texto'] }}</p>
                                </div>
                                <span class="shrink-0 font-bold">Bs {{ $item['subtotal_texto'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="note">
                    <strong>SIMULACIÓN — no se realiza ningún cobro real.</strong>
                    El pedido queda pendiente durante 5 minutos y cuenta con 2 minutos adicionales de espera.
                </div>
                <button
                    type="submit"
                    class="min-h-[49px] w-full rounded-[10px] bg-blue-600 px-4 text-base font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
                >
                    Generar QR de pago simulado
                </button>
            </form>

            <aside class="h-fit rounded-[13px] border border-slate-300 bg-white p-5 shadow-sm lg:sticky lg:top-28">
                <h2 class="text-lg font-bold">Resumen de la compra</h2>
                <dl class="mt-5 space-y-4 border-t border-slate-200 pt-5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Productos</dt><dd class="font-semibold">{{ count($resumen['items']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Unidades</dt><dd class="font-semibold">{{ collect($resumen['items'])->sum('cantidad') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Entrega</dt><dd class="font-semibold">A coordinar</dd></div>
                </dl>
                <p class="mt-5 rounded-lg bg-blue-50 p-4 text-sm font-semibold">
                    Total de productos
                    <span class="float-right text-xl text-blue-700">Bs {{ $resumen['total_texto'] }}</span>
                </p>
                <p class="mt-4 rounded-lg bg-blue-50 p-4 text-sm font-semibold text-blue-800" aria-live="polite">
                    <span data-checkout-monto-label>Compra directa: pago ahora (100 %)</span>
                    <span class="float-right" data-checkout-monto>Bs {{ $resumen['total_texto'] }}</span>
                </p>
                <p class="mt-4 text-sm font-semibold text-slate-700">
                    Reserva: anticipo Bs {{ number_format(ceil($resumen['total_centavos'] / 2) / 100, 2, ',', '.') }};
                    saldo Bs {{ number_format(floor($resumen['total_centavos'] / 2) / 100, 2, ',', '.') }}.
                </p>
                <p class="mt-4 text-xs text-slate-600">
                    La reserva requiere un anticipo del 50 %; el saldo se paga fuera de este flujo.
                </p>
            </aside>
        </div>
    </section>
@endsection
