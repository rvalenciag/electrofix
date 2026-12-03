<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use App\Services\Compras\GestionPedidosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PedidosController extends Controller
{
    public function index(Request $request, GestionPedidosService $pedidos): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'estado' => [
                'nullable',
                Rule::in([
                    'todos',
                    'PENDIENTE_PAGO',
                    'PENDIENTE',
                    'EN_PREPARACION',
                    'LISTO_PARA_RETIRO',
                    'DESPACHADO',
                    'ENTREGADO',
                    'CANCELADO',
                ]),
            ],
            'modalidad' => ['nullable', Rule::in(['todas', 'RETIRO', 'ENVIO'])],
            'orden' => ['nullable', Rule::in(['recientes', 'antiguos'])],
            'filtro' => ['nullable', Rule::in(['todos', 'compras', 'reservas', 'saldo', 'por_entregar'])],
        ]);

        return view('vendedor.pedidos.index', [
            'compras' => $pedidos->listado($filtros),
            'estados' => GestionPedidosService::estados(),
            'indicadores' => $pedidos->indicadores(),
        ]);
    }

    public function show(int $compra, GestionPedidosService $pedidos): View
    {
        return view('vendedor.pedidos.show', [
            'pedido' => $pedidos->detalle($compra),
            'estados' => GestionPedidosService::estados(),
        ]);
    }

    public function operar(
        Request $request,
        int $compra,
        GestionPedidosService $pedidos,
    ): RedirectResponse {
        $datos = $request->validate([
            'operacion' => [
                'required',
                Rule::in([
                    'preparar',
                    'listo',
                    'entregar',
                    'despachar',
                    'pago_saldo',
                    'reactivar',
                ]),
            ],
            'metodo_pago' => ['required_if:operacion,pago_saldo', Rule::in(['EFECTIVO', 'QR'])],
        ]);

        $pedidos->operar(
            $compra,
            (string) $datos['operacion'],
            $request->user()->id,
            (string) ($datos['metodo_pago'] ?? ''),
            $request->user()->rol === 'ADMINISTRADOR',
        );

        return redirect()
            ->route('vendedor.pedidos.show', $compra)
            ->with('estado', 'La operación se realizó correctamente.');
    }
}
