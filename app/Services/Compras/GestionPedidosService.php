<?php

namespace App\Services\Compras;

use App\Models\Compra;
use App\Services\Inventario\InventarioService;
use App\Support\ImagenProducto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionPedidosService
{
    public function __construct(private readonly InventarioService $inventario) {}

    public static function estados(): array
    {
        return [
            'PENDIENTE_PAGO' => 'Pendiente de pago',
            'PENDIENTE' => 'Pendiente',
            'EN_PREPARACION' => 'En preparación',
            'LISTO_PARA_RETIRO' => 'Listo para retiro',
            'DESPACHADO' => 'Despachado',
            'ENTREGADO' => 'Entregado',
            'CANCELADO' => 'Cancelado',
        ];
    }

    public function listado(array $filtros): LengthAwarePaginator
    {
        $consulta = Compra::query()
            ->with('cliente:id,nombres,apellidos')
            ->withSum([
                'pagos as monto_confirmado' => fn ($query) => $query->where('estado', 'CONFIRMADO'),
            ], 'monto')
            ->withExists([
                'pagos as tiene_pago_pendiente' => fn ($query) => $query->where('estado', 'PENDIENTE'),
            ])
            ->whereNull('id_vendedor');

        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        if ($buscar !== '') {
            $consulta->where(function ($query) use ($buscar): void {
                $patron = '%'.mb_strtolower($buscar).'%';
                $query->whereRaw(
                    "LOWER(COALESCE(to_jsonb(compra)->>'codigo_compra', '')) LIKE ?",
                    [$patron],
                )
                    ->orWhereHas('cliente', function ($cliente) use ($patron): void {
                        $cliente->whereRaw(
                            "LOWER(COALESCE(nombres, '') || ' ' || COALESCE(apellidos, '')) LIKE ?",
                            [$patron],
                        );
                    });
            });
        }

        $estado = $filtros['estado'] ?? 'todos';
        if ($estado !== 'todos') {
            $consulta->where('estado', $estado);
        }
        $modalidad = $filtros['modalidad'] ?? 'todas';
        if ($modalidad !== 'todas') {
            $consulta->where('modalidad_entrega', $modalidad);
        }
        $filtro = $filtros['filtro'] ?? 'todos';
        if ($filtro === 'compras') {
            $consulta->where('anticipo', 0);
        } elseif ($filtro === 'reservas') {
            $consulta->where('anticipo', '>', 0);
        } elseif ($filtro === 'saldo') {
            $consulta->whereRaw(
                "compra.total > COALESCE((SELECT SUM(monto) FROM pago WHERE pago.id_compra = compra.id AND pago.estado = 'CONFIRMADO'), 0)",
            );
        } elseif ($filtro === 'por_entregar') {
            $consulta->whereIn('estado', ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO']);
        }

        $direccion = ($filtros['orden'] ?? 'recientes') === 'antiguos' ? 'asc' : 'desc';

        return $consulta->orderBy('fecha_hora', $direccion)
            ->orderBy('id', $direccion)
            ->paginate(10)
            ->withQueryString();
    }

    public function indicadores(): object
    {
        return DB::table('compra')
            ->whereNull('id_vendedor')
            ->selectRaw("COUNT(*) FILTER (WHERE estado = 'PENDIENTE') AS preparar")
            ->selectRaw("COUNT(*) FILTER (WHERE estado = 'LISTO_PARA_RETIRO') AS listos")
            ->selectRaw(
                "COUNT(*) FILTER (WHERE anticipo > 0 AND estado IN ('PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO') "
                ."AND total > COALESCE((SELECT SUM(monto) FROM pago WHERE pago.id_compra = compra.id AND pago.estado = 'CONFIRMADO'), 0)) AS reservas",
            )
            ->selectRaw("COUNT(*) FILTER (WHERE estado = 'DESPACHADO' AND modalidad_entrega = 'ENVIO') AS envios")
            ->first();
    }

    public function detalle(int $compraId): object
    {
        $compra = Compra::query()
            ->with('cliente:id,nombres,apellidos,telefono')
            ->findOrFail($compraId);
        $detalles = DB::table('detalle_compra')
            ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->where('detalle_compra.id_compra', $compraId)
            ->orderBy('detalle_compra.id_detalle')
            ->select([
                'detalle_compra.id_detalle',
                'detalle_compra.cantidad',
                'detalle_compra.precio_unitario',
                'producto.nombre as producto',
                'variante_producto.nombre as variante',
                'variante_producto.codigo',
            ])
            ->selectSub(
                DB::table('imagen_variante')
                    ->select('ruta_url')
                    ->whereColumn('imagen_variante.id_variante_producto', 'variante_producto.id')
                    ->orderBy('orden')
                    ->limit(1),
                'imagen',
            )
            ->get()
            ->map(function ($detalle) {
                $detalle->imagen = ImagenProducto::url($detalle->imagen);

                return $detalle;
            });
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

        $pagos = DB::table('pago')->where('id_compra', $compraId)->orderBy('fecha_hora')->get();
        $pagado = $this->centavos((string) $pagos->where('estado', 'CONFIRMADO')->sum('monto'));

        return (object) [
            'compra' => $compra,
            'detalles' => $detalles,
            'pagos' => $pagos,
            'pagado' => $pagado / 100,
            'saldo' => max(0, $this->centavos((string) $compra->total) - $pagado) / 100,
            'pago_pendiente' => $pagos->firstWhere('estado', 'PENDIENTE'),
            'unidades_liberadas' => DB::table('movimiento_stock')
                ->where('id_compra', $compraId)
                ->where('motivo', 'LIBERACION_RESERVA')
                ->sum('cantidad'),
            'historial' => DB::table('bitacora')
                ->where('id_compra', $compraId)
                ->orderByDesc('fecha_hora')
                ->limit(20)
                ->get(),
            'qr_inicial_expirado' => DB::table('bitacora')
                ->where('id_compra', $compraId)
                ->where('accion', 'QR_INICIAL_EXPIRADO')
                ->exists(),
        ];
    }

    public function operar(
        int $compraId,
        string $operacion,
        int $usuarioId,
        string $metodoPago,
        bool $administrador,
    ): void {
        $lineas = DB::table('detalle_compra')
            ->where('id_compra', $compraId)
            ->orderBy('id_variante_producto')
            ->get();
        $ids = $lineas->pluck('id_variante_producto')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use (
            $compraId,
            $operacion,
            $usuarioId,
            $metodoPago,
            $administrador,
            $lineas,
            $ids,
        ): void {
            if ($operacion === 'reactivar') {
                $this->reactivar($compraId, $usuarioId, $administrador, $lineas, $ids);

                return;
            }

            $compra = Compra::query()->whereKey($compraId)->lockForUpdate()->firstOrFail();
            $pago = DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'PENDIENTE')
                ->lockForUpdate()
                ->first();
            $pagado = $this->centavos((string) DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'CONFIRMADO')
                ->sum('monto'));
            $total = $this->centavos((string) $compra->total);

            if ($compra->estado === 'CANCELADO' || $compra->estado === 'PENDIENTE_PAGO') {
                $this->rechazar('El pedido cancelado o sin pago inicial no puede gestionarse.');
            }

            $estadoNuevo = match ($operacion) {
                'preparar' => $compra->estado === 'PENDIENTE' ? 'EN_PREPARACION' : null,
                'listo' => $compra->estado === 'EN_PREPARACION'
                    && $compra->modalidad_entrega === 'RETIRO' ? 'LISTO_PARA_RETIRO' : null,
                'entregar' => $compra->estado === 'LISTO_PARA_RETIRO'
                    && $compra->modalidad_entrega === 'RETIRO'
                    && $pagado >= $total ? 'ENTREGADO' : null,
                'despachar' => in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION'], true)
                    && $compra->modalidad_entrega === 'ENVIO'
                    && $pagado >= $total ? 'DESPACHADO' : null,
                default => null,
            };

            if ($operacion === 'pago_saldo') {
                if ((float) $compra->anticipo <= 0
                    || ! in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
                    || $total <= $pagado) {
                    $this->rechazar('El pedido no tiene un saldo de reserva cobrable.');
                }
                if ($pago) {
                    $this->rechazar('Hay un QR de saldo pendiente; espera a que se confirme o expire antes de cobrar en tienda.');
                }
                $saldo = $total - $pagado;
                DB::table('pago')->insert([
                    'monto' => number_format($saldo / 100, 2, '.', ''),
                    'metodo_pago' => $metodoPago,
                    'estado' => 'CONFIRMADO',
                    'fecha_hora_confirmacion' => now(),
                    'id_compra' => $compraId,
                ]);
                $this->bitacora(
                    $compraId,
                    $usuarioId,
                    'SALDO_RESERVA_COBRADO_PRESENCIAL',
                    "Saldo de reserva cobrado en tienda mediante {$metodoPago}.",
                );
            } elseif ($estadoNuevo === null) {
                $this->rechazar('La operación no está permitida para el estado, modalidad o pago actual.');
            } else {
                $compra->update(['estado' => $estadoNuevo]);
                $this->bitacora(
                    $compraId,
                    $usuarioId,
                    'PEDIDO_'.$estadoNuevo,
                    "Estado actualizado a {$estadoNuevo}.",
                );
            }
        }, 3);
    }

    private function reactivar(
        int $compraId,
        int $usuarioId,
        bool $administrador,
        $lineas,
        array $ids,
    ): void {
        if (! $administrador) {
            abort(403);
        }

        DB::table('variante_producto')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
        $compra = Compra::query()->whereKey($compraId)->lockForUpdate()->firstOrFail();
        $pago = DB::table('pago')
            ->where('id_compra', $compraId)
            ->where('estado', 'EXPIRADO')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if ($compra->estado !== 'CANCELADO'
            || ! $pago
            || ! DB::table('bitacora')->where('id_compra', $compraId)
                ->where('accion', 'QR_INICIAL_EXPIRADO')->exists()) {
            $this->rechazar('El pedido no tiene un pago QR inicial expirado que pueda reactivarse.');
        }

        $variantes = $this->inventario->consultaDisponibilidad()
            ->with('producto')
            ->whereIn('variante_producto.id', $ids)
            ->orderBy('variante_producto.id')
            ->get()
            ->keyBy('id');
        foreach ($lineas as $linea) {
            $variante = $variantes->get($linea->id_variante_producto);
            if (! $variante
                || $variante->estado !== 'ACTIVO'
                || $variante->producto?->estado !== 'ACTIVO'
                || (int) $variante->unidades_disponibles < (int) $linea->cantidad) {
                $this->rechazar('Stock insuficiente para reactivar el pedido; no se modificó el inventario.');
            }
        }

        $esReserva = (float) $compra->anticipo > 0;
        $plazo = $esReserva
            ? (int) DB::table('configuracion')->where('id', 1)->value('plazo_vigencia_reserva')
            : null;
        if ($esReserva && $plazo < 1) {
            $this->rechazar('No está configurado el plazo de vigencia de reservas.');
        }

        $ahora = now();
        DB::table('pago')->where('id', $pago->id)->update([
            'estado' => 'CONFIRMADO',
            'fecha_hora_confirmacion' => $ahora,
        ]);
        $compra->update([
            'estado' => 'PENDIENTE',
            'fecha_hora_cancelacion' => null,
            'fecha_hora_vencimiento' => $esReserva ? $ahora->copy()->addHours($plazo) : null,
        ]);
        foreach ($lineas as $linea) {
            $movimientoId = DB::table('movimiento_stock')->insertGetId([
                'cantidad' => -$linea->cantidad,
                'motivo' => $esReserva ? 'RESERVA' : 'VENTA_WEB',
                'id_usuario_responsable' => $usuarioId,
                'id_variante_producto' => $linea->id_variante_producto,
                'id_compra' => $compraId,
                'id_detalle_compra' => $linea->id_detalle,
            ]);
            $this->bitacora(
                $compraId,
                $usuarioId,
                'PEDIDO_REACTIVADO',
                'Pago inicial verificado manualmente; stock reservado/descontado.',
                $movimientoId,
            );
        }
    }

    private function bitacora(
        int $compraId,
        int $usuarioId,
        string $accion,
        string $detalle,
        ?int $movimientoId = null,
    ): void {
        DB::table('bitacora')->insert([
            'modulo' => 'PEDIDOS',
            'accion' => $accion,
            'detalle' => $detalle,
            'id_compra' => $compraId,
            'id_usuario' => $usuarioId,
            'id_movimiento_stock' => $movimientoId,
        ]);
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['operacion' => $mensaje]);
    }

    private function centavos(string $importe): int
    {
        [$unidades, $decimales] = array_pad(explode('.', $importe, 2), 2, '00');

        return (int) $unidades * 100 + (int) str_pad(substr($decimales, 0, 2), 2, '0');
    }
}
