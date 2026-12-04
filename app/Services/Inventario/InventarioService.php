<?php

namespace App\Services\Inventario;

use App\Models\CategoriaProducto;
use App\Models\VarianteProducto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class InventarioService
{
    private const STOCK_MAXIMO = 2147483647;

    /**
     * @param  array{
     *     buscar?: string,
     *     categoria?: int|string|null,
     *     estado?: string,
     *     orden?: string,
     *     por_pagina?: int|string
     * }  $filtros
     * @return array{
     *     variantes: LengthAwarePaginator,
     *     categorias: Collection,
     *     totalArticulos: int,
     *     stockBajo: int,
     *     agotados: int
     * }
     */
    public function datosPantalla(array $filtros): array
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $estado = $filtros['estado'] ?? 'todos';
        $categoria = $filtros['categoria'] ?? null;
        $orden = $filtros['orden'] ?? 'nombre';
        $porPagina = (int) ($filtros['por_pagina'] ?? 10);

        $consulta = $this->consultaVariantes()
            ->with([
                'producto:id,nombre,modelo,id_categoria_producto',
                'producto.categoria:id,nombre',
                'marca:id,nombre',
                'imagenes',
            ])
            ->when($buscar !== '', function ($consulta) use ($buscar): void {
                $patron = '%'.$buscar.'%';

                $consulta->where(function ($coincidencias) use ($patron): void {
                    $coincidencias
                        ->whereRaw('lower(variante_producto.nombre) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(variante_producto.codigo) LIKE lower(?)', [$patron])
                        ->orWhereHas('producto', function ($producto) use ($patron): void {
                            $producto
                                ->whereRaw('lower(nombre) LIKE lower(?)', [$patron])
                                ->orWhereRaw('lower(COALESCE(modelo, \'\')) LIKE lower(?)', [$patron]);
                        });
                });
            })
            ->when(
                $categoria !== null && $categoria !== '',
                fn ($consulta) => $consulta->whereHas(
                    'producto',
                    fn ($producto) => $producto->where('id_categoria_producto', $categoria),
                ),
            );

        if (in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            $consulta->where('variante_producto.estado', $estado);
        } elseif ($estado === 'stock_bajo') {
            $consulta
                ->where('variante_producto.stock_minimo', '>', 0)
                ->whereRaw(
                    'variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0) '
                    .'<= variante_producto.stock_minimo',
                );
        } elseif ($estado === 'agotado') {
            $consulta->whereRaw(
                'variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0) <= 0',
            );
        }

        match ($orden) {
            'stock_menor' => $consulta
                ->orderByRaw('variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0)')
                ->orderBy('variante_producto.nombre')
                ->orderBy('variante_producto.codigo'),
            'stock_mayor' => $consulta
                ->orderByRaw(
                    'variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0) DESC',
                )
                ->orderBy('variante_producto.nombre')
                ->orderBy('variante_producto.codigo'),
            default => $consulta
                ->orderBy('variante_producto.nombre')
                ->orderBy('variante_producto.codigo'),
        };

        $variantes = $consulta
            ->orderBy('variante_producto.id')
            ->paginate($porPagina)
            ->withQueryString();

        $resumen = DB::query()
            ->fromSub($this->consultaVariantes()->toBase(), 'inventario')
            ->selectRaw('COUNT(*)::integer AS total_articulos')
            ->selectRaw(
                'COUNT(*) FILTER (WHERE stock_minimo > 0 '
                .'AND unidades_disponibles <= stock_minimo)::integer AS stock_bajo',
            )
            ->selectRaw(
                'COUNT(*) FILTER (WHERE unidades_disponibles <= 0)::integer AS agotados',
            )
            ->first();

        return [
            'variantes' => $variantes,
            'categorias' => CategoriaProducto::query()
                ->orderBy('nombre')
                ->orderBy('id')
                ->get(['id', 'nombre']),
            'totalArticulos' => (int) $resumen->total_articulos,
            'stockBajo' => (int) $resumen->stock_bajo,
            'agotados' => (int) $resumen->agotados,
        ];
    }

    public function varianteParaMovimiento(int $varianteId): ?VarianteProducto
    {
        return $this->consultaVariantes()
            ->with([
                'producto:id,nombre,modelo,id_categoria_producto',
                'marca:id,nombre',
                'imagenes',
            ])
            ->whereKey($varianteId)
            ->first();
    }

    public function registrarMovimientos(
        int $varianteId,
        array $datos,
        int $responsableId,
    ): void {
        $unidadesRecibidas = (int) $datos['unidades_recibidas'];
        $danadasEntrega = (int) $datos['danadas_entrega'];
        $ajuste = (int) $datos['ajuste'];
        $mermaExistente = (int) $datos['merma_existente'];

        if (($unidadesRecibidas === 0 && $danadasEntrega > 0)
            || $danadasEntrega > $unidadesRecibidas
            || ($unidadesRecibidas === 0 && $danadasEntrega === 0
                && $ajuste === 0 && $mermaExistente === 0)) {
            throw ValidationException::withMessages([
                'unidades_recibidas' => 'Informa al menos un movimiento válido; las dañadas no pueden superar las recibidas.',
            ]);
        }

        DB::transaction(function () use (
            $varianteId,
            $unidadesRecibidas,
            $danadasEntrega,
            $ajuste,
            $mermaExistente,
            $responsableId,
        ): void {
            $variante = VarianteProducto::query()
                ->whereKey($varianteId)
                ->lockForUpdate()
                ->first();

            if ($variante === null) {
                throw ValidationException::withMessages([
                    'variante' => 'El artículo ya no está disponible. Actualiza el inventario.',
                ]);
            }

            $stockAnterior = (int) $variante->stock;
            $qrPendiente = $this->qrPendiente($varianteId);

            $disminucionExistente = $mermaExistente + max(0, -$ajuste);

            if ($disminucionExistente > 0 && $this->hayQrInicialVencido($varianteId)) {
                throw ValidationException::withMessages([
                    'merma_existente' => 'Hay un pago QR inicial vencido pendiente de conciliación. '
                        .'No se puede confirmar una disminución hasta revisar su disponibilidad.',
                ]);
            }

            if ($disminucionExistente > $stockAnterior - $qrPendiente) {
                throw ValidationException::withMessages([
                    'merma_existente' => 'La merma y el ajuste negativo superan la disponibilidad anterior.',
                ]);
            }

            $stockResultante = $stockAnterior + $unidadesRecibidas - $danadasEntrega
                + $ajuste - $mermaExistente;

            if ($stockResultante > self::STOCK_MAXIMO || $stockResultante < $qrPendiente) {
                throw ValidationException::withMessages([
                    'unidades_recibidas' => 'La operación deja el stock fuera de los límites permitidos '
                        .'o por debajo de los compromisos QR vigentes.',
                ]);
            }

            $movimientos = [];

            if ($unidadesRecibidas > 0) {
                $movimientos[] = ['cantidad' => $unidadesRecibidas, 'motivo' => 'REPOSICION',
                    'accion' => 'REPOSICION_INVENTARIO', 'detalle' => 'Recepción de mercancía'];
            }

            if ($ajuste > 0) {
                $movimientos[] = ['cantidad' => $ajuste, 'motivo' => 'AJUSTE',
                    'accion' => 'AJUSTE_POSITIVO_INVENTARIO', 'detalle' => 'Ajuste positivo del inventario existente'];
            }

            if ($danadasEntrega > 0) {
                $movimientos[] = ['cantidad' => -$danadasEntrega, 'motivo' => 'DANO',
                    'accion' => 'DANO_ENTREGA_INVENTARIO', 'detalle' => 'Daño de mercancía al recibir'];
            }

            if ($ajuste < 0) {
                $movimientos[] = ['cantidad' => $ajuste, 'motivo' => 'AJUSTE',
                    'accion' => 'AJUSTE_NEGATIVO_INVENTARIO', 'detalle' => 'Ajuste negativo del inventario existente'];
            }

            if ($mermaExistente > 0) {
                $movimientos[] = ['cantidad' => -$mermaExistente, 'motivo' => 'DANO',
                    'accion' => 'MERMA_EXISTENTE_INVENTARIO', 'detalle' => 'Daño o merma del inventario existente'];
            }

            $stockActual = $stockAnterior;

            foreach ($movimientos as $movimiento) {
                $stockActual += $movimiento['cantidad'];

                if ($stockActual < 0 || $stockActual > self::STOCK_MAXIMO
                    || $stockActual < $qrPendiente) {
                    throw ValidationException::withMessages([
                        'unidades_recibidas' => 'Un movimiento intermedio excede los límites del stock.',
                    ]);
                }

                $movimientoId = DB::table('movimiento_stock')->insertGetId([
                    'cantidad' => $movimiento['cantidad'],
                    'motivo' => $movimiento['motivo'],
                    'id_usuario_responsable' => $responsableId,
                    'id_variante_producto' => $varianteId,
                ]);

                $stockAplicado = (int) VarianteProducto::query()
                    ->whereKey($varianteId)
                    ->value('stock');

                if ($stockAplicado !== $stockActual) {
                    throw new LogicException(
                        'El trigger de movimiento no aplicó exactamente una vez el cambio de stock.',
                    );
                }

                DB::table('bitacora')->insert([
                    'modulo' => 'Inventario',
                    'accion' => $movimiento['accion'],
                    'detalle' => "{$movimiento['detalle']}; variante {$varianteId}; "
                        ."stock comercial actualizado a {$stockAplicado}; "
                        ."cantidad {$movimiento['cantidad']}.",
                    'id_usuario' => $responsableId,
                    'id_movimiento_stock' => $movimientoId,
                ]);
            }
        });
    }

    /**
     * Mantiene compatibilidad con llamadas internas existentes mientras los consumidores migran.
     */
    public function registrarMovimiento(
        int $varianteId,
        string $tipo,
        int $cantidad,
        int $responsableId,
    ): void {
        $this->registrarMovimientos($varianteId, [
            'unidades_recibidas' => $tipo === 'REPOSICION' ? $cantidad : 0,
            'danadas_entrega' => 0,
            'ajuste' => $tipo === 'AJUSTE' ? -$cantidad : 0,
            'merma_existente' => 0,
        ], $responsableId);
    }

    public function consultaDisponibilidad(): \Illuminate\Database\Eloquent\Builder
    {
        return VarianteProducto::query()
            ->select('variante_producto.*')
            ->leftJoinSub($this->reservasPorVariante(), 'reservas', function ($join): void {
                $join->on('reservas.id_variante_producto', '=', 'variante_producto.id');
            })
            ->leftJoinSub($this->qrPendientePorVariante(), 'qr_comprometidos', function ($join): void {
                $join->on('qr_comprometidos.id_variante_producto', '=', 'variante_producto.id');
            })
            ->addSelect(DB::raw(
                'COALESCE(reservas.unidades, 0)::integer AS unidades_reservadas',
            ))
            ->addSelect(DB::raw(
                'COALESCE(qr_comprometidos.unidades, 0)::integer AS qr_pendientes',
            ))
            ->addSelect(DB::raw(
                '(variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0))'
                .'::integer AS unidades_disponibles',
            ))
            ->addSelect([
                'qr_inicial_vencido' => DB::table('detalle_compra as detalle_qr_vencido')
                    ->join(
                        'compra as compra_qr_vencido',
                        'compra_qr_vencido.id',
                        '=',
                        'detalle_qr_vencido.id_compra',
                    )
                    ->join('pago as pago_qr_vencido', function ($join): void {
                        $join->on(
                            'pago_qr_vencido.id_compra',
                            '=',
                            'compra_qr_vencido.id',
                        )
                            ->where('pago_qr_vencido.estado', 'PENDIENTE')
                            ->whereNotNull('pago_qr_vencido.fecha_vencimiento_qr');
                    })
                    ->selectRaw('TRUE')
                    ->whereColumn(
                        'detalle_qr_vencido.id_variante_producto',
                        'variante_producto.id',
                    )
                    ->whereNull('compra_qr_vencido.id_vendedor')
                    ->where('compra_qr_vencido.estado', 'PENDIENTE_PAGO')
                    ->whereRaw(
                        "pago_qr_vencido.fecha_vencimiento_qr + INTERVAL '2 minutes' "
                        .'<= CURRENT_TIMESTAMP',
                    )
                    ->limit(1),
            ]);
    }

    /**
     * @param array<int, int> $cantidades Cantidades por ID de variante.
     * @return array<int, array{
     *     producto: string,
     *     variante: string,
     *     solicitadas: int,
     *     disponibles: int
     * }>
     */
    public function conflictosDisponibilidad(array $cantidades): array
    {
        if ($cantidades === []) {
            return [];
        }

        $variantes = $this->consultaDisponibilidad()
            ->with('producto')
            ->whereIn('variante_producto.id', array_keys($cantidades))
            ->get()
            ->keyBy('id');
        $conflictos = [];

        foreach ($cantidades as $varianteId => $solicitadas) {
            $variante = $variantes->get($varianteId);
            $disponibles = max(0, (int) ($variante->unidades_disponibles ?? 0));

            if ($variante && $disponibles >= $solicitadas) {
                continue;
            }

            $conflictos[] = [
                'producto' => $variante?->producto?->nombre ?? 'Producto no disponible',
                'variante' => $variante?->nombre ?? 'Variante no disponible',
                'solicitadas' => (int) $solicitadas,
                'disponibles' => $disponibles,
            ];
        }

        return $conflictos;
    }

    private function consultaVariantes(): \Illuminate\Database\Eloquent\Builder
    {
        return $this->consultaDisponibilidad();
    }

    private function reservasPorVariante(): Builder
    {
        $pagosConfirmados = DB::table('pago')
            ->select('id_compra')
            ->selectRaw('SUM(monto) FILTER (WHERE estado = ?) AS total_confirmado', ['CONFIRMADO'])
            ->whereNotNull('id_compra')
            ->groupBy('id_compra');

        return DB::table('detalle_compra')
            ->join('compra', 'compra.id', '=', 'detalle_compra.id_compra')
            ->leftJoinSub($pagosConfirmados, 'pagos_confirmados', function ($join): void {
                $join->on('pagos_confirmados.id_compra', '=', 'compra.id');
            })
            ->whereNull('compra.id_vendedor')
            ->where('compra.anticipo', '>', 0)
            ->whereNotIn('compra.estado', ['PENDIENTE_PAGO', 'CANCELADO'])
            ->whereRaw('COALESCE(pagos_confirmados.total_confirmado, 0) < compra.total')
            ->groupBy('detalle_compra.id_variante_producto')
            ->select('detalle_compra.id_variante_producto')
            ->selectRaw('SUM(detalle_compra.cantidad)::integer AS unidades');
    }

    private function qrPendientePorVariante(): Builder
    {
        return DB::table('detalle_compra')
            ->join('compra', 'compra.id', '=', 'detalle_compra.id_compra')
            ->join('pago', 'pago.id_compra', '=', 'compra.id')
            ->whereNull('compra.id_vendedor')
            ->where('compra.estado', 'PENDIENTE_PAGO')
            ->where('pago.estado', 'PENDIENTE')
            ->groupBy('detalle_compra.id_variante_producto')
            ->select('detalle_compra.id_variante_producto')
            ->selectRaw('SUM(detalle_compra.cantidad)::integer AS unidades');
    }

    private function qrPendiente(int $varianteId): int
    {
        return (int) DB::table('detalle_compra')
            ->join('compra', 'compra.id', '=', 'detalle_compra.id_compra')
            ->join('pago', 'pago.id_compra', '=', 'compra.id')
            ->where('detalle_compra.id_variante_producto', $varianteId)
            ->whereNull('compra.id_vendedor')
            ->where('compra.estado', 'PENDIENTE_PAGO')
            ->where('pago.estado', 'PENDIENTE')
            ->sum('detalle_compra.cantidad');
    }

    private function hayQrInicialVencido(int $varianteId): bool
    {
        return DB::table('detalle_compra')
            ->join('compra', 'compra.id', '=', 'detalle_compra.id_compra')
            ->join('pago', 'pago.id_compra', '=', 'compra.id')
            ->where('detalle_compra.id_variante_producto', $varianteId)
            ->whereNull('compra.id_vendedor')
            ->where('compra.estado', 'PENDIENTE_PAGO')
            ->where('pago.estado', 'PENDIENTE')
            ->whereNotNull('pago.fecha_vencimiento_qr')
            ->whereRaw(
                "pago.fecha_vencimiento_qr + INTERVAL '2 minutes' <= CURRENT_TIMESTAMP",
            )
            ->exists();
    }
}
