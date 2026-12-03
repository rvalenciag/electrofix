<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tienda\ActualizarCarritoRequest;
use App\Http\Requests\Tienda\AgregarCarritoRequest;
use App\Services\Carrito\CarritoService;
use App\Services\Catalogo\CatalogoPublicoService;
use App\Services\Compras\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarritoController extends Controller
{
    public function __construct(
        private readonly CarritoService $carrito,
        private readonly CatalogoPublicoService $catalogo,
        private readonly CheckoutService $checkout,
    ) {}

    public function index(Request $request): View
    {
        $carrito = $this->carrito->datos($request);

        return view('tienda.carrito.index', [
            'carrito' => $carrito,
            'pedidoPendiente' => $this->checkout->pedidoPendiente(
                (int) $request->user()->getAuthIdentifier(),
            ),
            'recomendaciones' => $this->catalogo->recomendaciones(
                array_filter(array_column($carrito['items'], 'producto_id')),
            ),
        ]);
    }

    public function store(AgregarCarritoRequest $request): JsonResponse|RedirectResponse
    {
        $varianteId = (int) $request->validated('variante');
        $carrito = $this->carrito->agregar(
            $request,
            $varianteId,
            (int) $request->validated('cantidad'),
        );

        $mensaje = 'Producto agregado al carrito.';

        if ($request->expectsJson()) {
            return response()->json([
                'carrito' => $carrito,
                'mensaje' => $mensaje,
            ]);
        }

        $lineaAgregada = collect($carrito['items'])
            ->firstWhere('id', $varianteId);
        $productoId = $lineaAgregada['producto_id'] ?? null;

        if (! $productoId) {
            return redirect()
                ->route('tienda.catalogo.index')
                ->with('estado', $mensaje);
        }

        return redirect()
            ->route('tienda.catalogo.show', [
                'producto' => $productoId,
                'variante' => $varianteId,
            ])
            ->with('estado', $mensaje);
    }

    public function update(ActualizarCarritoRequest $request, int $variante): JsonResponse|RedirectResponse
    {
        $carrito = $this->carrito->actualizar(
            $request,
            $variante,
            (int) $request->validated('cantidad'),
        );

        return $this->responder($request, $carrito, 'Cantidad actualizada.');
    }

    public function destroy(Request $request, int $variante): JsonResponse|RedirectResponse
    {
        $carrito = $this->carrito->eliminar($request, $variante);

        return $this->responder($request, $carrito, 'Producto eliminado del carrito.');
    }

    private function responder(Request $request, array $carrito, string $mensaje): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'carrito' => $carrito,
                'mensaje' => $mensaje,
            ]);
        }

        return redirect()
            ->route('tienda.carrito.index')
            ->with('estado', $mensaje);
    }
}
