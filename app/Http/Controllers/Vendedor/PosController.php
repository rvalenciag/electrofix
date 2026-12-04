<?php

namespace App\Http\Controllers\Vendedor;

use App\Exceptions\DisponibilidadInsuficienteException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendedor\PosTicketRequest;
use App\Http\Requests\Vendedor\RegistrarVentaPosRequest;
use App\Services\Ventas\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request, PosService $pos): View
    {
        return view('vendedor.pos.index', $pos->datosPantalla(
            $request->user(),
            $request->only(['buscar', 'categoria', 'page']),
        ));
    }

    public function productos(Request $request, PosService $pos): JsonResponse
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $variantes = $pos->buscarVariantes($filtros);

        return response()->json([
            'html' => view('vendedor.pos.partials.productos', compact('variantes'))->render(),
            'pagination' => view('vendedor.pos.partials.paginacion', compact('variantes'))->render(),
            'cantidad' => $variantes->count(),
            'total' => $variantes->total(),
            'pagina' => $variantes->currentPage(),
            'ultimaPagina' => $variantes->lastPage(),
        ]);
    }

    public function cliente(Request $request, PosService $pos): JsonResponse
    {
        $datos = $request->validate([
            'codigo' => ['nullable', 'string', 'max:80'],
        ]);

        return response()->json($pos->buscarCliente((string) ($datos['codigo'] ?? '')));
    }

    public function ticket(PosTicketRequest $request, PosService $pos): RedirectResponse|JsonResponse
    {
        $datos = $request->validated();
        $accion = $datos['accion'];

        if ($accion === 'cliente') {
            $pos->guardarCodigoCliente($datos['codigo_cliente'] ?? null);
        } elseif ($accion === 'metodo') {
            $pos->guardarMetodoPago($datos['metodo_pago']);
        } else {
            $pos->actualizarTicket(
                $accion,
                isset($datos['variante_id']) ? (int) $datos['variante_id'] : null,
                isset($datos['cantidad']) ? (int) $datos['cantidad'] : null,
            );
        }

        if ($request->expectsJson()) {
            $pantalla = $pos->datosPantalla($request->user(), $request->only(['buscar', 'categoria']));

            return response()->json([
                'ticket' => view('vendedor.pos.partials.ticket', $pantalla)->render(),
                'revisionVenta' => view('vendedor.pos.partials.revision-venta', $pantalla)->render(),
                'total' => $pantalla['totalTexto'],
                'revision' => $pantalla['revision'],
                'nonce' => (string) Str::uuid(),
                'clienteNombre' => $pantalla['clienteNombre'],
            ]);
        }

        return redirect()
            ->route('vendedor.pos.index')
            ->with('status', $accion === 'cliente'
                ? 'Código de cliente actualizado.'
                : 'Ticket actualizado.');
    }

    public function store(
        RegistrarVentaPosRequest $request,
        PosService $pos,
    ): RedirectResponse|JsonResponse {
        try {
            $pos->registrarVenta(
                $request->user(),
                $request->validated(),
            );
        } catch (DisponibilidadInsuficienteException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'conflictos' => $exception->conflictos,
                    'nonce' => (string) Str::uuid(),
                ], 409);
            }

            return redirect()
                ->route('vendedor.pos.index')
                ->with('conflictosDisponibilidad', $exception->conflictos);
        }

        $mensaje = 'Venta confirmada y registrada correctamente.';
        $request->session()->flash('status', $mensaje);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('vendedor.pos.index'),
                'message' => $mensaje,
            ]);
        }

        return redirect()->route('vendedor.pos.index');
    }

    public function nuevaVenta(Request $request, PosService $pos): RedirectResponse
    {
        $pos->nuevaVenta();

        return redirect()
            ->route('vendedor.pos.index')
            ->with('status', 'Ticket listo para preparar otra venta.');
    }

    public function cancelar(Request $request, PosService $pos): RedirectResponse
    {
        $pos->nuevaVenta();

        return redirect()
            ->route('vendedor.pos.index')
            ->with('status', 'Venta cancelada. No se registraron cambios en el inventario.');
    }
}
