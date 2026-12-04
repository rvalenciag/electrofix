<?php

namespace App\Services\Compras;

use App\Models\Compra;
use App\Models\Pago;
use App\Services\Pagos\ProveedorPagoQr;
use App\Support\ImagenProducto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MisPedidosService
{
    private const VIGENCIA_MAXIMA_QR_SALDO_MINUTOS = 30;

    private const MARGEN_RESERVA_QR_MINUTOS = 3;

    private const VIGENCIA_MINIMA_QR_MINUTOS = 5;

    public function __construct(private readonly ProveedorPagoQr $proveedorQr) {}

    public function listado(int $clienteId, string $filtro = 'todos', string $buscar = '', string $orden = 'recientes')
    {
        $estados = [
            'curso' => ['PENDIENTE_PAGO', 'PENDIENTE', 'EN_PREPARACION'],
            'listos' => ['LISTO_PARA_RETIRO'],
            'finalizados' => ['DESPACHADO', 'ENTREGADO'],
            'cancelados' => ['CANCELADO'],
        ];
        $consulta = Compra::query()
            ->where('id_cliente', $clienteId)
            ->withSum([
                'pagos as monto_confirmado' => fn ($query) => $query->where('estado', 'CONFIRMADO'),
            ], 'monto')
            ->withExists([
                'pagos as tiene_pago_pendiente' => fn ($query) => $query->where('estado', 'PENDIENTE'),
            ]);

        if (isset($estados[$filtro])) {
            $consulta->whereIn('estado', $estados[$filtro]);
        }
        if ($buscar !== '') {
            $consulta->whereRaw('LOWER(codigo_compra) LIKE ?', ['%'.mb_strtolower($buscar).'%']);
        }
        $direccion = $orden === 'antiguos' ? 'asc' : 'desc';
        $compras = $consulta->orderBy('fecha_hora', $direccion)
            ->orderBy('id', $direccion)
            ->paginate(10)
            ->withQueryString();
        $detalles = $this->detalles($compras->pluck('id')->all())->groupBy('id_compra');

        foreach ($compras as $compra) {
            $compra->setAttribute('resumen_detalles', $detalles->get($compra->id, collect()));
        }

        return $compras;
    }

    public function detalle(int $compraId, int $clienteId): object
    {
        $compra = Compra::query()
            ->whereKey($compraId)
            ->where('id_cliente', $clienteId)
            ->firstOrFail();

        $detalles = $this->detalles([$compraId]);
        $this->adjuntarCambios($detalles, $compraId);
        $pagos = Pago::query()
            ->where('id_compra', $compraId)
            ->orderBy('fecha_hora')
            ->get();
        $confirmadoCentavos = $this->centavos((string) $pagos->where('estado', 'CONFIRMADO')->sum('monto'));
        $totalCentavos = $this->centavos((string) $compra->total);

        return (object) [
            'compra' => $compra,
            'detalles' => $detalles,
            'pagos' => $pagos,
            'pagado' => $confirmadoCentavos / 100,
            'saldo' => max(0, $totalCentavos - $confirmadoCentavos) / 100,
            'pago_pendiente' => $pagos->firstWhere('estado', 'PENDIENTE'),
        ];
    }

    public function confirmarRecepcion(int $compraId, int $clienteId): void
    {
        DB::transaction(function () use ($compraId, $clienteId): void {
            $compra = Compra::query()
                ->whereKey($compraId)
                ->where('id_cliente', $clienteId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($compra->modalidad_entrega !== 'ENVIO' || $compra->estado !== 'DESPACHADO') {
                throw ValidationException::withMessages([
                    'recepcion' => 'Solo puedes confirmar la recepción de un pedido enviado que esté despachado.',
                ]);
            }

            $compra->estado = 'ENTREGADO';
            $compra->save();

            DB::table('bitacora')->insert([
                'modulo' => 'PEDIDOS',
                'accion' => 'RECEPCION_CLIENTE_CONFIRMADA',
                'detalle' => 'El cliente confirmó voluntariamente la recepción del pedido.',
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);
        }, 3);
    }

    private function detalles(array $compraIds)
    {
        $imagenes = DB::table('imagen_variante')
            ->select('ruta_url')
            ->whereColumn('imagen_variante.id_variante_producto', 'variante_producto.id')
            ->orderBy('orden')
            ->limit(1);

        return DB::table('detalle_compra')
            ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->whereIn('detalle_compra.id_compra', $compraIds)
            ->orderBy('detalle_compra.id_detalle')
            ->select([
                'detalle_compra.id_compra',
                'detalle_compra.id_detalle',
                'detalle_compra.cantidad',
                'detalle_compra.precio_unitario',
                'producto.nombre as producto',
                'variante_producto.nombre as variante',
            ])
            ->selectSub($imagenes, 'imagen')
            ->get()
            ->map(function ($detalle) {
                $detalle->imagen = ImagenProducto::url($detalle->imagen);

                return $detalle;
            });
    }

    private function adjuntarCambios($detalles, int $compraId): void
    {
        $cambiosPorDetalle = DB::table('cambio_producto as cambio')
            ->join(
                'variante_producto as variante_reemplazo',
                'variante_reemplazo.id',
                '=',
                'cambio.id_variante_reemplazo',
            )
            ->join(
                'producto as producto_reemplazo',
                'producto_reemplazo.id',
                '=',
                'variante_reemplazo.id_producto',
            )
            ->leftJoin('imagen_variante as imagen_reemplazo', function ($join): void {
                $join->on(
                    'imagen_reemplazo.id_variante_producto',
                    '=',
                    'variante_reemplazo.id',
                )
                    ->where('imagen_reemplazo.orden', '=', 1);
            })
            ->where('cambio.id_compra', $compraId)
            ->orderBy('cambio.id')
            ->get([
                'cambio.id',
                'cambio.id_detalle_compra',
                'cambio.precio_reemplazo',
                'producto_reemplazo.nombre as producto',
                'variante_reemplazo.nombre as variante',
                'variante_reemplazo.codigo',
                'imagen_reemplazo.ruta_url as imagen',
            ])
            ->map(function ($cambio): object {
                $cambio->imagen = ImagenProducto::url($cambio->imagen);

                return $cambio;
            })
            ->groupBy('id_detalle_compra');

        $detalles->each(function ($detalle) use ($cambiosPorDetalle): void {
            $detalle->cambios = $cambiosPorDetalle->get($detalle->id_detalle, collect());
        });
    }

    public function solicitarEnvio(int $compraId, int $clienteId, string $direccion): void
    {
        DB::transaction(function () use ($compraId, $clienteId, $direccion): void {
            $compra = Compra::query()
                ->whereKey($compraId)
                ->where('id_cliente', $clienteId)
                ->lockForUpdate()
                ->firstOrFail();

            $pagado = $this->centavos((string) DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'CONFIRMADO')
                ->sum('monto'));
            $total = $this->centavos((string) $compra->total);

            if ($compra->modalidad_entrega !== 'RETIRO'
                || ! in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)) {
                throw ValidationException::withMessages([
                    'envio' => 'No es posible cambiar la modalidad de entrega en el estado actual.',
                ]);
            }
            if ($pagado < $total) {
                throw ValidationException::withMessages([
                    'envio' => 'Completa el pago del saldo antes de solicitar el envío.',
                ]);
            }

            $compra->update([
                'modalidad_entrega' => 'ENVIO',
                'datos_envio' => $direccion,
            ]);
            DB::table('bitacora')->insert([
                'modulo' => 'PEDIDOS',
                'accion' => 'ENVIO_EXTERNO_SOLICITADO',
                'detalle' => 'El cliente solicitó envío externo. Dirección registrada en la compra.',
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);
        }, 3);
    }

    public function iniciarPagoSaldo(int $compraId, int $clienteId): void
    {
        $this->proveedorQr->verificarHabilitacion();

        DB::transaction(function () use ($compraId, $clienteId): void {
            $compra = Compra::query()
                ->whereKey($compraId)
                ->where('id_cliente', $clienteId)
                ->lockForUpdate()
                ->firstOrFail();
            $pagos = DB::table('pago')->where('id_compra', $compraId);
            if ($pagos->where('estado', 'PENDIENTE')->exists()) {
                throw ValidationException::withMessages([
                    'pago' => 'Ya existe un pago pendiente para este pedido.',
                ]);
            }

            $confirmado = $this->centavos((string) DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'CONFIRMADO')
                ->sum('monto'));
            $saldoCentavos = $this->centavos((string) $compra->total) - $confirmado;
            if ((float) $compra->anticipo <= 0
                || $compra->id_vendedor !== null
                || ! in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
                || $saldoCentavos <= 0
                || ! $compra->fecha_hora_vencimiento
                || now()->greaterThanOrEqualTo($compra->fecha_hora_vencimiento)) {
                throw ValidationException::withMessages([
                    'pago' => 'La reserva no está vigente o no tiene saldo pendiente.',
                ]);
            }

            $limiteQr = Carbon::parse($compra->fecha_hora_vencimiento)
                ->subMinutes(self::MARGEN_RESERVA_QR_MINUTOS);
            $segundosDisponibles = now()->diffInSeconds($limiteQr, false);
            $vigenciaMinutos = min(
                self::VIGENCIA_MAXIMA_QR_SALDO_MINUTOS,
                (int) floor($segundosDisponibles / 60),
            );

            if ($vigenciaMinutos < self::VIGENCIA_MINIMA_QR_MINUTOS) {
                throw ValidationException::withMessages([
                    'pago' => 'La reserva está por vencer y ya no hay tiempo suficiente para generar un QR de pago.',
                ]);
            }

            $numeroIntento = DB::table('pago')
                ->where('id_compra', $compraId)
                ->count() + 1;
            $orderId = sprintf('EFX-S-%d-%d', $compraId, $numeroIntento);
            $checkout = $this->proveedorQr->generar(
                $orderId,
                $saldoCentavos,
                route('tienda.pedidos.pago-saldo.show', $compraId),
                route('tienda.pedidos.pago-saldo.show', $compraId),
                $vigenciaMinutos,
            );
            DB::table('pago')->insert([
                'monto' => number_format($saldoCentavos / 100, 2, '.', ''),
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
                ? 'QR_SALDO_PAGOSYA_GENERADO'
                : 'QR_SALDO_SIMULADO_GENERADO';
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => $accionQrGenerado,
                'detalle' => 'QR de prueba generado; la confirmación es simulada. Referencia: '.$checkout['referencia'],
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);
        }, 1);
    }

    public function detallePagoSaldo(int $compraId, int $clienteId): object
    {
        $pedido = $this->detalle($compraId, $clienteId);
        $tieneQrSaldo = DB::table('bitacora')
            ->where('id_compra', $compraId)
            ->whereIn('accion', ['QR_SALDO_SIMULADO_GENERADO', 'QR_SALDO_PAGOSYA_GENERADO'])
            ->exists();

        if (! $tieneQrSaldo
            || (float) $pedido->compra->anticipo <= 0
            || $pedido->compra->id_vendedor !== null) {
            throw ValidationException::withMessages([
                'pago' => 'No existe un intento de pago de saldo para esta reserva.',
            ]);
        }

        $pedido->pago = $pedido->pagos->sortByDesc('id')->first();
        $pedido->qr_expirado = $pedido->pago?->estado === 'EXPIRADO';

        return $pedido;
    }

    public function confirmarPagoSaldo(int $compraId, int $clienteId): void
    {
        $this->proveedorQr->verificarConfirmacionSimulada();

        DB::transaction(function () use ($compraId, $clienteId): void {
            $compra = Compra::query()
                ->whereKey($compraId)
                ->where('id_cliente', $clienteId)
                ->lockForUpdate()
                ->firstOrFail();
            $pago = DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'PENDIENTE')
                ->lockForUpdate()
                ->first();

            if (! $pago
                || ! in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
                || (float) $compra->anticipo <= 0
                || ! $compra->fecha_hora_vencimiento
                || now()->greaterThanOrEqualTo($compra->fecha_hora_vencimiento)
                || now()->greaterThan((new Carbon($pago->fecha_vencimiento_qr))->addMinutes(2))
                || ! DB::table('bitacora')
                    ->where('id_compra', $compraId)
                    ->whereIn('accion', ['QR_SALDO_SIMULADO_GENERADO', 'QR_SALDO_PAGOSYA_GENERADO'])
                    ->exists()) {
                throw ValidationException::withMessages([
                    'pago' => 'El pago del saldo ya no está pendiente o la reserva venció.',
                ]);
            }

            DB::table('pago')->where('id', $pago->id)->update([
                'estado' => 'CONFIRMADO',
                'fecha_hora_confirmacion' => now(),
            ]);
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => 'QR_SALDO_SIMULADO_CONFIRMADO',
                'detalle' => 'SIMULACIÓN — saldo de reserva confirmado sin realizar un cobro real ni modificar stock.',
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);
        }, 3);
    }

    private function centavos(string $importe): int
    {
        [$unidades, $decimales] = array_pad(explode('.', $importe, 2), 2, '00');

        return (int) $unidades * 100 + (int) str_pad(substr($decimales, 0, 2), 2, '0');
    }
}
