@props([
    'conflictos' => [],
    'volverTexto' => 'Volver al carrito',
    'volverUrl' => null,
    'revisarUrl' => null,
])

<dialog
    class="fixed left-1/2 top-1/2 m-0 w-[min(620px,calc(100%-2rem))] -translate-x-1/2 -translate-y-1/2 rounded-[18px] border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/40"
    aria-labelledby="disponibilidad-conflicto-titulo"
    aria-describedby="disponibilidad-conflicto-descripcion"
    data-disponibilidad-conflicto
    data-conflictos-iniciales="{{ json_encode($conflictos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
>
    <div class="flex flex-col gap-5 p-6 sm:p-8">
        <div>
            <h2
                id="disponibilidad-conflicto-titulo"
                class="text-2xl font-bold text-slate-900"
            >
                Disponibilidad insuficiente
            </h2>
            <p
            id="disponibilidad-conflicto-descripcion"
            class="mt-3 text-sm text-slate-500"
        >
                No hay suficientes unidades disponibles de estos productos.
            </p>
        </div>

        <div
            class="max-h-64 space-y-3 overflow-y-auto rounded-[10px] border border-slate-200 bg-blue-50 p-4"
            data-disponibilidad-conflicto-lista
        ></div>

        <template data-disponibilidad-conflicto-plantilla>
            <article class="space-y-2">
                <p class="text-[11px] font-semibold uppercase text-slate-500">
                    Producto afectado
                </p>
                <h3
                    class="text-[15px] font-semibold text-slate-900"
                    data-conflicto-producto
                ></h3>
                <p class="text-[13px] text-slate-900">
                    Solicitadas:
                    <span data-conflicto-solicitadas></span>
                </p>
                <p class="border-t border-blue-100 pt-2 text-xs text-slate-500">
                    La disponibilidad puede cambiar.
                </p>
            </article>
        </template>

        <div class="flex flex-wrap justify-end gap-3">
            @if ($volverUrl)
                <a
                    href="{{ $volverUrl }}"
                    class="inline-flex min-h-[46px] items-center justify-center rounded-[9px] border border-slate-200 px-4 text-sm font-semibold text-slate-900 hover:bg-slate-50"
                >
                    {{ $volverTexto }}
                </a>
            @else
                <button
                    type="button"
                    class="inline-flex min-h-[46px] items-center justify-center rounded-[9px] border border-slate-200 px-4 text-sm font-semibold text-slate-900 hover:bg-slate-50"
                    data-disponibilidad-conflicto-cerrar
                >
                    {{ $volverTexto }}
                </button>
            @endif
            @if ($revisarUrl)
                <a
                    href="{{ $revisarUrl }}"
                    class="inline-flex min-h-[46px] items-center justify-center rounded-[9px] bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"
                >
                    Revisar disponibilidad
                </a>
            @else
                <button
                    type="button"
                    class="inline-flex min-h-[46px] items-center justify-center rounded-[9px] bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"
                    data-disponibilidad-conflicto-cerrar
                >
                    Revisar disponibilidad
                </button>
            @endif
        </div>
    </div>
</dialog>
