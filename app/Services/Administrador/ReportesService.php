<?php

namespace App\Services\Administrador;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportesService
{
    private const ESTADOS_VENTA = [
        'PENDIENTE',
        'EN_PREPARACION',
        'LISTO_PARA_RETIRO',
        'DESPACHADO',
        'ENTREGADO',
    ];

    private const ZONA_HORARIA = 'America/La_Paz';

    public function consultar(array $filtros): array
    {
        return match ($filtros['vista']) {
            'ventas' => $this->ventas($filtros),
            'productos' => $this->productos($filtros),
            'reservas' => $this->reservas($filtros),
            'inventario' => $this->inventario($filtros),
            default => $this->resumen($filtros),
        };
    }

    /**
     * @return iterable<array<int, string|int>>
     */
    public function filasExportacion(array $filtros): iterable
    {
        $encabezados = match ($filtros['vista']) {
            'ventas' => ['Fecha de confirmación', 'Pago', 'Pedido', 'Canal', 'Concepto', 'Método', 'Cliente', 'Importe', 'Estado'],
            'productos' => ['Código', 'Producto', 'Variante', 'Categoría', 'Calidad', 'Unidades vendidas', 'Unidades reservadas', 'Ingresos asociados', 'Stock actual', 'Rotación del período'],
            'reservas' => ['Pedido', 'Cliente', 'Fecha de anticipo confirmado', 'Fecha de cancelación o vencimiento', 'Total', 'Anticipo confirmado', 'Saldo', 'Vencimiento', 'Estado'],
            'inventario' => ['Fecha', 'Artículo', 'Variante', 'Código', 'Movimiento', 'Clasificación', 'Cantidad', 'Responsable', 'Referencia'],
            default => ['Indicador', 'Valor', 'Unidad'],
        };

        yield $encabezados;

        $filas = match ($filtros['vista']) {
            'ventas' => $this->filasCobros($filtros),
            'productos' => $this->filasProductos($filtros),
            'reservas' => $this->filasReservas($filtros),
            'inventario' => $this->filasInventario($filtros),
            default => array_slice($this->filasResumen($filtros), 1),
        };

        foreach ($filas as $fila) {
            yield $fila;
        }
    }

    private function resumen(array $filtros): array
    {
        $datosVentas = $this->resumenVentas($filtros);
        $ingresos = $this->resumenIngresos($filtros);
        $reservasCanceladas = $this->cancelacionesQuery($filtros)->count();
        $canales = $this->canalesResumen($datosVentas, $ingresos);

        return [
            'resumen' => [
                ...$ingresos,
                'web' => $datosVentas['canales']['Web']['importe'],
                'pos' => $datosVentas['canales']['POS']['importe'],
                'canceladas' => $reservasCanceladas,
            ],
            'canales' => $canales,
            'metodos' => $ingresos['metodos'],
            'csvEncabezados' => ['Indicador', 'Valor', 'Unidad'],
        ];
    }

    private function ventas(array $filtros): array
    {
        $resumenVentas = $this->resumenVentas($filtros);
        $ingresos = $this->resumenIngresos($filtros);
        $porSemana = $this->ingresosPorSemana($filtros);
        $canales = $this->canalesResumen($resumenVentas, $ingresos);

        return [
            'resumen' => [
                ...$ingresos,
                'web' => $resumenVentas['canales']['Web']['importe'],
                'pos' => $resumenVentas['canales']['POS']['importe'],
                'ventas_web' => $resumenVentas['canales']['Web']['cantidad'],
                'ventas_pos' => $resumenVentas['canales']['POS']['cantidad'],
                'transacciones' => $ingresos['transacciones'],
                'venta_original' => $resumenVentas['total'],
                'cantidad_ventas' => $resumenVentas['cantidad'],
                'canales_ingreso' => $canales,
            ],
            'ingresosSemana' => $porSemana,
            'metodos' => $ingresos['metodos'],
            'cobros' => $this->pagosPaginados($filtros),
            'csvEncabezados' => [
                'Fecha de confirmación',
                'Pago',
                'Pedido',
                'Canal',
                'Concepto',
                'Método',
                'Cliente',
                'Importe',
                'Estado',
            ],
        ];
    }

