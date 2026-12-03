@extends('layouts.panel')

@section('title', 'Reportes')
@section('panel_heading', 'Reportes y estadísticas')

@section('content')
    @php
        $nombresVistas = [
            'resumen' => 'Resumen general',
            'ventas' => 'Ventas e ingresos',
            'productos' => 'Productos',
            'reservas' => 'Reservas',
            'inventario' => 'Inventario',
        ];
    @endphp

    <section class="reportes-page mx-auto w-full max-w-[1440px]" aria-label="Reportes y estadísticas">
        <nav
            aria-label="Pestañas de reportes"
            class="reportes-tabs mb-3 grid grid-cols-2 overflow-hidden rounded-[10px] border border-slate-300 bg-white sm:grid-cols-5"
        >
            @foreach ($nombresVistas as $clave => $nombre)
                <a
                    href="{{ route('admin.reportes.index', [
                        'vista' => $clave,
                        'periodo' => $filtros['periodo'],
                        'desde' => $filtros['desde'],
                        'hasta' => $filtros['hasta'],
                    ]) }}"
                    @if ($filtros['vista'] === $clave) aria-current="page" @endif
                    class="{{ $filtros['vista'] === $clave
                        ? 'reportes-tab-activa bg-blue-50 font-semibold text-blue-600'
                        : 'font-medium text-slate-500 hover:bg-slate-50' }} flex min-h-[47px] items-center justify-center px-3 text-center text-xs"
                >
                    {{ $nombre }}
                </a>
            @endforeach
        </nav>

        <form
            id="filtros-reportes"
            method="GET"
            action="{{ route('admin.reportes.index') }}"
            class="reportes-filtros mb-5 grid gap-3 rounded-[12px] border border-slate-300 bg-white p-3 shadow-[0_3px_11px_rgba(5,15,36,0.05)] sm:grid-cols-[auto_1fr_1fr_auto_auto] sm:items-center sm:gap-3"
        >
            <input type="hidden" name="vista" value="{{ $filtros['vista'] }}">
            <input type="hidden" name="buscar" value="{{ $filtros['buscar'] }}">
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                <span>Período:</span>
                <select
                    name="periodo"
                    class="h-[45px] rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-medium text-slate-900"
                >
                    <option value="diario" @selected($filtros['periodo'] === 'diario')>Diario</option>
                    <option value="semanal" @selected($filtros['periodo'] === 'semanal')>Semanal</option>
                    <option value="mensual" @selected($filtros['periodo'] === 'mensual')>Mensual</option>
                    <option value="rango" @selected($filtros['periodo'] === 'rango')>Rango</option>
                </select>
            </label>
            <label class="reportes-fecha">
                <span>Desde ·</span>
                <img src="{{ asset('images/reportes/calendario.svg') }}" alt="" width="19" height="19">
                <input
                    type="date"
                    name="desde"
                    value="{{ $filtros['desde'] }}"
                    aria-label="Fecha desde"
                    required
                >
            </label>
            <label class="reportes-fecha">
                <span>Hasta ·</span>
                <img src="{{ asset('images/reportes/calendario.svg') }}" alt="" width="19" height="19">
                <input
                    type="date"
                    name="hasta"
                    value="{{ $filtros['hasta'] }}"
                    aria-label="Fecha hasta"
                    required
                >
            </label>
            <button
                type="submit"
                class="inline-flex h-[45px] items-center justify-center rounded-lg bg-blue-600 px-5 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
            >
                Aplicar filtros
            </button>
            <button
                type="submit"
                formaction="{{ route('admin.reportes.exportar') }}"
                formmethod="GET"
                class="inline-flex h-[45px] items-center justify-center gap-3 rounded-lg border border-slate-300 bg-white px-5 text-xs font-semibold text-blue-600 hover:bg-blue-50 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600"
            >
                <img src="{{ asset('images/reportes/exportar.svg') }}" alt="" width="20" height="20">
                Exportar reporte actual
            </button>
        </form>

        @if ($errors->any())
            <div
                role="alert"
                class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                Revisa el período: las fechas deben ser válidas y la fecha inicial no puede ser posterior a la final.
            </div>
        @endif

        @include('administrador.reportes.partials.'.$filtros['vista'])
    </section>
@endsection
