<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendedor\GuardarProductoRequest;
use App\Http\Requests\Vendedor\GuardarVarianteRequest;
use App\Models\Producto;
use App\Services\Catalogo\CatalogoService;
use App\Services\Catalogo\VarianteProductoService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(
        Request $request,
        CatalogoService $catalogoService,
    ): View|RedirectResponse {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:160'],
            'categoria' => ['nullable', 'integer', 'min:1', 'max:32767', 'exists:categoria_producto,id'],
            'marca' => ['nullable', 'integer', 'min:1', 'max:32767', 'exists:marca,id'],
            'estado' => ['nullable', Rule::in(['todos', 'ACTIVO', 'INACTIVO'])],
            'por_pagina' => ['sometimes', 'integer', Rule::in([10, 15, 20])],
        ]);
        $datos = $catalogoService->listar($filtros);
        $confirmarBajaId = $request->integer('confirmar_baja');

        $datos['varianteAEliminar'] = $confirmarBajaId > 0
            ? $catalogoService->varianteParaConfirmar($confirmarBajaId)
            : null;

        if ($confirmarBajaId > 0 && ! $datos['varianteAEliminar']) {
            return redirect()
                ->route('vendedor.catalogo.index', $request->except('confirmar_baja'))
                ->withErrors([
                    'producto' => 'El artículo ya no está disponible. Se actualizó el catálogo.',
                ]);
        }

        return view('vendedor.catalogo.index', $datos);
    }

    public function create(
        Request $request,
        CatalogoService $catalogoService,
    ): View {
        $productoExistenteId = (int) $request->session()->getOldInput('producto_existente_id');

        return view('vendedor.catalogo.formulario', [
            ...$catalogoService->datosFormulario(),
            'modo' => 'crear',
            'producto' => null,
            'productoInicial' => $productoExistenteId > 0
                ? $catalogoService->productoSugerido($productoExistenteId)
                : null,
            'variante' => null,
            'valoresEspecificacion' => [],
            'compatibilidades' => [],
            'action' => route('vendedor.catalogo.store'),
            'cancelarUrl' => route('vendedor.catalogo.index'),
        ]);
    }

    public function sugerencias(
        Request $request,
        CatalogoService $catalogoService,
    ): JsonResponse {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:160'],
        ]);

        return response()->json(
            $catalogoService->sugerencias($datos['nombre']),
        );
    }

    public function store(
        GuardarVarianteRequest $request,
        VarianteProductoService $varianteService,
    ): RedirectResponse {
        $variante = $varianteService->crearProductoConVariante($request->validated());

        return redirect()
            ->route('vendedor.catalogo.index')
            ->with('status', "Se registró «{$variante->producto->nombre}» en el catálogo.");
    }

    public function edit(
        int $producto,
        CatalogoService $catalogoService,
    ): View|RedirectResponse {
        $modelo = Producto::query()->find($producto);

        if (! $modelo) {
            return $this->productoNoDisponible();
        }

        $compatibilidades = $catalogoService->compatibilidadesProducto($modelo->id);

        return view('vendedor.catalogo.producto_editar', [
            ...$catalogoService->datosFormulario(),
            'producto' => $modelo->load('categoria'),
            'compatibilidades' => $compatibilidades,
        ]);
    }

    public function update(
        GuardarProductoRequest $request,
        int $producto,
        CatalogoService $catalogoService,
    ): RedirectResponse {
        if (! Producto::query()->whereKey($producto)->exists()) {
            return $this->productoNoDisponible();
        }

        try {
            $catalogoService->actualizarProducto($producto, $request->validated());
        } catch (ModelNotFoundException) {
            return $this->productoNoDisponible();
        }

        return redirect()
            ->route('vendedor.catalogo.index')
            ->with('status', 'Se actualizaron los datos del producto y sus variantes asociadas.');
    }

    private function productoNoDisponible(): RedirectResponse
    {
        return redirect()
            ->route('vendedor.catalogo.index')
            ->withErrors([
                'producto' => 'El producto solicitado ya no está disponible. Se actualizó el catálogo.',
            ]);
    }
}
