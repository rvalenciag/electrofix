<div
    class="fixed inset-0 z-50 flex justify-end bg-slate-900/40"
    data-resumen-overlay
    data-resumen-dialog
    role="presentation"
>
    <button
        type="button"
        class="absolute inset-0 cursor-default"
        aria-label="Cerrar detalle de venta"
        data-resumen-cerrar
    ></button>
    <aside
        class="relative z-10 flex h-full w-full max-w-[512px] flex-col bg-white px-6 pb-5 pt-4 shadow-2xl"
        role="dialog"
        aria-modal="true"
        aria-labelledby="resumen-detalle-titulo"
        tabindex="-1"
    >
        <div class="flex items-start justify-between border-b border-slate-200 pb-3">
            <div>
                <h2
                    id="resumen-detalle-titulo"
                    class="text-lg font-bold text-slate-900"
                >
                    Detalle de venta
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Consulta de una operación presencial
                </p>
            </div>
            <button
                type="button"
                class="rounded p-1 text-lg font-semibold leading-none text-slate-500 hover:bg-slate-100 focus:outline-2 focus:outline-blue-600"
                aria-label="Cerrar detalle de venta"
                data-resumen-cerrar
            >
                ×
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">
                        {{ $compra->codigo_venta }}
                    </h3>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $compra->fecha_local }} · {{ $compra->hora_local }}
                    </p>
                </div>
                <span class="inline-flex h-7 items-center rounded-full bg-emerald-50 px-4 text-xs font-semibold text-emerald-600">
                    Confirmada
                </span>
            </div>

            <section class="mt-3 rounded-lg border border-slate-200 p-3" aria-label="Datos de la venta">
                <div class="grid grid-cols-2 gap-x-3 gap-y-3">
                    <div>
                        <h4 class="text-xs text-slate-500">Cliente</h4>
                        @if ($compra->cliente_codigo)
                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $compra->cliente_nombres }} {{ $compra->cliente_apellidos }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $compra->cliente_codigo }}
                            </p>
                        @else
                            <p class="mt-1 text-sm font-medium text-slate-500">Sin asociar</p>
                        @endif
                    </div>
                    <div>
                        <h4 class="text-xs text-slate-500">Vendedor</h4>
                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $compra->vendedor_nombres }} {{ $compra->vendedor_apellidos }}
                        </p>
                    </div>
                    <div class="col-span-2 flex items-center justify-between border-t border-slate-100 pt-2">
                        <h4 class="text-xs text-slate-500">Método de pago</h4>
                        @if ($compra->metodo_pago === 'EFECTIVO')
                            <span class="inline-flex h-7 min-w-[100px] items-center justify-center rounded-full bg-emerald-50 px-3 text-xs font-semibold text-emerald-700">
                                Efectivo
                            </span>
                        @else
                            <span class="inline-flex h-7 min-w-[130px] items-center justify-center rounded-full bg-blue-50 px-3 text-xs font-semibold text-blue-600">
                                QR presencial
                            </span>
                        @endif
                    </div>
                </div>
            </section>

            <section class="mt-5" aria-labelledby="resumen-detalle-productos">
                <div class="flex items-center justify-between">
                    <h3 id="resumen-detalle-productos" class="text-sm font-bold text-slate-900">
                        Productos adquiridos
                    </h3>
                    <span class="text-xs text-slate-500">
                        {{ $productos->sum('cantidad') }}
                        {{ $productos->sum('cantidad') === 1 ? 'unidad' : 'unidades' }}
                    </span>
                </div>

                <div class="mt-2 overflow-x-auto">
                    <table class="w-full min-w-[430px] table-fixed text-left text-xs">
                        <colgroup>
                            <col class="w-[46%]">
                            <col class="w-[13%]">
                            <col class="w-[20%]">
                            <col class="w-[21%]">
                        </colgroup>
                        <thead class="h-[27px] bg-slate-50 text-slate-500">
                            <tr>
                                <th scope="col" class="px-2 font-medium">Producto</th>
                                <th scope="col" class="px-1 text-center font-medium">Cant.</th>
                                <th scope="col" class="px-1 text-right font-medium">P. unit.</th>
                                <th scope="col" class="px-2 text-right font-medium">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($productos as $producto)
                                <tr class="{{ $loop->even ? 'bg-slate-100' : 'bg-white' }}">
                                    <td class="px-2 py-3">
                                        <span class="block truncate font-semibold text-slate-900">
                                            {{ $producto->producto }}
                                        </span>
                                        <span class="mt-1 block truncate text-xs text-slate-500">
                                            {{ $producto->codigo }}
                                        </span>
                                    </td>
                                    <td class="px-1 py-3 text-center text-slate-700">
                                        {{ $producto->cantidad }}
                                    </td>
                                    <td class="px-1 py-3 text-right text-slate-700">
                                        {{ $producto->precio_unitario_formateado }}
                                    </td>
                                    <td class="px-2 py-3 text-right font-semibold text-slate-900">
                                        {{ $producto->subtotal_formateado }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mt-4 flex items-center justify-between rounded-lg bg-blue-50 px-4 py-3" aria-label="Total de la venta">
                <div>
                    <h3 class="text-sm font-semibold text-blue-600">Total de la venta</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Pago confirmado · {{ $compra->metodo_pago === 'EFECTIVO' ? 'Efectivo' : 'QR presencial' }}
                    </p>
                </div>
                <p class="text-xl font-bold text-blue-600">
                    Bs {{ number_format((float) $compra->total, 2, ',', '.') }}
                </p>
            </section>

            <section class="mt-5" aria-labelledby="resumen-detalle-cambios">
                <h3 id="resumen-detalle-cambios" class="text-sm font-bold text-slate-900">
                    Cambios de productos
                </h3>
                @forelse ($cambios as $cambio)
                    <article class="mt-2 rounded-lg bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">{{ $cambio->fecha_local }}</p>
                        <div class="mt-2 grid grid-cols-[1fr_auto_1fr] items-start gap-2 text-xs">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $cambio->producto_original }}</p>
                                <p class="mt-0.5 text-slate-500">{{ $cambio->variante_original }}</p>
                            </div>
                            <span aria-hidden="true" class="text-slate-400">→</span>
                            <div>
                                <p class="font-semibold text-slate-900">{{ $cambio->producto_reemplazo }}</p>
                                <p class="mt-0.5 text-slate-500">{{ $cambio->variante_reemplazo }}</p>
                            </div>
                        </div>
                        @if ($cambio->diferencia_cobrada_formateada)
                            <p class="mt-2 border-t border-slate-200 pt-2 text-xs text-slate-600">
                                Diferencia cobrada:
                                <span class="font-semibold text-slate-900">
                                    {{ $cambio->diferencia_cobrada_formateada }}
                                </span>
                            </p>
                        @endif
                    </article>
                @empty
                    <p class="mt-3 rounded-lg bg-slate-50 px-3 py-4 text-xs text-slate-500">
                        No se registraron cambios asociados a esta venta.
                    </p>
                @endforelse
            </section>
        </div>

        <div class="mt-4 flex gap-2 border-t border-slate-200 pt-3">
            <button
                type="button"
                class="h-10 flex-1 rounded-lg border border-slate-300 text-sm font-semibold text-blue-600 hover:bg-slate-50 focus:outline-2 focus:outline-blue-600"
                data-resumen-cerrar
            >
                Cerrar
            </button>
            <a
                href="{{ route('vendedor.resumen-diario.ventas.comprobante', $compra->id) }}"
                target="_blank"
                rel="noopener"
                class="inline-flex h-10 flex-1 items-center justify-center rounded-lg bg-blue-600 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
            >
                Imprimir comprobante
            </a>
        </div>
        <p class="mt-2 text-center text-xs text-slate-500">
            Comprobante digital; no es factura fiscal.
        </p>
    </aside>
</div>
