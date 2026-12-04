<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Exceptions\DisponibilidadInsuficienteException;
use App\Http\Requests\Tienda\IniciarCheckoutRequest;
use App\Services\Compras\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function show(Request $request): View|RedirectResponse
    {
        $resumen = $this->checkout->resumen($request);
        if ($resumen['items'] === []) {
            return redirect()->route('tienda.carrito.index')
                ->withErrors(['carrito' => 'Agrega productos antes de continuar con la compra.']);
        }
        if ($resumen['conflictos'] !== []) {
            return redirect()
                ->route('tienda.carrito.index')
                ->with('conflictosDisponibilidad', $resumen['conflictos']);
        }
        $this->checkout->guardarRevision($request, $resumen);

        return view('tienda.checkout.index', [
            'resumen' => $resumen,
            'plazoReserva' => $this->checkout->plazoVigenciaReserva(),
            'usuario' => $request->user(),
        ]);
    }

    public function store(IniciarCheckoutRequest $request): RedirectResponse
    {
        try {
            $compraId = $this->checkout->iniciar($request, $request->validated());
        } catch (DisponibilidadInsuficienteException $exception) {
            return redirect()
                ->route('tienda.carrito.index')
                ->with('conflictosDisponibilidad', $exception->conflictos);
        }

        return redirect()->route('tienda.carrito.pagos.show', $compraId)
            ->with('estado', 'Pedido preparado. El QR es de prueba y la confirmación es simulada; no se realiza un cobro real.');
    }

    public function pago(Request $request, int $compra): View
    {
        return view('tienda.pagos.show', [
            'pedido' => $this->checkout->compraPropietario(
                $compra,
                (int) $request->user()->getAuthIdentifier(),
            ),
        ]);
    }

    public function estado(Request $request, int $compra): JsonResponse
    {
        $pedido = $this->checkout->compraPropietario(
            $compra,
            (int) $request->user()->getAuthIdentifier(),
        );

        return response()->json([
            'compra' => $pedido->compra->estado,
            'pago' => $pedido->pago?->estado,
            'servidor' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function confirmar(Request $request, int $compra): RedirectResponse
    {
        $this->checkout->confirmar($compra, (int) $request->user()->getAuthIdentifier());

        return redirect()->route('tienda.carrito.pagos.show', $compra)
            ->with('estado', 'Simulación confirmada. No se realizó ningún cobro real.');
    }

    public function cancelar(Request $request, int $compra): RedirectResponse
    {
        $this->checkout->cancelar($compra, (int) $request->user()->getAuthIdentifier());

        return redirect()->route('tienda.carrito.pagos.show', $compra)
            ->with('estado', 'Pedido cancelado en ElectroFix. El QR de prueba del proveedor no se invalida y vencerá por sí solo.');
    }
}
