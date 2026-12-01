<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrador\ActualizarPlazoReservaRequest;
use App\Http\Requests\Administrador\ActualizarStockMinimoRequest;
use App\Services\Administrador\ConfiguracionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfiguracionController extends Controller
{
    public function index(Request $request, ConfiguracionService $configuracionService): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:todos,sin_configurar,configurados'],
            'por_pagina' => ['nullable', 'integer', 'in:10,15,20'],
            'page' => ['nullable', 'integer', 'min:1'],
            'editar_stock_minimo' => ['nullable', 'integer', 'min:1'],
        ]);

        $filtros['estado'] ??= 'sin_configurar';
        $filtros['por_pagina'] ??= 10;

        return view('administrador.configuracion.index', [
            ...$configuracionService->datosPantalla($filtros),
            'editarStockMinimoId' => $request->integer('editar_stock_minimo') ?: null,
        ]);
    }

    public function actualizarPlazo(
        ActualizarPlazoReservaRequest $request,
        ConfiguracionService $configuracionService,
    ): RedirectResponse {
        $configuracionService->actualizarPlazo(
            (int) $request->validated('plazo_vigencia_reserva'),
        );

        return redirect()
            ->route('admin.configuracion.index')
            ->with('status', 'El plazo de vigencia de las reservas se actualizó correctamente.');
    }

    public function actualizarStockMinimo(
        ActualizarStockMinimoRequest $request,
        int $variante,
        ConfiguracionService $configuracionService,
    ): RedirectResponse {
        $datos = $request->validated();

        $configuracionService->actualizarStockMinimo($variante, (int) $datos['stock_minimo']);

        $filtros = array_filter([
            'buscar' => $datos['buscar'] ?? null,
            'estado' => $datos['estado'] ?? 'sin_configurar',
            'por_pagina' => $datos['por_pagina'] ?? 10,
            'page' => $datos['page'] ?? null,
        ], fn ($valor) => $valor !== null && $valor !== '');

        return redirect()
            ->route('admin.configuracion.index', $filtros)
            ->with('status', 'El stock mínimo se actualizó correctamente.');
    }
}
