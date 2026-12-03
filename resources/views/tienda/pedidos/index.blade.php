@extends('layouts.tienda')

@section('title', 'Mis pedidos')

@section('content')
    @php
        $filtro = request('filtro', 'todos');
        $estados = [
            'PENDIENTE_PAGO' => 'Pendiente de pago',
            'PENDIENTE' => 'Pendiente',
            'EN_PREPARACION' => 'En preparación',
            'LISTO_PARA_RETIRO' => 'Listo para retiro',
            'DESPACHADO' => 'Despachado',
            'ENTREGADO' => 'Entregado',
            'CANCELADO' => 'Cancelado',
        ];
        $filtros = [
            'todos' => 'Todos',
            'curso' => 'En curso',
            'listos' => 'Listos para retiro',
            'finalizados' => 'Finalizados',
            'cancelados' => 'Cancelados',
        ];
    @endphp
    <section
        class="mx-auto max-w-[1440px] px-5 pb-12 pt-6 sm:px-8 lg:px-[76px]"
        data-pedidos-listado
    >
        <nav class="text-xs text-slate-500" aria-label="Ruta de navegación">
            Inicio&nbsp; / &nbsp;Mi cuenta&nbsp; / &nbsp;Mis pedidos
        </nav>
        <h1 class="mt-5 text-[30px] font-bold leading-9 text-slate-900">Mis pedidos</h1>
        <p class="mt-3 text-sm text-slate-500">Revisa tus compras, reservas y entregas desde un solo lugar.</p>

        <nav
            class="mt-6 flex flex-wrap gap-3 rounded-[13px] border border-slate-200 bg-white p-[13px]"
            aria-label="Filtrar pedidos"
        >
            @foreach ($filtros as $valor => $etiqueta)
                <a
                    href="{{ route('tienda.pedidos.index', array_merge(request()->except('page'), ['filtro' => $valor])) }}"
                    data-pedidos-filtro="{{ $valor }}"
                    @if ($filtro === $valor || ($valor === 'todos' && ! array_key_exists($filtro, $filtros)))
                        aria-current="page"
                    @endif
                    @class([
                        'rounded-[9px] px-7 py-[10px] text-center text-xs font-semibold transition-colors',
                        'bg-blue-600 text-white' => $filtro === $valor,
                        'bg-slate-100 text-slate-500 hover:bg-slate-200' => $filtro !== $valor,
                    ])
                >
                    {{ $etiqueta }}
                </a>
            @endforeach
        </nav>

        <form
            method="GET"
            action="{{ route('tienda.pedidos.index') }}"
            class="mt-[19px] flex flex-wrap items-center gap-4"
            data-pedidos-formulario
        >
            <input type="hidden" name="filtro" value="{{ $filtro }}">
            <label for="buscar-pedido" class="sr-only">Buscar por número de pedido</label>
            <input
                id="buscar-pedido"
                type="search"
                name="buscar"
                value="{{ request('buscar') }}"
                placeholder="Buscar por número de pedido…"
                class="
                    h-11 min-w-[220px] flex-1 rounded-[10px] border border-slate-200 bg-white px-4 text-xs
                    text-slate-900 placeholder:text-slate-500 focus:border-blue-600 focus:outline-none
                    focus:ring-2 focus:ring-blue-600/20
                "
            >
            <span class="text-xs font-medium text-slate-500">
                Mostrando {{ $compras->total() }} {{ $compras->total() === 1 ? 'pedido' : 'pedidos' }}
            </span>
            <label for="orden-pedidos" class="sr-only">Ordenar pedidos</label>
            <select
                id="orden-pedidos"
                name="orden"
                class="h-11 rounded-[10px] border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-900"
            >
                <option value="recientes" @selected(request('orden', 'recientes') === 'recientes')>
                    Más recientes primero
                </option>
                <option value="antiguos" @selected(request('orden') === 'antiguos')>Más antiguos primero</option>
            </select>
            <button
                class="h-11 rounded-[10px] bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700"
                data-pedidos-submit
            >
                Buscar
            </button>
        </form>
        <p class="sr-only" role="status" aria-live="polite" data-pedidos-estado></p>

        <div class="mt-[18px] space-y-4">
            @forelse ($compras as $compra)
                @php
                    $detalles = $compra->resumen_detalles;
                    $primero = $detalles->first();
                    $cantidad = $detalles->sum('cantidad');
                    $pagado = (float) $compra->monto_confirmado;
                    $saldo = max(0, (float) $compra->total - $pagado);
                    $tipo = $compra->id_vendedor !== null
                        ? 'Venta POS vinculada'
                        : ((float) $compra->anticipo > 0 ? 'Reserva web' : 'Compra web');
                    $colorEstado = match ($compra->estado) {
                        'ENTREGADO', 'DESPACHADO' => 'bg-emerald-50 text-emerald-700',
                        'CANCELADO' => 'bg-red-50 text-red-700',
                        'PENDIENTE', 'PENDIENTE_PAGO' => 'bg-amber-50 text-amber-700',
                        default => 'bg-blue-50 text-blue-700',
                    };
                @endphp
                <article class="rounded-[14px] border border-slate-200 bg-white p-4 shadow-[0_4px_13px_rgba(15,23,42,0.07)]">
                    <header class="flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-slate-200 pb-3">
                        <h2 class="text-base font-bold text-slate-900">Pedido {{ $compra->codigo_compra }}</h2>
                        <p class="flex-1 text-xs font-medium text-slate-500">
                            {{ $compra->fecha_hora?->format('d/m/Y') }} · {{ $tipo }}
                        </p>
                        <span class="rounded-full px-3 py-1.5 text-[11px] font-semibold {{ $colorEstado }}">
                            {{ $estados[$compra->estado] ?? $compra->estado }}
                        </span>
                    </header>
                    <div class="mt-3 flex flex-wrap items-center gap-4">
                        <div class="flex min-w-0 flex-1 items-center gap-4">
                            <div
                                class="
                                    flex h-[78px] w-[91px] shrink-0 items-center justify-center
                                    rounded-[9px] border border-slate-200 bg-slate-50
                                "
                            >
                                @if ($primero?->imagen)
                                    <img
                                        src="{{ $primero->imagen }}"
                                        alt=""
                                        class="h-full w-full rounded-[9px] object-contain"
                                    >
                                @else
                                    <span class="text-center text-xs text-slate-400">Sin imagen</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $primero?->producto }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $primero?->variante }}
                                    @if ($detalles->count() > 1)
                                        · y {{ $detalles->count() - 1 }} producto(s) más
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $cantidad }} {{ $cantidad === 1 ? 'producto' : 'productos' }} ·
                                    {{ $compra->modalidad_entrega === 'ENVIO' ? 'Envío' : 'Retiro en tienda' }}
                                </p>
                            </div>
                        </div>
                        <p class="text-xs font-semibold {{ $saldo > 0 ? 'text-amber-600' : 'text-emerald-700' }}">
                            @if ($compra->tiene_pago_pendiente)
                                Pago QR pendiente
                            @elseif ($saldo <= 0)
                                Pago completo · Bs {{ number_format($pagado, 2, ',', '.') }}
                            @elseif ($pagado > 0)
                                Pagado: Bs {{ number_format($pagado, 2, ',', '.') }} ·
                                Saldo: Bs {{ number_format($saldo, 2, ',', '.') }}
                            @else
                                Sin pago confirmado
                            @endif
                        </p>
                        <div class="min-w-[120px]">
                            <p class="text-[11px] font-semibold text-slate-500">TOTAL</p>
                            <p class="mt-1 text-[22px] font-bold text-slate-900">
                                Bs {{ number_format((float) $compra->total, 2, ',', '.') }}
                            </p>
                        </div>
                        <a
                            href="{{ route('tienda.pedidos.show', $compra->id) }}"
                            class="
                                rounded-[9px] bg-blue-600 px-7 py-3 text-center text-[13px] font-semibold
                                text-white hover:bg-blue-700
                            "
                        >
                            Ver detalle
                        </a>
                    </div>
                </article>
            @empty
                <div class="rounded-[14px] border border-slate-200 bg-white p-10 text-center shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">No se encontraron pedidos</h2>
                    <p class="mt-2 text-sm text-slate-500">Tus compras aparecerán aquí cuando estén disponibles.</p>
                </div>
            @endforelse
        </div>
        <div class="mt-5" data-pedidos-paginacion>
            {{ $compras->links('pagination.electrofix', ['nombreElementos' => 'pedidos']) }}
        </div>
    </section>
@endsection
