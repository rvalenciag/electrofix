<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Services\Ventas\ResumenDiarioVentasService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResumenDiarioController extends Controller
{
    public function index(Request $request, ResumenDiarioVentasService $resumen): View
    {
        $filtros = $request->validate([
            'fecha' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'por_pagina' => ['sometimes', 'required', 'integer', 'in:10,15,20'],
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);

        $hoy = CarbonImmutable::now(ResumenDiarioVentasService::ZONA_HORARIA_COMERCIAL)->startOfDay();
        $fecha = $filtros['fecha'] ?? $hoy->format('Y-m-d');
        $dia = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $fecha,
            ResumenDiarioVentasService::ZONA_HORARIA_COMERCIAL,
        );

        if ($dia->greaterThan($hoy)) {
            throw ValidationException::withMessages([
                'fecha' => 'Selecciona una jornada que no sea posterior a la fecha actual.',
            ]);
        }

        $porPagina = (int) ($filtros['por_pagina'] ?? 10);
        $datos = $resumen->consultar($dia, $porPagina);

        return view('vendedor.resumen_diario.index', [
            'fecha' => $dia,
            'fechaSeleccionada' => $dia->format('Y-m-d'),
            'fechaMaxima' => $hoy->format('Y-m-d'),
            'porPagina' => $porPagina,
            ...$datos,
        ]);
    }
}
