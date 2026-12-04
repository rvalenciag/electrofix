<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Services\Ventas\ResumenDiarioVentasService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResumenDiarioController extends Controller
{
    public function index(
        Request $request,
        ResumenDiarioVentasService $resumen,
    ): View|Response {
        $filtros = $request->validate([
            'fecha' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'por_pagina' => ['sometimes', 'required', 'integer', 'in:10,15,20'],
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
            'buscar' => ['sometimes', 'nullable', 'string', 'max:160'],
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
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $datos = $resumen->consultar($dia, $porPagina, $buscar);

        $vista = view('vendedor.resumen_diario.index', [
            'fecha' => $dia,
            'fechaSeleccionada' => $dia->format('Y-m-d'),
            'fechaMaxima' => $hoy->format('Y-m-d'),
            'porPagina' => $porPagina,
            'buscar' => $buscar,
            ...$datos,
        ]);

        if ($request->headers->has('X-Resumen-Partial')) {
            return response($vista->render(), 200)
                ->header('Content-Type', 'text/html; charset=UTF-8');
        }

        return $vista;
    }

    public function detalle(int $compra, ResumenDiarioVentasService $resumen): Response
    {
        return response()->view(
            'vendedor.resumen_diario.partials.detalle',
            $resumen->detalle($compra),
        );
    }

    public function comprobante(int $compra, ResumenDiarioVentasService $resumen): View
    {
        return view(
            'vendedor.resumen_diario.comprobante',
            $resumen->comprobante($compra),
        );
    }
}
