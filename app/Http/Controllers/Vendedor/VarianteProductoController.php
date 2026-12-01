<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendedor\GuardarVarianteRequest;
use App\Models\Producto;
use App\Services\Catalogo\CatalogoService;
use App\Services\Catalogo\VarianteProductoService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VarianteProductoController extends Controller
{
    public function store(
        GuardarVarianteRequest $request,
        int $producto,
        VarianteProductoService $varianteService,
    ): RedirectResponse {
        if (! Producto::query()->whereKey($producto)->exists()) {
            return $this->registroNoDisponible();
        }

        try {
            $variante = $varianteService->agregarVariante($producto, $request->validated());
        } catch (ModelNotFoundException) {
            return $this->registroNoDisponible();
        }

        return redirect()
            ->route('vendedor.catalogo.index')
            ->with('status', "Se agregó la variante «{$variante->nombre}» al producto.");
    }

    public function edit(
        int $producto,
        int $variante,
        CatalogoService $catalogoService,
    ): View|RedirectResponse {
        if (! $this->varianteExiste($producto, $variante)) {
            return $this->registroNoDisponible();
        }

        try {
            $datos = $catalogoService->datosEdicionVariante($producto, $variante);
        } catch (ModelNotFoundException) {
            return $this->registroNoDisponible();
        }

        return view('vendedor.catalogo.formulario', [
            ...$datos['datosFormulario'],
            'modo' => 'editar',
            'producto' => $datos['variante']->producto,
            'variante' => $datos['variante'],
            'valoresEspecificacion' => $datos['valoresEspecificacion'],
            'compatibilidades' => $datos['compatibilidades'],
            'action' => route('vendedor.variantes.update', [
                $producto,
                $variante,
            ]),
            'cancelarUrl' => route('vendedor.catalogo.index'),
        ]);
    }

    public function update(
        GuardarVarianteRequest $request,
        int $producto,
        int $variante,
        VarianteProductoService $varianteService,
    ): RedirectResponse {
        if (! $this->varianteExiste($producto, $variante)) {
            return $this->registroNoDisponible();
        }

        try {
            $varianteService->actualizar($producto, $variante, $request->validated());
        } catch (ModelNotFoundException) {
            return $this->registroNoDisponible();
        }

        return redirect()
            ->route('vendedor.catalogo.index')
            ->with('status', 'Se actualizaron los datos de la variante.');
    }

    public function baja(
        int $producto,
        int $variante,
        VarianteProductoService $varianteService,
    ): RedirectResponse {
        if (! $this->varianteExiste($producto, $variante)) {
            return $this->registroNoDisponible();
        }

        try {
            $varianteService->darDeBaja($producto, $variante);
        } catch (ModelNotFoundException) {
            return $this->registroNoDisponible();
        }

        return redirect()
            ->route('vendedor.catalogo.index')
            ->with('status', 'La variante dejó de ofrecerse en el catálogo.');
    }

    public function reactivar(
        int $producto,
        int $variante,
        VarianteProductoService $varianteService,
    ): RedirectResponse {
        if (! $this->varianteExiste($producto, $variante)) {
            return $this->registroNoDisponible();
        }

        try {
            $varianteService->reactivar($producto, $variante);
        } catch (ModelNotFoundException) {
            return $this->registroNoDisponible();
        }

        return redirect()
            ->route('vendedor.catalogo.index')
            ->with('status', 'La variante volvió a estar activa en el catálogo.');
    }

    private function varianteExiste(int $producto, int $variante): bool
    {
        return Producto::query()
            ->whereKey($producto)
            ->whereHas('variantes', fn ($consulta) => $consulta->whereKey($variante))
            ->exists();
    }

    private function registroNoDisponible(): RedirectResponse
    {
        return redirect()
            ->route('vendedor.catalogo.index')
            ->withErrors([
                'producto' => 'El producto o la variante ya no está disponible. Se actualizó el catálogo.',
            ]);
    }
}
