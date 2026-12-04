<?php

namespace App\Services\Compras;

use App\Services\Inventario\InventarioService;
use App\Services\Pagos\ProveedorPagoQr;
use App\Support\ImagenProducto;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly InventarioService $inventario,
        private readonly ProveedorPagoQr $proveedorQr,
    ) {}

    public function resumen(Request $request): array
    {
        $lineas = $this->lineasSesion($request);

        if ($lineas === []) {
            return ['items' => [], 'total_centavos' => 0];
        }

        $variantes = $this->inventario->consultaDisponibilidad()
            ->with(['producto', 'marca', 'imagenes'])
            ->whereIn('variante_producto.id', array_keys($lineas))
            ->get()
            ->keyBy('id');
        $items = [];
        $total = 0;

        foreach ($lineas as $varianteId => $cantidad) {
            $variante = $variantes->get($varianteId);

            if (! $variante || $variante->estado !== 'ACTIVO' || $variante->producto?->estado !== 'ACTIVO') {
                throw ValidationException::withMessages([
                    'carrito' => 'Uno o más productos ya no están disponibles. Revisa el carrito.',
                ]);
            }

            $precioCentavos = $this->centavos((string) $variante->precio);
            $subtotalCentavos = $precioCentavos * $cantidad;
            $total += $subtotalCentavos;
            $items[] = [
                'id' => (int) $varianteId,
                'nombre' => $variante->nombre,
                'producto' => $variante->producto->nombre,
                'codigo' => $variante->codigo,
                'imagen' => ImagenProducto::url($variante->imagenes->first()?->ruta_url),
                'cantidad' => $cantidad,
                'precio_centavos' => $precioCentavos,
                'subtotal_centavos' => $subtotalCentavos,
                'precio' => $this->decimal($precioCentavos),
                'precio_texto' => $this->formato($precioCentavos),
                'subtotal_texto' => $this->formato($subtotalCentavos),
                'disponibles' => (int) $variante->unidades_disponibles,
            ];
        }

        return [
            'items' => $items,
            'total_centavos' => $total,
            'total_texto' => $this->formato($total),
            'conflictos' => $this->inventario->conflictosDisponibilidad($lineas),
        ];
    }

    public function plazoVigenciaReserva(): ?int
    {
        $plazo = DB::table('configuracion')->where('id', 1)->value('plazo_vigencia_reserva');

        return $plazo === null ? null : (int) $plazo;
    }

    public function guardarRevision(Request $request, array $resumen): void
    {
        $lineas = [];
        foreach ($resumen['items'] as $item) {
            $lineas[$item['id']] = [
                'cantidad' => $item['cantidad'],
                'precio_centavos' => $item['precio_centavos'],
            ];
        }
        ksort($lineas, SORT_NUMERIC);
        $request->session()->put('tienda.checkout_revision', [
            'cliente_id' => $request->user()->getAuthIdentifier(),
            'lineas' => $lineas,
            'nonce' => bin2hex(random_bytes(32)),
        ]);
    }

    public function iniciar(Request $request, array $datos): int
    {
        $this->proveedorQr->verificarHabilitacion();
        $clienteId = (int) $request->user()->getAuthIdentifier();
        $identificador = hash_hmac('sha256', $clienteId.':'.$datos['nonce'], (string) config('app.key'));
        $existente = $this->compraPorSolicitud($clienteId, $identificador);
        if ($existente !== null) {
            return $existente;
        }
        $lineas = $this->lineasSesion($request);

        if ($lineas === []) {
            throw ValidationException::withMessages(['carrito' => 'El carrito está vacío.']);
        }

        $revision = $request->session()->get('tienda.checkout_revision');
        $lineasRevision = $revision['lineas'] ?? [];
        ksort($lineasRevision, SORT_NUMERIC);
        $lineasActuales = $lineas;
        ksort($lineasActuales, SORT_NUMERIC);
        if (($revision['cliente_id'] ?? null) !== $request->user()->getAuthIdentifier()
            || ! hash_equals((string) ($revision['nonce'] ?? ''), $datos['nonce'])
            || array_column($lineasRevision, 'cantidad') !== array_values($lineasActuales)
            || array_keys($lineasRevision) !== array_keys($lineasActuales)) {
            throw ValidationException::withMessages([
                'carrito' => 'El carrito cambió desde la revisión. Revisa el checkout nuevamente.',
            ]);
        }

        $ids = array_map('intval', array_keys($lineas));
        sort($ids, SORT_NUMERIC);

        $resultado = DB::transaction(function () use ($request, $datos, $lineas, $ids, $lineasRevision, $clienteId, $identificador): array {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['checkout:'.$identificador]);
            $existente = $this->compraPorSolicitud($clienteId, $identificador);
            if ($existente !== null) {
                return ['id' => $existente, 'creada' => false];
            }

            DB::table('variante_producto')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $actuales = $this->inventario->consultaDisponibilidad()
                ->with('producto')
                ->whereIn('variante_producto.id', $ids)
                ->orderBy('variante_producto.id')
                ->get()
                ->keyBy('id');
            $totalCentavos = 0;
            $capturas = [];
            $conflictos = [];

            foreach ($ids as $id) {
                $variante = $actuales->get($id);
                $cantidad = $lineas[$id];

                if (! $variante
                    || $variante->estado !== 'ACTIVO'
                    || $variante->producto?->estado !== 'ACTIVO') {
                    throw ValidationException::withMessages([
                        'carrito' => 'Uno o más productos ya no están disponibles. Revisa el carrito.',
                    ]);
                }

                if ((int) $variante->unidades_disponibles < $cantidad) {
                    $conflictos[] = [
                        'producto' => $variante->producto->nombre,
                        'variante' => $variante->nombre,
                        'solicitadas' => $cantidad,
                        'disponibles' => max(0, (int) $variante->unidades_disponibles),
                    ];
                }

                $precioCentavos = $this->centavos((string) $variante->precio);
                $capturas[$id] = [
                    'cantidad' => $cantidad,
                    'precio_centavos' => $precioCentavos,
                ];
                if (($lineasRevision[$id]['precio_centavos'] ?? null) !== $precioCentavos) {
                    throw ValidationException::withMessages([
                        'carrito' => 'El precio de un artículo cambió. Revisa el checkout nuevamente.',
                    ]);
                }
                $totalCentavos += $precioCentavos * $cantidad;
            }

            if ($conflictos !== []) {
                throw new \App\Exceptions\DisponibilidadInsuficienteException($conflictos);
            }

            $anticipoCentavos = $datos['modalidad_compra'] === 'RESERVA'
                ? (int) round($totalCentavos * 0.5, 0, PHP_ROUND_HALF_UP)
                : 0;
            $montoPago = $datos['modalidad_compra'] === 'RESERVA'
                ? $anticipoCentavos
                : $totalCentavos;

            if ($totalCentavos <= 0 || $montoPago <= 0 || $anticipoCentavos >= $totalCentavos) {
                throw ValidationException::withMessages([
                    'carrito' => 'El total no permite generar un pago inicial válido. Revisa el carrito.',
                ]);
            }

            if ($datos['modalidad_compra'] === 'RESERVA'
                && ! DB::table('configuracion')->where('id', 1)->exists()) {
                throw ValidationException::withMessages([
                    'carrito' => 'No está configurado el plazo de vigencia de reservas.',
                ]);
            }

            $compraId = (int) DB::table('compra')->insertGetId([
                'anticipo' => $this->decimal($anticipoCentavos),
                'total' => $this->decimal($totalCentavos),
                'estado' => 'PENDIENTE_PAGO',
                'modalidad_entrega' => $datos['modalidad_entrega'],
                'datos_envio' => $datos['modalidad_entrega'] === 'ENVIO'
                    ? trim($datos['datos_envio'])
                    : null,
                'id_vendedor' => null,
                'id_cliente' => $request->user()->getAuthIdentifier(),
            ]);

            foreach ($capturas as $indice => $linea) {
                DB::table('detalle_compra')->insert([
                    'id_compra' => $compraId,
                    'id_detalle' => array_search($indice, $ids, true) + 1,
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario' => $this->decimal($linea['precio_centavos']),
                    'id_variante_producto' => $indice,
                ]);
            }

            $orderId = 'EFX-'.substr(hash('sha256', $identificador), 0, 60);
            $checkout = $this->proveedorQr->generar(
                $orderId,
                $montoPago,
                route('tienda.pedidos.show', $compraId),
                route('tienda.pedidos.show', $compraId),
            );
            DB::table('pago')->insert([
                'monto' => $this->decimal($montoPago),
                'metodo_pago' => 'QR',
                'estado' => 'PENDIENTE',
                'fecha_vencimiento_qr' => $checkout['vence'],
                'proveedor_qr' => $this->proveedorQr->nombre(),
                'qr_order_id' => $this->proveedorQr->nombre() === 'pagosya_sandbox'
                    ? $orderId
                    : null,
                'qr_checkout_id' => $checkout['checkout_id'],
                'qr_data_url' => $checkout['data_url'],
                'id_compra' => $compraId,
            ]);
            $accionQrGenerado = $this->proveedorQr->nombre() === 'pagosya_sandbox'
                ? 'QR_PAGOSYA_GENERADO'
                : 'QR_SIMULADO_GENERADO';
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => $accionQrGenerado,
                'detalle' => 'QR de prueba generado; la confirmación es simulada. Referencia: '.$checkout['referencia'],
                'id_compra' => $compraId,
                'id_usuario' => $request->user()->getAuthIdentifier(),
            ]);
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => 'CHECKOUT_SOLICITUD',
                'detalle' => $identificador,
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);

            return ['id' => $compraId, 'creada' => true];
        }, 1);

        if (! $resultado['creada']) {
            return $resultado['id'];
        }

        $carrito = $request->session()->get('tienda.carrito', []);
        if (($carrito['cliente_id'] ?? null) === $request->user()->getAuthIdentifier()) {
            foreach ($lineas as $id => $cantidad) {
                $actual = $carrito['lineas'][$id] ?? null;
                if (! is_int($actual)) {
                    continue;
                }

                $restante = $actual - $cantidad;
                if ($restante > 0) {
                    $carrito['lineas'][$id] = $restante;
                } else {
                    unset($carrito['lineas'][$id]);
                }
            }
            $request->session()->put('tienda.carrito', $carrito);
        }
        $request->session()->forget('tienda.checkout_revision');

        return $resultado['id'];
    }

    public function confirmar(int $compraId, int $clienteId): void
    {
        $this->proveedorQr->verificarConfirmacionSimulada();
        abort_unless(
            $this->esCompraSimuladaDelCliente($compraId, $clienteId),
            404,
        );
        $detalles = DB::table('detalle_compra')
            ->where('id_compra', $compraId)
            ->orderBy('id_variante_producto')
            ->get();
        $ids = $detalles->pluck('id_variante_producto')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($compraId, $clienteId, $detalles, $ids): void {
            DB::table('variante_producto')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            $compra = DB::table('compra')
                ->where('id', $compraId)
                ->lockForUpdate()
                ->first();
            $pago = DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'PENDIENTE')
                ->lockForUpdate()
                ->first();

            if (! $compra || (int) $compra->id_cliente !== $clienteId) {
                abort(404);
            }
            if ($compra->estado !== 'PENDIENTE_PAGO' || ! $pago) {
                throw ValidationException::withMessages(['pago' => 'Este pago ya no está pendiente.']);
            }
            if (now()->greaterThan((new Carbon($pago->fecha_vencimiento_qr))->addMinutes(2))) {
                throw ValidationException::withMessages(['pago' => 'El QR expiró. El pedido se cancelará al procesar su vencimiento.']);
            }

            $actuales = $this->inventario->consultaDisponibilidad()
                ->with('producto')
                ->whereIn('variante_producto.id', $ids)
                ->get()
                ->keyBy('id');

            foreach ($detalles as $detalle) {
                $variante = $actuales->get($detalle->id_variante_producto);
                if (! $variante
                    || $variante->estado !== 'ACTIVO'
                    || $variante->producto?->estado !== 'ACTIVO'
                    || (int) $variante->unidades_disponibles < 0) {
                    throw ValidationException::withMessages(['pago' => 'No se pudo confirmar la disponibilidad del pedido.']);
                }
            }

            $reserva = (float) $compra->anticipo > 0;
            $fechaConfirmacion = now();
            DB::table('pago')->where('id', $pago->id)->update([
                'estado' => 'CONFIRMADO',
                'fecha_hora_confirmacion' => $fechaConfirmacion,
            ]);
            $plazo = $reserva
                ? (int) DB::table('configuracion')->where('id', 1)->value('plazo_vigencia_reserva')
                : null;
            if ($reserva && $plazo < 1) {
                throw ValidationException::withMessages([
                    'pago' => 'No está configurado el plazo de vigencia de reservas.',
                ]);
            }
            DB::table('compra')->where('id', $compraId)->update([
                'estado' => 'PENDIENTE',
                'fecha_hora_vencimiento' => $reserva ? $fechaConfirmacion->copy()->addHours($plazo) : null,
            ]);

            foreach ($detalles as $detalle) {
                $movimientoId = DB::table('movimiento_stock')->insertGetId([
                    'cantidad' => -$detalle->cantidad,
                    'motivo' => $reserva ? 'RESERVA' : 'VENTA_WEB',
                    'id_variante_producto' => $detalle->id_variante_producto,
                    'id_compra' => $compraId,
                    'id_detalle_compra' => $detalle->id_detalle,
                ]);
                DB::table('bitacora')->insert([
                    'modulo' => 'PAGOS',
                    'accion' => 'PAGO_QR_SIMULADO_CONFIRMADO',
                    'detalle' => 'SIMULACIÓN — no se realiza ningún cobro real.',
                    'id_compra' => $compraId,
                    'id_usuario' => $clienteId,
                    'id_movimiento_stock' => $movimientoId,
                ]);
            }
        }, 3);
    }

    public function cancelar(int $compraId, int $clienteId): void
    {
        abort_unless(
            $this->esCompraSimuladaDelCliente($compraId, $clienteId),
            404,
        );
        $ids = DB::table('detalle_compra')
            ->where('id_compra', $compraId)
            ->orderBy('id_variante_producto')
            ->pluck('id_variante_producto')
            ->map(fn ($id) => (int) $id)
            ->all();
        sort($ids, SORT_NUMERIC);

        DB::transaction(function () use ($compraId, $clienteId, $ids): void {
            DB::table('variante_producto')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            $compra = DB::table('compra')
                ->where('id', $compraId)
                ->lockForUpdate()
                ->first();
            $pago = DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'PENDIENTE')
                ->lockForUpdate()
                ->first();

            if (! $compra || (int) $compra->id_cliente !== $clienteId) {
                abort(404);
            }
            if ($compra->estado !== 'PENDIENTE_PAGO' || ! $pago) {
                throw ValidationException::withMessages([
                    'pago' => 'El pedido ya no se puede cancelar desde este estado.',
                ]);
            }
            if (now()->greaterThanOrEqualTo(Carbon::parse($pago->fecha_vencimiento_qr))) {
                throw ValidationException::withMessages([
                    'pago' => 'El pedido ya no se puede cancelar porque comenzó la espera adicional de confirmación.',
                ]);
            }

            DB::table('pago')->where('id', $pago->id)->update(['estado' => 'EXPIRADO']);
            DB::table('compra')->where('id', $compraId)->update([
                'estado' => 'CANCELADO',
                'fecha_hora_cancelacion' => now(),
            ]);
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => 'PEDIDO_CANCELADO_POR_CLIENTE',
                'detalle' => 'Pedido cancelado por el cliente antes de confirmar la simulación QR.',
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);
        }, 3);
    }

    public function compraPropietario(int $compraId, int $clienteId): object
    {
        $compra = DB::table('compra')
            ->where('id', $compraId)
            ->where('id_cliente', $clienteId)
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('bitacora')
                    ->whereColumn('bitacora.id_compra', 'compra.id')
                    ->whereIn('bitacora.accion', ['QR_SIMULADO_GENERADO', 'QR_PAGOSYA_GENERADO']);
            })
            ->first();

        abort_unless($compra, 404);

        $pago = DB::table('pago')->where('id_compra', $compraId)->first();
        $detalles = DB::table('detalle_compra')
            ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->where('detalle_compra.id_compra', $compraId)
            ->orderBy('detalle_compra.id_detalle')
            ->get([
                'detalle_compra.cantidad',
                'detalle_compra.precio_unitario',
                'producto.nombre as producto',
                'variante_producto.nombre',
            ]);

        return (object) [
            'compra' => $compra,
            'pago' => $pago,
            'detalles' => $detalles,
            'qr_expirado' => DB::table('bitacora')
                ->where('id_compra', $compraId)
                ->where('accion', 'QR_INICIAL_EXPIRADO')
                ->exists(),
        ];
    }

    public function pedidoPendiente(int $clienteId): ?int
    {
        $id = DB::table('compra')
            ->where('id_cliente', $clienteId)
            ->whereNull('id_vendedor')
            ->where('estado', 'PENDIENTE_PAGO')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('bitacora')
                    ->whereColumn('bitacora.id_compra', 'compra.id')
                    ->whereIn('bitacora.accion', ['QR_SIMULADO_GENERADO', 'QR_PAGOSYA_GENERADO']);
            })
            ->orderByDesc('id')
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    private function esCompraSimuladaDelCliente(int $compraId, int $clienteId): bool
    {
        return DB::table('compra')
            ->where('id', $compraId)
            ->where('id_cliente', $clienteId)
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('bitacora')
                    ->whereColumn('bitacora.id_compra', 'compra.id')
                    ->whereIn('bitacora.accion', ['QR_SIMULADO_GENERADO', 'QR_PAGOSYA_GENERADO']);
            })
            ->exists();
    }

    private function compraPorSolicitud(int $clienteId, string $identificador): ?int
    {
        $id = DB::table('bitacora')
            ->where('accion', 'CHECKOUT_SOLICITUD')
            ->where('detalle', $identificador)
            ->where('id_usuario', $clienteId)
            ->value('id_compra');

        return $id === null ? null : (int) $id;
    }

    private function lineasSesion(Request $request): array
    {
        $carrito = $request->session()->get('tienda.carrito', []);
        if (($carrito['cliente_id'] ?? null) !== $request->user()->getAuthIdentifier()) {
            return [];
        }

        return collect($carrito['lineas'] ?? [])
            ->filter(fn ($cantidad, $id) => ctype_digit((string) $id) && is_int($cantidad) && $cantidad > 0)
            ->mapWithKeys(fn ($cantidad, $id) => [(int) $id => $cantidad])
            ->all();
    }

    private function centavos(string $importe): int
    {
        [$unidades, $decimales] = array_pad(explode('.', $importe, 2), 2, '00');

        return (int) $unidades * 100 + (int) str_pad(substr($decimales, 0, 2), 2, '0');
    }

    private function decimal(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }

    private function formato(int $centavos): string
    {
        $importe = number_format($centavos / 100, 2, ',', '.');

        return str_ends_with($importe, ',00') ? substr($importe, 0, -3) : $importe;
    }
}
