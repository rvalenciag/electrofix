@extends('layouts.comprobante')

@section('content')
    @include('vendedor.pos.partials.comprobante', [
        'comprobante' => $comprobante,
        'detallesComprobante' => $detallesComprobante,
    ])
@endsection

@push('scripts')
    @vite('resources/js/resumen-diario.js')
@endpush
