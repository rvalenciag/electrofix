<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendedor\RegistrarCambioProductoRequest;
use App\Services\Cambios\GestionCambiosService;
use App\Services\Compras\GestionPedidosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CambiosController extends Controller
{
    public function index(Request $request, GestionCambiosService $cambios): View
    {
        $filtros = $request->validate([
            'codigo_compra' => ['nullable', 'string', 'max:16'],
            'buscar' => ['nullable', 'string', 'max:120'],
            'canal' => ['nullable', Rule::in(['todos', 'web', 'pos'])],
            'por_pagina' => ['sometimes', 'integer', Rule::in([10, 15, 20])],
            'estado' => [
                'nullable',
                Rule::in(['todos', ...array_keys(GestionPedidosService::estados())]),
            ],
            'unidades' => ['sometimes', 'array', 'max:100'],
            'unidades.*' => ['integer', 'min:0', 'max:100'],
            'reemplazos' => ['sometimes', 'array', 'max:100'],
            'reemplazos.*' => ['sometimes', 'array', 'max:100'],
            'reemplazos.*.*' => ['nullable', 'integer', 'min:1'],
            'condiciones' => ['sometimes', 'array', 'max:100'],
            'condiciones.*' => ['sometimes', 'array', 'max:100'],
            'condiciones.*.*' => ['nullable', 'in:APTO,DEFECTO_ORIGEN'],
            'buscar_reemplazo' => ['sometimes', 'array', 'max:100'],
            'buscar_reemplazo.*' => ['sometimes', 'array', 'max:100'],
            'buscar_reemplazo.*.*' => ['nullable', 'string', 'max:120'],
            'cobro' => ['sometimes', 'accepted'],
        ]);

        return view('vendedor.cambios.index', [
            ...$cambios->datosPantalla($filtros),
            'filtros' => $filtros,
            'nonce' => (string) Str::uuid(),
        ]);
    }

    public function buscarReemplazos(
        Request $request,
        GestionCambiosService $cambios,
    ): JsonResponse {
        $datos = $request->validate([
            'codigo_compra' => ['required', 'string', 'max:16'],
            'id_detalle_compra' => ['required', 'integer', 'min:1'],
            'buscar' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        return response()->json(
            $cambios->sugerenciasReemplazo(
                $datos['codigo_compra'],
                (int) $datos['id_detalle_compra'],
                $datos['buscar'],
            ),
        );
    }

    public function store(
        RegistrarCambioProductoRequest $request,
        GestionCambiosService $cambios,
    ): RedirectResponse {
        $resultado = $cambios->registrar(
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route('vendedor.cambios.index')
            ->with('status', $resultado['mensaje']);
    }
}
