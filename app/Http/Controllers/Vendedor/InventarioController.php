<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendedor\RegistrarMovimientoInventarioRequest;
use App\Services\Inventario\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventarioController extends Controller
{
    public function index(Request $request, InventarioService $inventarioService): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:160'],
            'categoria' => ['nullable', 'integer', 'min:1', 'max:32767', 'exists:categoria_producto,id'],
            'estado' => [
                'nullable',
                Rule::in(['todos', 'ACTIVO', 'INACTIVO', 'stock_bajo', 'agotado']),
            ],
            'orden' => ['nullable', Rule::in(['nombre', 'stock_menor', 'stock_mayor'])],
            'por_pagina' => ['sometimes', 'integer', Rule::in([10, 15, 20])],
            'page' => ['nullable', 'integer', 'min:1'],
            'movimiento' => ['nullable', 'integer', 'min:1', 'exists:variante_producto,id'],
        ]);
        $filtros['estado'] ??= 'todos';
        $filtros['orden'] ??= 'nombre';
        $filtros['por_pagina'] ??= 10;

        return view('vendedor.inventario.index', [
            ...$inventarioService->datosPantalla($filtros),
            'filtros' => $filtros,
            'varianteMovimiento' => isset($filtros['movimiento'])
                ? $inventarioService->varianteParaMovimiento((int) $filtros['movimiento'])
                : null,
        ]);
    }

    public function store(
        RegistrarMovimientoInventarioRequest $request,
        int $variante,
        InventarioService $inventarioService,
    ): RedirectResponse {
        $datos = $request->validated();
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:160'],
            'categoria' => ['nullable', 'integer', 'min:1', 'max:32767', 'exists:categoria_producto,id'],
            'estado' => [
                'nullable',
                Rule::in(['todos', 'ACTIVO', 'INACTIVO', 'stock_bajo', 'agotado']),
            ],
            'orden' => ['nullable', Rule::in(['nombre', 'stock_menor', 'stock_mayor'])],
            'por_pagina' => ['sometimes', 'integer', Rule::in([10, 15, 20])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $inventarioService->registrarMovimientos(
            $variante,
            $datos,
            (int) $request->user()->id,
        );

        return redirect()
            ->route('vendedor.inventario.index', array_filter(
                $filtros,
                fn ($valor) => $valor !== null && $valor !== '',
            ))
            ->with('status', 'Los movimientos de inventario se registraron correctamente.');
    }
}