    private function productos(array $filtros): array
    {
        $ventas = $this->unidadesVendidasPorVariante($filtros);
        $reservadas = $this->unidadesReservadasPorVariante($filtros);
        $variantes = DB::table('variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->join('categoria_producto', 'categoria_producto.id', '=', 'producto.id_categoria_producto')
            ->orderBy('producto.nombre')
            ->orderBy('variante_producto.nombre')
            ->get([
                'variante_producto.id',
                'variante_producto.codigo',
                'variante_producto.nombre as variante',
                'variante_producto.calidad',
                'variante_producto.stock',
                'variante_producto.estado as estado_variante',
                'producto.nombre as producto',
                'producto.estado as estado_producto',
                'categoria_producto.nombre as categoria',
            ])
            ->map(function (object $variante) use ($ventas, $reservadas): object {
                $venta = $ventas->get($variante->id);
                $variante->unidades_vendidas = (int) ($venta->unidades ?? 0);
                $variante->ingresos = (float) ($venta->ingresos ?? 0);
                $variante->unidades_reservadas = (int) ($reservadas[$variante->id] ?? 0);

                return $variante;
            });

        $vendidas = $variantes->filter(fn (object $variante): bool => $variante->unidades_vendidas > 0);
        $masVendidos = $vendidas->sortByDesc('unidades_vendidas')->take(5)->values();
        $menosVendidos = $vendidas->sortBy('unidades_vendidas')->take(5)->values();
        $sinVentas = $variantes
            ->filter(fn (object $variante): bool => $variante->unidades_vendidas === 0
                && $variante->estado_variante === 'ACTIVO'
                && $variante->estado_producto === 'ACTIVO')
            ->count();

        return [
            'resumen' => [
                'unidades' => $variantes->sum('unidades_vendidas'),
                'articulos' => $vendidas->count(),
                'sin_ventas' => $sinVentas,
                'mas_vendido' => $masVendidos->first(),
                'reservadas' => $variantes->sum('unidades_reservadas'),
            ],
            'masVendidos' => $masVendidos,
            'menosVendidos' => $menosVendidos,
            'productos' => $this->paginadorColeccion(
                $variantes->filter(fn (object $variante): bool => $this->coincide(
                    $filtros['buscar'],
                    $variante->codigo,
                    $variante->producto,
                    $variante->variante,
                ))->values(),
                (int) $filtros['page'],
            ),
            'csvEncabezados' => [
                'Código',
                'Producto',
                'Variante',
                'Categoría',
                'Calidad',
                'Unidades vendidas',
                'Unidades reservadas',
                'Ingresos asociados',
                'Stock actual',
                'Rotación del período',
            ],
        ];
    }

    private function reservas(array $filtros): array
    {
        $reservas = $this->reservasRealizadasQuery($filtros);
        $completadasCohorte = (clone $reservas)->whereNotNull('completada_en')->count();
        $completadas = $this->reservasCompletadasQuery($filtros)->count();
        $realizadas = (clone $reservas)->count();
        $canceladas = $this->cancelacionesQuery($filtros)->count();
        $activas = $this->reservasActivasQuery()->count();
        $tasa = $realizadas > 0 ? round(($completadasCohorte / $realizadas) * 100, 1) : 0;

        return [
            'resumen' => [
                'realizadas' => $realizadas,
                'completadas' => $completadas,
                'completadas_cohorte' => $completadasCohorte,
                'canceladas' => $canceladas,
                'activas' => $activas,
                'finalizacion' => $tasa,
            ],
            'estadoReservas' => [
                ['nombre' => 'Completadas', 'cantidad' => $completadas, 'color' => 'green'],
                ['nombre' => 'Canceladas', 'cantidad' => $canceladas, 'color' => 'amber'],
                ['nombre' => 'Activas', 'cantidad' => $activas, 'color' => 'blue'],
            ],
            'cancelacionesSemana' => $this->cancelacionesPorSemana($filtros),
            'reservas' => $this->reservasPaginadas($filtros),
            'csvEncabezados' => [
                'Pedido',
                'Cliente',
                'Fecha de anticipo confirmado',
                'Fecha de cancelación o vencimiento',
                'Total',
                'Anticipo confirmado',
                'Saldo',
                'Vencimiento',
                'Estado',
            ],
        ];
    }

    private function inventario(array $filtros): array
    {
        $movimientos = $this->movimientosQuery($filtros);
        $resumen = (clone $movimientos)
            ->selectRaw("COALESCE(SUM(CASE WHEN motivo IN ('STOCK_INICIAL', 'REPOSICION') THEN cantidad ELSE 0 END), 0) AS entradas")
            ->selectRaw("COALESCE(SUM(CASE WHEN motivo IN ('VENTA_POS', 'VENTA_WEB') THEN ABS(cantidad) ELSE 0 END), 0) AS ventas")
            ->selectRaw("COALESCE(SUM(CASE WHEN motivo = 'DANO' THEN ABS(cantidad) ELSE 0 END), 0) AS danos")
            ->selectRaw("COALESCE(SUM(CASE WHEN motivo = 'AJUSTE' THEN ABS(cantidad) ELSE 0 END), 0) AS ajustes")
            ->selectRaw("COALESCE(SUM(CASE WHEN motivo IN ('RESERVA', 'LIBERACION_RESERVA') THEN ABS(cantidad) ELSE 0 END), 0) AS disponibilidad")
            ->first();

        $porTipo = $this->gruposMovimiento($filtros);
        $danosPorCategoria = DB::table('movimiento_stock')
            ->join('variante_producto', 'variante_producto.id', '=', 'movimiento_stock.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->join('categoria_producto', 'categoria_producto.id', '=', 'producto.id_categoria_producto')
            ->where('movimiento_stock.motivo', 'DANO')
            ->whereRaw('movimiento_stock.fecha_hora >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('movimiento_stock.fecha_hora < ?::timestamptz', [$this->fin($filtros)])
            ->groupBy('categoria_producto.nombre')
            ->orderByDesc(DB::raw('SUM(ABS(movimiento_stock.cantidad))'))
            ->limit(5)
            ->get([
                'categoria_producto.nombre as nombre',
                DB::raw('SUM(ABS(movimiento_stock.cantidad))::integer AS cantidad'),
            ]);

        return [
            'resumen' => [
                'entradas' => (int) $resumen->entradas,
                'ventas' => (int) $resumen->ventas,
                'danos' => (int) $resumen->danos,
                'ajustes' => (int) $resumen->ajustes,
                'disponibilidad' => (int) $resumen->disponibilidad,
                'ajustes_positivos' => $porTipo['AJUSTE_POSITIVO'] ?? 0,
                'ajustes_negativos' => $porTipo['AJUSTE_NEGATIVO'] ?? 0,
            ],
            'movimientosPrincipales' => collect([
                ['nombre' => 'Entradas', 'cantidad' => (int) $resumen->entradas],
                ['nombre' => 'Ventas', 'cantidad' => (int) $resumen->ventas],
                ['nombre' => 'Daños y mermas', 'cantidad' => (int) $resumen->danos],
                ['nombre' => 'Ajustes', 'cantidad' => (int) $resumen->ajustes],
            ]),
            'danosPorCategoria' => $danosPorCategoria,
            'movimientos' => $this->movimientosPaginados($filtros),
            'csvEncabezados' => [
                'Fecha',
                'Artículo',
                'Variante',
                'Código',
                'Movimiento',
                'Clasificación',
                'Cantidad',
                'Responsable',
                'Referencia',
            ],
        ];
    }

    private function resumenVentas(array $filtros): array
    {
        $primerPago = $this->primerPagoQuery();
        $canales = [];

        foreach (['Web' => null, 'POS' => true] as $canal => $esPos) {
            $query = DB::table('compra')
                ->joinSub($primerPago, 'primer_pago', function ($join): void {
                    $join->on('primer_pago.id_compra', '=', 'compra.id');
                })
                ->whereIn('compra.estado', self::ESTADOS_VENTA)
                ->whereRaw('primer_pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
                ->whereRaw('primer_pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)]);

            $esPos
                ? $query->whereNotNull('compra.id_vendedor')
                : $query->whereNull('compra.id_vendedor');

            $fila = $query
                ->selectRaw('COUNT(compra.id)::integer AS cantidad')
                ->selectRaw('COALESCE(SUM(compra.total), 0) AS importe')
                ->first();

            $canales[$canal] = [
                'cantidad' => (int) $fila->cantidad,
                'importe' => (float) $fila->importe,
            ];
        }

        return [
            'canales' => $canales,
            'cantidad' => $canales['Web']['cantidad'] + $canales['POS']['cantidad'],
            'total' => $canales['Web']['importe'] + $canales['POS']['importe'],
        ];
    }

    private function resumenIngresos(array $filtros): array
    {
        $ingresos = $this->pagosConfirmadosQuery()
            ->whereRaw('pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)]);
        $fila = (clone $ingresos)
            ->selectRaw('COALESCE(SUM(pago.monto), 0) AS total')
            ->selectRaw('COUNT(pago.id)::integer AS transacciones')
            ->first();
        $porMetodo = (clone $ingresos)
            ->selectRaw($this->clasificacionMetodoPagoSql().' AS nombre')
            ->selectRaw('SUM(pago.monto) AS importe')
            ->groupBy('nombre')
            ->get()
            ->keyBy('nombre');
        $porCanal = (clone $ingresos)
            ->selectRaw("CASE WHEN origen.id_vendedor IS NULL THEN 'Web' ELSE 'POS' END AS nombre")
            ->selectRaw('SUM(pago.monto) AS importe')
            ->selectRaw('COUNT(pago.id)::integer AS pagos')
            ->groupBy('nombre')
            ->get()
            ->keyBy('nombre');

        $total = (float) $fila->total;
        $metodos = collect(['QR web', 'Efectivo', 'QR presencial'])->map(function (string $nombre) use ($porMetodo, $total): array {
            $importe = (float) ($porMetodo[$nombre]->importe ?? 0);

            return [
                'nombre' => $nombre,
                'importe' => $importe,
                'porcentaje' => $total > 0 ? round($importe / $total * 100, 1) : 0,
            ];
        });

        return [
            'total' => $total,
            'transacciones' => (int) $fila->transacciones,
            'metodos' => $metodos,
            'canales' => [
                'Web' => [
                    'importe' => (float) ($porCanal['Web']->importe ?? 0),
                    'pagos' => (int) ($porCanal['Web']->pagos ?? 0),
                ],
                'POS' => [
                    'importe' => (float) ($porCanal['POS']->importe ?? 0),
                    'pagos' => (int) ($porCanal['POS']->pagos ?? 0),
                ],
            ],
        ];
    }

    private function ingresosPorSemana(array $filtros): Collection
    {
        $query = $this->pagosConfirmadosQuery()
            ->whereRaw('pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)])
            ->selectRaw("DATE_TRUNC('week', pago.fecha_hora_confirmacion AT TIME ZONE ?) AS semana", [self::ZONA_HORARIA])
            ->selectRaw('SUM(pago.monto) AS importe')
            ->groupBy('semana')
            ->orderBy('semana')
            ->get();

        return $this->completarSemanas($query, $filtros, 'importe');
    }

    private function pagosPaginados(array $filtros): LengthAwarePaginator
    {
        $consulta = $this->pagosConfirmadosQuery()
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'origen.id_cliente')
            ->whereRaw('pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)])
            ->when($filtros['buscar'] !== '', function (Builder $query) use ($filtros): void {
                $patron = '%'.mb_strtolower($filtros['buscar']).'%';
                $query->where(function (Builder $query) use ($patron): void {
                    $query->whereRaw("LOWER('PAG-' || pago.id::text) LIKE ?", [$patron])
                        ->orWhereRaw(
                            "LOWER(COALESCE(to_jsonb(origen)->>'codigo_compra', "
                            ."'PED-' || origen.id::text)) LIKE ?",
                            [$patron],
                        )
                        ->orWhereRaw("LOWER(cliente.nombres || ' ' || cliente.apellidos) LIKE ?", [$patron]);
                });
            })
            ->select([
                'pago.id',
                'pago.fecha_hora_confirmacion',
                'pago.metodo_pago',
                'pago.monto',
                'origen.id as compra_id',
                'origen.id_vendedor',
                'cliente.nombres',
                'cliente.apellidos',
                'pago.id_cambio_producto',
            ])
            ->selectRaw("COALESCE(to_jsonb(origen)->>'codigo_compra', 'PED-' || origen.id::text) AS codigo_pedido")
            ->selectRaw($this->clasificacionMetodoPagoSql().' AS metodo_pago_clasificado')
            ->orderByDesc('pago.fecha_hora_confirmacion')
            ->orderByDesc('pago.id');

        return $consulta->paginate(10)->withQueryString();
    }

    private function filasCobros(array $filtros): array
    {
        $filas = $this->pagosConfirmadosQuery()
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'origen.id_cliente')
            ->whereRaw('pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)])
            ->when($filtros['buscar'] !== '', function (Builder $query) use ($filtros): void {
                $patron = '%'.mb_strtolower($filtros['buscar']).'%';
                $query->where(function (Builder $query) use ($patron): void {
                    $query->whereRaw("LOWER('PAG-' || pago.id::text) LIKE ?", [$patron])
                        ->orWhereRaw(
                            "LOWER(COALESCE(to_jsonb(origen)->>'codigo_compra', "
                            ."'PED-' || origen.id::text)) LIKE ?",
                            [$patron],
                        )
                        ->orWhereRaw("LOWER(COALESCE(cliente.nombres, '') || ' ' || COALESCE(cliente.apellidos, '')) LIKE ?", [$patron]);
                });
            })
            ->orderByDesc('pago.fecha_hora_confirmacion')
            ->orderByDesc('pago.id')
            ->select([
                'pago.id',
                'pago.fecha_hora_confirmacion',
                'pago.metodo_pago',
                'pago.monto',
                'origen.id as compra_id',
                'origen.id_vendedor',
                'cliente.nombres',
                'cliente.apellidos',
                'pago.id_cambio_producto',
            ])
            ->addSelect(DB::raw(
                "COALESCE(to_jsonb(origen)->>'codigo_compra', 'PED-' || origen.id::text) AS codigo_pedido",
            ))
            ->addSelect(DB::raw(
                $this->clasificacionMetodoPagoSql().' AS metodo_pago_clasificado',
            ))
            ->get();

        return $filas->map(fn (object $pago): array => [
            $this->fechaLocal($pago->fecha_hora_confirmacion),
            'PAG-'.str_pad((string) $pago->id, 6, '0', STR_PAD_LEFT),
            $pago->codigo_pedido,
            $pago->id_vendedor === null ? 'Web' : 'POS',
            $pago->id_cambio_producto === null ? 'Compra' : 'Cambio de producto',
            $pago->metodo_pago_clasificado,
            trim(($pago->nombres ?? '').' '.($pago->apellidos ?? '')) ?: 'Sin asociar',
            $this->dinero($pago->monto),
            'Confirmado',
        ])->all();
    }

    private function unidadesVendidasPorVariante(array $filtros): Collection
    {
        $movimientos = DB::table('movimiento_stock')
            ->join('compra', 'compra.id', '=', 'movimiento_stock.id_compra')
            ->joinSub($this->primerPagoQuery(), 'primer_pago', function ($join): void {
                $join->on('primer_pago.id_compra', '=', 'compra.id');
            })
            ->join('detalle_compra', function ($join): void {
                $join->on('detalle_compra.id_compra', '=', 'movimiento_stock.id_compra')
                    ->on('detalle_compra.id_detalle', '=', 'movimiento_stock.id_detalle_compra');
            })
            ->whereIn('compra.estado', self::ESTADOS_VENTA)
            ->whereIn('movimiento_stock.motivo', ['VENTA_POS', 'VENTA_WEB'])
            ->whereRaw('primer_pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('primer_pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)])
            ->whereExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('pago')
                    ->whereColumn('pago.id_compra', 'compra.id')
                    ->where('pago.estado', 'CONFIRMADO');
            })
            ->groupBy('movimiento_stock.id_variante_producto')
            ->select('movimiento_stock.id_variante_producto')
            ->selectRaw('SUM(ABS(movimiento_stock.cantidad))::integer AS unidades')
            ->selectRaw('SUM(ABS(movimiento_stock.cantidad) * detalle_compra.precio_unitario) AS ingresos')
            ->get()
            ->keyBy('id_variante_producto');

        $lineasReservasPagadas = $this->reservasCompletadasQuery($filtros)
            ->join('detalle_compra', 'detalle_compra.id_compra', '=', 'compra.id')
            ->groupBy('detalle_compra.id_variante_producto')
            ->select('detalle_compra.id_variante_producto')
            ->selectRaw('SUM(detalle_compra.cantidad)::integer AS unidades')
            ->selectRaw('SUM(detalle_compra.cantidad * detalle_compra.precio_unitario) AS ingresos')
            ->get();

        foreach ($lineasReservasPagadas as $linea) {
            $actual = $movimientos->get($linea->id_variante_producto);
            if ($actual) {
                $actual->unidades += (int) $linea->unidades;
                $actual->ingresos += (float) $linea->ingresos;
            } else {
                $movimientos->put($linea->id_variante_producto, (object) [
                    'unidades' => (int) $linea->unidades,
                    'ingresos' => (float) $linea->ingresos,
                ]);
            }
        }

        return $movimientos;
    }

    private function unidadesReservadasPorVariante(array $filtros): Collection
    {
        return DB::table('movimiento_stock')
            ->where('motivo', 'RESERVA')
            ->whereRaw('fecha_hora >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('fecha_hora < ?::timestamptz', [$this->fin($filtros)])
            ->groupBy('id_variante_producto')
            ->select('id_variante_producto')
            ->selectRaw('SUM(ABS(cantidad))::integer AS unidades')
            ->get()
            ->pluck('unidades', 'id_variante_producto');
    }

    private function filasProductos(array $filtros): array
    {
        $ventas = $this->unidadesVendidasPorVariante($filtros);
        $reservadas = $this->unidadesReservadasPorVariante($filtros);
        $productos = DB::table('variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->join('categoria_producto', 'categoria_producto.id', '=', 'producto.id_categoria_producto')
            ->orderBy('producto.nombre')
            ->orderBy('variante_producto.nombre')
            ->get([
                'variante_producto.id',
                'variante_producto.codigo',
                'variante_producto.nombre as variante',
                'variante_producto.calidad',
                'variante_producto.stock',
                'variante_producto.estado as estado_variante',
                'producto.nombre as producto',
                'producto.estado as estado_producto',
                'categoria_producto.nombre as categoria',
            ])
            ->map(function (object $variante) use ($ventas, $reservadas): object {
                $venta = $ventas->get($variante->id);
                $variante->unidades_vendidas = (int) ($venta->unidades ?? 0);
                $variante->ingresos = (float) ($venta->ingresos ?? 0);
                $variante->unidades_reservadas = (int) ($reservadas[$variante->id] ?? 0);

                return $variante;
            })
            ->filter(fn (object $variante): bool => $this->coincide(
                $filtros['buscar'],
                $variante->codigo,
                $variante->producto,
                $variante->variante,
            ));

        return $productos->map(fn (object $producto): array => [
            $producto->codigo,
            $producto->producto,
            $producto->variante,
            $producto->categoria,
            $producto->calidad ?? '—',
            $producto->unidades_vendidas,
            $producto->unidades_reservadas,
            $this->dinero($producto->ingresos),
            $producto->stock,
            $this->rotacion(
                $producto->unidades_vendidas,
                $producto->estado_variante,
                $producto->estado_producto,
            ),
        ])->all();
    }

    private function reservasRealizadasQuery(array $filtros): Builder
    {
        return $this->reservasBaseQuery()
            ->leftJoinSub($this->fechaCompletaQuery(), 'pago_completo', function ($join): void {
                $join->on('pago_completo.id_compra', '=', 'compra.id');
            })
            ->whereRaw('primer_pago.fecha_hora_confirmacion >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('primer_pago.fecha_hora_confirmacion < ?::timestamptz', [$this->fin($filtros)])
            ->select([
                'compra.id',
                'compra.total',
                'compra.anticipo',
                'compra.estado',
                'compra.fecha_hora_vencimiento',
                'compra.fecha_hora_cancelacion',
                'primer_pago.fecha_hora_confirmacion as realizada_en',
                'pago_completo.completada_en',
            ]);
    }

    private function reservasPaginadas(array $filtros): LengthAwarePaginator
    {
        $filas = $this->reservasRealizadasQuery($filtros)
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->leftJoinSub($this->pagosPorCompraQuery(), 'pagos', function ($join): void {
                $join->on('pagos.id_compra', '=', 'compra.id');
            })
            ->when($filtros['buscar'] !== '', function (Builder $query) use ($filtros): void {
                $patron = '%'.mb_strtolower($filtros['buscar']).'%';
                $query->where(function (Builder $query) use ($patron): void {
                    $query->whereRaw(
                        "LOWER(COALESCE(to_jsonb(compra)->>'codigo_compra', "
                        ."'PED-' || compra.id::text)) LIKE ?",
                        [$patron],
                    )
                        ->orWhereRaw("LOWER(COALESCE(cliente.nombres, '') || ' ' || COALESCE(cliente.apellidos, '')) LIKE ?", [$patron]);
                });
            })
            ->selectRaw("COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo")
            ->addSelect([
                'cliente.nombres',
                'cliente.apellidos',
                'pagos.total_confirmado',
            ])
            ->orderByDesc('primer_pago.fecha_hora_confirmacion')
            ->paginate(10)
            ->withQueryString();

        $filas->through(fn (object $fila): object => $this->etiquetarReserva($fila));

        return $filas;
    }

    private function filasReservas(array $filtros): array
    {
        $reservas = $this->reservasRealizadasQuery($filtros)
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->leftJoinSub($this->pagosPorCompraQuery(), 'pagos', function ($join): void {
                $join->on('pagos.id_compra', '=', 'compra.id');
            })
            ->when($filtros['buscar'] !== '', function (Builder $query) use ($filtros): void {
                $patron = '%'.mb_strtolower($filtros['buscar']).'%';
                $query->where(function (Builder $query) use ($patron): void {
                    $query->whereRaw(
                        "LOWER(COALESCE(to_jsonb(compra)->>'codigo_compra', "
                        ."'PED-' || compra.id::text)) LIKE ?",
                        [$patron],
                    )
                        ->orWhereRaw("LOWER(COALESCE(cliente.nombres, '') || ' ' || COALESCE(cliente.apellidos, '')) LIKE ?", [$patron]);
                });
            })
            ->selectRaw("COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo")
            ->addSelect(['cliente.nombres', 'cliente.apellidos', 'pagos.total_confirmado'])
            ->orderByDesc('primer_pago.fecha_hora_confirmacion')
            ->get()
            ->map(fn (object $fila): object => $this->etiquetarReserva($fila));

        return $reservas->map(fn (object $fila): array => [
            $fila->codigo,
            trim(($fila->nombres ?? '').' '.($fila->apellidos ?? '')) ?: 'Sin asociar',
            $this->fechaLocal($fila->realizada_en),
            $fila->cancelada_en,
            $this->dinero($fila->total),
            $this->dinero($fila->total_confirmado),
            $this->dinero(max(0, (float) $fila->total - (float) $fila->total_confirmado)),
            $fila->fecha_hora_vencimiento
                ? $this->fechaLocal($fila->fecha_hora_vencimiento)
                : '—',
            $fila->etiqueta_estado,
        ])->all();
    }

    private function etiquetarReserva(object $fila): object
    {
        $fila->etiqueta_estado = match (true) {
            $fila->estado === 'CANCELADO' => 'Cancelada',
            (float) ($fila->total_confirmado ?? 0) >= (float) $fila->total => 'Completada',
            in_array($fila->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
                && $fila->fecha_hora_vencimiento
                && CarbonImmutable::parse($fila->fecha_hora_vencimiento)->isFuture() => 'Activa',
            default => 'En proceso',
        };
        $fila->cancelada_en = $fila->estado === 'CANCELADO'
            ? ($fila->fecha_hora_cancelacion
                ? $this->fechaLocal($fila->fecha_hora_cancelacion)
                : $this->fechaLocal($fila->fecha_hora_vencimiento).' (vencimiento)')
            : '—';

        return $fila;
    }

    private function reservasBaseQuery(): Builder
    {
        return DB::table('compra')
            ->joinSub($this->primerPagoQuery(), 'primer_pago', function ($join): void {
                $join->on('primer_pago.id_compra', '=', 'compra.id');
            })
            ->whereNull('compra.id_vendedor')
            ->where('compra.anticipo', '>', 0)
            ->whereRaw('primer_pago.monto >= compra.anticipo');
    }

    private function reservasActivasQuery(): Builder
    {
        return $this->reservasBaseQuery()
            ->whereIn('compra.estado', ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'])
            ->where('compra.fecha_hora_vencimiento', '>', now())
            ->whereRaw('(SELECT COALESCE(SUM(pago_activo.monto), 0) FROM pago AS pago_activo WHERE pago_activo.id_compra = compra.id AND pago_activo.estado = ?) < compra.total', ['CONFIRMADO']);
    }

    private function cancelacionesQuery(array $filtros): Builder
    {
        return DB::table('compra')
            ->joinSub($this->primerPagoQuery(), 'primer_pago', function ($join): void {
                $join->on('primer_pago.id_compra', '=', 'compra.id');
            })
            ->whereNull('compra.id_vendedor')
            ->where('compra.anticipo', '>', 0)
            ->where('compra.estado', 'CANCELADO')
            ->whereRaw('primer_pago.monto >= compra.anticipo')
            ->whereExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('bitacora')
                    ->whereColumn('bitacora.id_compra', 'compra.id')
                    ->where('bitacora.accion', 'RESERVA_VENCIDA_LIBERADA');
            })
            ->whereRaw(
                'COALESCE(compra.fecha_hora_cancelacion, compra.fecha_hora_vencimiento) >= ?::timestamptz',
                [$this->inicio($filtros)],
            )
            ->whereRaw(
                'COALESCE(compra.fecha_hora_cancelacion, compra.fecha_hora_vencimiento) < ?::timestamptz',
                [$this->fin($filtros)],
            );
    }

    private function cancelacionesPorSemana(array $filtros): Collection
    {
        $filas = (clone $this->cancelacionesQuery($filtros))
            ->selectRaw("DATE_TRUNC('week', COALESCE(compra.fecha_hora_cancelacion, compra.fecha_hora_vencimiento) AT TIME ZONE ?) AS semana", [self::ZONA_HORARIA])
            ->selectRaw('COUNT(compra.id)::integer AS cantidad')
            ->groupBy('semana')
            ->orderBy('semana')
            ->get();

        return $this->completarSemanas($filas, $filtros, 'cantidad');
    }

    private function movimientosQuery(array $filtros): Builder
    {
        return DB::table('movimiento_stock')
            ->join('variante_producto', 'variante_producto.id', '=', 'movimiento_stock.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->leftJoin('usuario as responsable', 'responsable.id', '=', 'movimiento_stock.id_usuario_responsable')
            ->leftJoin('compra', 'compra.id', '=', 'movimiento_stock.id_compra')
            ->leftJoin('cambio_producto', 'cambio_producto.id', '=', 'movimiento_stock.id_cambio_producto')
            ->leftJoin('compra as compra_cambio', 'compra_cambio.id', '=', 'cambio_producto.id_compra')
            ->whereRaw('movimiento_stock.fecha_hora >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('movimiento_stock.fecha_hora < ?::timestamptz', [$this->fin($filtros)])
            ->when($filtros['buscar'] !== '', function (Builder $query) use ($filtros): void {
                $patron = '%'.mb_strtolower($filtros['buscar']).'%';
                $query->where(function (Builder $query) use ($patron): void {
                    $query->whereRaw('LOWER(variante_producto.codigo) LIKE ?', [$patron])
                        ->orWhereRaw('LOWER(producto.nombre || \' \' || variante_producto.nombre) LIKE ?', [$patron])
                        ->orWhereRaw('LOWER(COALESCE(responsable.nombres, \'\') || \' \' || COALESCE(responsable.apellidos, \'\')) LIKE ?', [$patron]);
                });
            });
    }

    private function movimientosPaginados(array $filtros): LengthAwarePaginator
    {
        $filas = $this->movimientosQuery($filtros)
            ->select([
                'movimiento_stock.id',
                'movimiento_stock.fecha_hora',
                'movimiento_stock.motivo',
                'movimiento_stock.cantidad',
                'variante_producto.codigo',
                'variante_producto.nombre as variante',
                'producto.nombre as producto',
                'responsable.nombres as responsable_nombres',
                'responsable.apellidos as responsable_apellidos',
                'compra.id as compra_id',
                'cambio_producto.id as cambio_id',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo_compra_formateado",
            )
            ->orderByDesc('movimiento_stock.fecha_hora')
            ->orderByDesc('movimiento_stock.id')
            ->paginate(10)
            ->withQueryString();

        $filas->through(fn (object $fila): object => $this->etiquetarMovimiento($fila));

        return $filas;
    }

    private function filasInventario(array $filtros): array
    {
        $filas = $this->movimientosQuery($filtros)
            ->select([
                'movimiento_stock.id',
                'movimiento_stock.fecha_hora',
                'movimiento_stock.motivo',
                'movimiento_stock.cantidad',
                'variante_producto.codigo',
                'variante_producto.nombre as variante',
                'producto.nombre as producto',
                'responsable.nombres as responsable_nombres',
                'responsable.apellidos as responsable_apellidos',
                'compra.id as compra_id',
                'cambio_producto.id as cambio_id',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo_compra_formateado",
            )
            ->orderByDesc('movimiento_stock.fecha_hora')
            ->orderByDesc('movimiento_stock.id')
            ->get()
            ->map(fn (object $fila): object => $this->etiquetarMovimiento($fila));

        return $filas->map(fn (object $fila): array => [
            $this->fechaLocal($fila->fecha_hora),
            $fila->producto,
            $fila->variante,
            $fila->codigo,
            $fila->etiqueta,
            $fila->clasificacion,
            ($fila->cantidad > 0 ? '+' : '').$fila->cantidad,
            $fila->responsable,
            $fila->referencia,
        ])->all();
    }

    private function etiquetarMovimiento(object $fila): object
    {
        [$fila->etiqueta, $fila->clasificacion] = match ($fila->motivo) {
            'STOCK_INICIAL' => ['Stock inicial', 'Físico'],
            'REPOSICION' => ['Reposición', 'Físico'],
            'VENTA_POS' => ['Venta POS', 'Físico'],
            'VENTA_WEB' => ['Venta web', 'Físico'],
            'RESERVA' => ['Reserva', 'Disponibilidad comercial'],
            'LIBERACION_RESERVA' => ['Liberación de reserva', 'Disponibilidad comercial'],
            'AJUSTE' => $fila->cantidad > 0
                ? ['Ajuste positivo', 'Físico']
                : ['Ajuste negativo', 'Físico'],
            'DANO' => ['Daño o merma', 'Físico'],
            'CAMBIO_DEVOLUCION' => ['Cambio · devolución', 'Físico'],
            'CAMBIO_REEMPLAZO' => ['Cambio · reemplazo', 'Físico'],
            default => [$fila->motivo, 'Físico'],
        };
        $fila->responsable = trim(($fila->responsable_nombres ?? '').' '.($fila->responsable_apellidos ?? ''))
            ?: 'Sistema';
        $fila->referencia = $fila->compra_id
            ? $fila->codigo_compra_formateado
            : ($fila->cambio_id ? 'CAM-'.str_pad((string) $fila->cambio_id, 6, '0', STR_PAD_LEFT) : '—');

        return $fila;
    }

    private function gruposMovimiento(array $filtros): array
    {
        return $this->movimientosQuery($filtros)
            ->selectRaw("CASE WHEN motivo = 'AJUSTE' AND cantidad > 0 THEN 'AJUSTE_POSITIVO' WHEN motivo = 'AJUSTE' THEN 'AJUSTE_NEGATIVO' ELSE motivo END AS tipo")
            ->selectRaw('SUM(ABS(cantidad))::integer AS cantidad')
            ->groupBy('tipo')
            ->get()
            ->mapWithKeys(fn (object $fila): array => [$fila->tipo => (int) $fila->cantidad])
            ->all();
    }

    private function primerPagoQuery(): Builder
    {
        return DB::table('pago')
            ->where('estado', 'CONFIRMADO')
            ->whereNotNull('id_compra')
            ->groupBy('id_compra')
            ->select('id_compra')
            ->selectRaw('MIN(fecha_hora_confirmacion) AS fecha_hora_confirmacion')
            ->selectRaw('(ARRAY_AGG(monto ORDER BY fecha_hora_confirmacion, id))[1] AS monto');
    }

    private function pagosPorCompraQuery(): Builder
    {
        return DB::table('pago')
            ->where('estado', 'CONFIRMADO')
            ->whereNotNull('id_compra')
            ->groupBy('id_compra')
            ->select('id_compra')
            ->selectRaw('SUM(monto) AS total_confirmado');
    }

    private function fechaCompletaQuery(): Builder
    {
        $acumulados = DB::table('pago')
            ->join('compra', 'compra.id', '=', 'pago.id_compra')
            ->where('pago.estado', 'CONFIRMADO')
            ->whereNotNull('pago.id_compra')
            ->select([
                'pago.id_compra',
                'pago.id',
                'pago.fecha_hora_confirmacion',
                'compra.total',
            ])
            ->selectRaw(
                'SUM(pago.monto) OVER (PARTITION BY pago.id_compra '
                .'ORDER BY pago.fecha_hora_confirmacion, pago.id) AS acumulado',
            );

        return DB::query()
            ->fromSub($acumulados, 'acumulados')
            ->whereColumn('acumulados.acumulado', '>=', 'acumulados.total')
            ->groupBy('acumulados.id_compra')
            ->select('acumulados.id_compra')
            ->selectRaw('MIN(acumulados.fecha_hora_confirmacion) AS completada_en');
    }

    private function reservasCompletadasQuery(array $filtros): Builder
    {
        return DB::table('compra')
            ->joinSub($this->fechaCompletaQuery(), 'pago_completo', function ($join): void {
                $join->on('pago_completo.id_compra', '=', 'compra.id');
            })
            ->whereNull('compra.id_vendedor')
            ->where('compra.anticipo', '>', 0)
            ->where('compra.estado', '<>', 'CANCELADO')
            ->whereRaw('pago_completo.completada_en >= ?::timestamptz', [$this->inicio($filtros)])
            ->whereRaw('pago_completo.completada_en < ?::timestamptz', [$this->fin($filtros)]);
    }

    private function pagosConfirmadosQuery(): Builder
    {
        $cambiosCompra = DB::table('cambio_producto')
            ->select(['id', 'id_compra']);

        return DB::table('pago')
            ->leftJoin('compra as compra_pago', 'compra_pago.id', '=', 'pago.id_compra')
            ->leftJoinSub($cambiosCompra, 'cambio_origen', function ($join): void {
                $join->on('cambio_origen.id', '=', 'pago.id_cambio_producto');
            })
            ->leftJoin('compra as compra_cambio', 'compra_cambio.id', '=', 'cambio_origen.id_compra')
            ->leftJoin('compra as origen', function ($join): void {
                $join->on('origen.id', '=', DB::raw('COALESCE(compra_pago.id, compra_cambio.id)'));
            })
            ->where('pago.estado', 'CONFIRMADO')
            ->whereRaw('((pago.id_compra IS NOT NULL) OR (pago.id_cambio_producto IS NOT NULL))');
    }

    private function clasificacionMetodoPagoSql(): string
    {
        return <<<'SQL'
            CASE
                WHEN pago.metodo_pago <> 'QR' THEN 'Efectivo'
                WHEN pago.id_cambio_producto IS NOT NULL
                    OR origen.id_vendedor IS NOT NULL
                    OR EXISTS (
                        SELECT 1
                        FROM bitacora AS bitacora_saldo_presencial
                        WHERE bitacora_saldo_presencial.id_compra = pago.id_compra
                          AND bitacora_saldo_presencial.accion = 'SALDO_RESERVA_COBRADO_PRESENCIAL'
                          AND bitacora_saldo_presencial.fecha_hora = pago.fecha_hora
                    )
                    THEN 'QR presencial'
                ELSE 'QR web'
            END
            SQL;
    }

    private function filasResumen(array $filtros): array
    {
        $ventas = $this->resumenVentas($filtros);
        $ingresos = $this->resumenIngresos($filtros);

        return [
            ['Indicador', 'Valor', 'Unidad'],
            ['Ingresos cobrados', $this->dinero($ingresos['total']), 'BOB'],
            ['Ingresos · QR web', $this->dinero($ingresos['metodos'][0]['importe']), 'BOB'],
            ['Ingresos · Efectivo', $this->dinero($ingresos['metodos'][1]['importe']), 'BOB'],
            ['Ingresos · QR presencial', $this->dinero($ingresos['metodos'][2]['importe']), 'BOB'],
            ['Venta original web', $this->dinero($ventas['canales']['Web']['importe']), 'BOB'],
            ['Ventas vigentes web', $ventas['canales']['Web']['cantidad'], 'compras'],
            ['Venta original POS', $this->dinero($ventas['canales']['POS']['importe']), 'BOB'],
            ['Ventas vigentes POS', $ventas['canales']['POS']['cantidad'], 'compras'],
            ['Reservas canceladas por vencimiento', $this->cancelacionesQuery($filtros)->count(), 'reservas'],
        ];
    }

    private function canalesResumen(array $datosVentas, array $ingresos): array
    {
        return [
            'Web' => [
                'cantidad' => $datosVentas['canales']['Web']['cantidad'],
                'importe' => $ingresos['canales']['Web']['importe'],
                'pagos' => $ingresos['canales']['Web']['pagos'],
                'venta_original' => $datosVentas['canales']['Web']['importe'],
            ],
            'POS' => [
                'cantidad' => $datosVentas['canales']['POS']['cantidad'],
                'importe' => $ingresos['canales']['POS']['importe'],
                'pagos' => $ingresos['canales']['POS']['pagos'],
                'venta_original' => $datosVentas['canales']['POS']['importe'],
            ],
        ];
    }

    private function completarSemanas(Collection $filas, array $filtros, string $metrica): Collection
    {
        $porSemana = $filas->keyBy(
            fn (object $fila): string => CarbonImmutable::parse(
                $fila->semana,
                self::ZONA_HORARIA,
            )->startOfWeek(CarbonImmutable::MONDAY)->toDateString(),
        );
        $primeraSemana = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $filtros['desde'],
            self::ZONA_HORARIA,
        )->startOfWeek(CarbonImmutable::MONDAY);
        $ultimaFecha = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $filtros['hasta'],
            self::ZONA_HORARIA,
        );
        $semanas = collect();

        for ($inicioSemana = $primeraSemana;
            $inicioSemana->lessThanOrEqualTo($ultimaFecha);
            $inicioSemana = $inicioSemana->addWeek()) {
            $valor = $porSemana->get($inicioSemana->toDateString());
            $semanas->push([
                'etiqueta' => $inicioSemana->format('d/m'),
                $metrica => $valor ? (float) $valor->{$metrica} : 0,
            ]);
        }

        return $semanas;
    }

    private function inicio(array $filtros): string
    {
        return $filtros['inicio_utc']->format('Y-m-d H:i:sP');
    }

    private function fin(array $filtros): string
    {
        return $filtros['fin_utc']->format('Y-m-d H:i:sP');
    }

    private function fechaLocal(string|\DateTimeInterface|null $fecha): string
    {
        return $fecha
            ? CarbonImmutable::parse($fecha)->setTimezone(self::ZONA_HORARIA)->format('d/m/Y H:i')
            : '—';
    }

    private function dinero(string|int|float|null $importe): string
    {
        return 'Bs '.number_format((float) $importe, 2, ',', '.');
    }

    private function rotacion(int $unidades, string $estadoVariante, string $estadoProducto): string
    {
        return $unidades > 0
            ? 'Con ventas'
            : ($estadoVariante === 'ACTIVO' && $estadoProducto === 'ACTIVO'
                ? 'Sin ventas'
                : 'Sin ventas · inactivo');
    }

    private function coincide(string $buscar, string ...$valores): bool
    {
        if ($buscar === '') {
            return true;
        }

        foreach ($valores as $valor) {
            if (str_contains(mb_strtolower($valor), mb_strtolower($buscar))) {
                return true;
            }
        }

        return false;
    }

    private function paginadorColeccion(Collection $coleccion, int $pagina): LengthAwarePaginator
    {
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $coleccion->forPage($pagina, 10)->values(),
            $coleccion->count(),
            10,
            $pagina,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }
}
