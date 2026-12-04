<div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3">
    <div>
        <h3 class="text-lg font-bold text-slate-900">Venta presencial</h3>
        <p class="mt-1 text-xs text-slate-500">Revisa los datos antes de registrar la venta.</p>
    </div>
    <span class="inline-flex h-7 items-center rounded-full bg-amber-50 px-3 text-xs font-semibold text-amber-700">
        Por confirmar
    </span>
</div>

<section class="mt-3 rounded-lg border border-slate-200 p-3" aria-label="Datos de la venta">
    <div class="grid grid-cols-2 gap-x-3 gap-y-3">
        <div>
            <h3 class="text-xs text-slate-500">Cliente</h3>
            @if ($cliente)
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $clienteNombre ?? 'Cliente asociado' }}
                </p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $cliente }}</p>
            @else
                <p class="mt-1 text-sm font-medium text-slate-500">Sin asociar</p>
            @endif
        </div>
        <div>
            <h3 class="text-xs text-slate-500">Vendedor</h3>
            <p class="mt-1 text-sm font-semibold text-slate-900">
                {{ $usuario->nombres }} {{ $usuario->apellidos }}
            </p>
        </div>
        <div class="col-span-2 flex items-center justify-between border-t border-slate-100 pt-2">
            <h3 class="text-xs text-slate-500">Método de pago</h3>
            @if ($metodoPago === 'EFECTIVO')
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

@php
    $idPrefijo = $idPrefijo ?? 'revision';
@endphp

<section class="mt-5" aria-labelledby="{{ $idPrefijo }}-productos">
    <div class="flex items-center justify-between">
        <h3 id="{{ $idPrefijo }}-productos" class="text-sm font-bold text-slate-900">
            Productos incluidos
        </h3>
        <span class="text-xs text-slate-500">
            {{ array_sum(array_column($lineas, 'cantidad')) }}
            {{ array_sum(array_column($lineas, 'cantidad')) === 1 ? 'unidad' : 'unidades' }}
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
                @foreach ($lineas as $linea)
                    <tr class="{{ $loop->even ? 'bg-slate-100' : 'bg-white' }}">
                        <td class="px-2 py-3">
                            <span class="block truncate font-semibold text-slate-900">
                                {{ $linea['producto'] }}
                            </span>
                            <span class="mt-1 block truncate text-xs text-slate-500">
                                {{ $linea['codigo'] }}
                            </span>
                        </td>
                        <td class="px-1 py-3 text-center text-slate-700">{{ $linea['cantidad'] }}</td>
                        <td class="px-1 py-3 text-right text-slate-700">
                            Bs {{ number_format((float) $linea['precio'], 2, ',', '.') }}
                        </td>
                        <td class="px-2 py-3 text-right font-semibold text-slate-900">
                            Bs {{ number_format((float) $linea['precio'] * $linea['cantidad'], 2, ',', '.') }}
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
            Se registrará como {{ $metodoPago === 'EFECTIVO' ? 'Efectivo' : 'QR presencial' }}.
        </p>
    </div>
    <p class="text-xl font-bold text-blue-600">{{ $totalTexto }}</p>
</section>
