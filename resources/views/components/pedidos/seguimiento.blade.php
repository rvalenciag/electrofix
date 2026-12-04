@props(['pasos'])

<section class="min-h-[369px] rounded-[13px] border border-slate-300 bg-white p-5 shadow-[0_4px_14px_rgba(15,23,42,0.09)]">
    <h3 class="border-b border-slate-200 pb-4 text-[17px] font-bold text-slate-900">
        Seguimiento del pedido
    </h3>
    <ol class="mt-5">
        @foreach ($pasos as [$etiqueta, $completado, $error])
            @php
                $siguientePaso = $pasos[$loop->index + 1] ?? null;
                $lineaError = $error || ($siguientePaso[2] ?? false);
                $lineaCompletada = $completado && ($siguientePaso[1] ?? false);
            @endphp
            <li
                @class([
                    'relative flex min-h-[51px] items-start gap-4 text-[13px]',
                    'font-semibold text-red-700' => $error,
                    'font-semibold text-slate-900' => $completado && ! $error,
                    'text-slate-500' => ! $completado,
                ])
            >
                @if (! $loop->last)
                    <span
                        @class([
                            'absolute left-[10px] top-[25px] h-[23px] w-[2px]',
                            'bg-red-600' => $lineaError,
                            'bg-emerald-700' => $lineaCompletada && ! $lineaError,
                            'bg-slate-300' => ! $lineaError && ! $lineaCompletada,
                        ])
                        aria-hidden="true"
                    ></span>
                @endif
                <span
                    @class([
                        'relative z-10 flex size-[22px] shrink-0 items-center justify-center rounded-full border',
                        'border-red-600 bg-red-600 text-xs font-bold text-white' => $error,
                        'border-slate-300 bg-emerald-50' => $completado && ! $error,
                        'border-slate-300 bg-slate-50' => ! $completado,
                    ])
                >
                    @if ($error)
                        <span aria-label="Atención">!</span>
                    @elseif ($completado)
                        <img
                            src="{{ asset('images/pedidos-web/completado.svg') }}"
                            alt="Completado"
                        >
                    @endif
                </span>
                <span class="pt-0.5">{{ $etiqueta }}</span>
            </li>
        @endforeach
    </ol>
</section>
