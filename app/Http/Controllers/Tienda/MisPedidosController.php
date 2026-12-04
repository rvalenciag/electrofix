<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tienda\SolicitarEnvioPedidoRequest;
use App\Services\Compras\MisPedidosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MisPedidosController extends Controller
{
    public function __construct(private readonly MisPedidosService $pedidos) {}

    public function index(Request $request): View
    {
        return view('tienda.pedidos.index', [
            'compras' => $this->pedidos->listado(
                (int) $request->user()->getAuthIdentifier(),
                $request->string('filtro')->toString(),
                trim($request->string('buscar')->toString()),
                $request->string('orden')->toString(),
            ),
        ]);
    }

    public function show(Request $request, int $compra): View
    {
        return view('tienda.pedidos.show', [
            'pedido' => $this->pedidos->detalle($compra, (int) $request->user()->getAuthIdentifier()),
        ]);
    }

    public function confirmarRecepcion(Request $request, int $compra): RedirectResponse
    {
        $this->pedidos->confirmarRecepcion($compra, (int) $request->user()->getAuthIdentifier());

        return redirect()->route('tienda.pedidos.show', $compra)
            ->with('estado', 'Recepción confirmada. El pedido figura como entregado.');
    }

    public function solicitarEnvio(SolicitarEnvioPedidoRequest $request, int $compra): RedirectResponse
    {
        $this->pedidos->solicitarEnvio(
            $compra,
            (int) $request->user()->getAuthIdentifier(),
            $request->validated('direccion'),
        );

        return redirect()->route('tienda.pedidos.show', $compra)
            ->with(
                'estado',
                'Solicitud registrada. La coordinación y el costo del envío se gestionan fuera de la plataforma.',
            );
    }

    public function iniciarPagoSaldo(Request $request, int $compra): RedirectResponse
    {
        $this->pedidos->iniciarPagoSaldo($compra, (int) $request->user()->getAuthIdentifier());

        return redirect()->route('tienda.pedidos.pago-saldo.show', $compra)
            ->with('estado', 'Se generó un QR de prueba para liquidar el saldo. La confirmación es simulada y no se realizó ningún cobro real.');
    }

    public function pagoSaldo(Request $request, int $compra): View
    {
        return view('tienda.pagos.show', [
            'pedido' => $this->pedidos->detallePagoSaldo(
                $compra,
                (int) $request->user()->getAuthIdentifier(),
            ),
            'tipoPago' => 'saldo',
        ]);
    }

    public function confirmarPagoSaldo(Request $request, int $compra): RedirectResponse
    {
        $this->pedidos->confirmarPagoSaldo($compra, (int) $request->user()->getAuthIdentifier());

        return redirect()->route('tienda.pedidos.show', $compra)
            ->with('estado', 'Simulación confirmada. No se realizó ningún cobro real.');
    }
}
