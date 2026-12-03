<?php

namespace App\Services\Cambios;

use App\Models\Usuario;
use App\Services\Compras\GestionPedidosService;
use App\Services\Inventario\InventarioService;
use App\Support\ImagenProducto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class GestionCambiosService
{
    public function __construct(private readonly InventarioService $inventario) {}

    public function sugerenciasReemplazo(
        string $codigoCompra,
        int $detalleId,
        string $termino,
    ): array {
        $compra = $this->compraElegible(trim($codigoCompra));
        if (! $compra) {
            return [];
        }

        $detalle = DB::table('detalle_compra')
            ->where('id_compra', $compra->id)
            ->where('id_detalle', $detalleId)
            ->first(['cantidad', 'precio_unitario']);

        if (! $detalle) {
            return [];
        }

        $cantidadCambiada = DB::table('cambio_producto')
            ->where('id_compra', $compra->id)
            ->where('id_detalle_compra', $detalleId)
            ->count();

        if ($cantidadCambiada >= (int) $detalle->cantidad) {
            return [];
        }

        return $this->buscarReemplazos(
            trim($termino),
            $this->centavos((string) $detalle->precio_unitario),
        )->map(fn ($variante): array => [
            'id' => (int) $variante->id,
            'codigo' => $variante->codigo,
            'nombre' => $variante->nombre,
            'calidad' => $variante->calidad,
            'precio' => (string) $variante->precio,
            'stock_disponible' => (int) $variante->unidades_disponibles,
            'producto_nombre' => $variante->producto_nombre,
            'modelo' => $variante->modelo,
            'imagen_url' => $variante->imagen_url,
            'puede_seleccionar' => $variante->puede_seleccionar,
        ])->all();
    }

    public function datosPantalla(array $filtros): array
    {
        $codigo = trim((string) ($filtros['codigo_compra'] ?? ''));
        $compras = $codigo === ''
            ? $this->listadoCompras($filtros)
            : null;
        $compra = $codigo === ''
            ? null
            : $this->compraElegible($codigo);

        if (! $compra) {
            return [
                'compras' => $compras,
                'compra' => null,
                'lineas' => collect(),
                'cambios' => [],
                'totalUnidades' => 0,
                'totalDiferenciaCentavos' => 0,
                'variantesPorCambio' => [],
                'seleccionados' => [],
            ];
        }

        $lineas = $this->lineasElegibles((int) $compra->id);
        $cambios = [];
        $variantesPorCambio = [];
        $seleccionados = [];
        $totalUnidades = 0;
        $totalDiferenciaCentavos = 0;

        foreach ($lineas as $linea) {
            $cantidad = min(
                (int) ($filtros['unidades'][$linea->id_detalle] ?? 0),
                (int) $linea->unidades_disponibles_cambio,
            );
            $reemplazos = $filtros['reemplazos'][$linea->id_detalle] ?? [];
            $condiciones = $filtros['condiciones'][$linea->id_detalle] ?? [];
            $busquedas = $filtros['buscar_reemplazo'][$linea->id_detalle] ?? [];

            for ($unidad = 1; $unidad <= $cantidad; $unidad++) {
                $clave = $linea->id_detalle.':'.$unidad;
                $reemplazoId = isset($reemplazos[$unidad]) ? (int) $reemplazos[$unidad] : null;
                $reemplazo = $reemplazoId
                    ? $this->varianteElegible($reemplazoId, (int) $linea->precio_unitario)
                    : null;

                $cambio = [
                    'id_detalle_compra' => (int) $linea->id_detalle,
                    'unidad' => $unidad,
                    'clave' => $clave,
                    'original' => $linea,
                    'reemplazo' => $reemplazo,
                    'condicion' => in_array(
                        $condiciones[$unidad] ?? 'APTO',
                        ['APTO', 'DEFECTO_ORIGEN'],
                        true,
                    ) ? ($condiciones[$unidad] ?? 'APTO') : 'APTO',
                    'buscar' => trim((string) ($busquedas[$unidad] ?? '')),
                    'diferencia_centavos' => $reemplazo
                        ? max(0, $this->centavos((string) $reemplazo->precio)
                            - $this->centavos((string) $linea->precio_unitario))
                        : null,
                ];
                $cambios[] = $cambio;
                $seleccionados[$clave] = $reemplazo;
                $totalUnidades++;

                if ($reemplazo) {
                    $totalDiferenciaCentavos += $cambio['diferencia_centavos'];
                }

                $variantesPorCambio[$clave] = $reemplazo
                    ? collect()
                    : $this->buscarReemplazos(
                        $cambio['buscar'],
                        $this->centavos((string) $linea->precio_unitario),
                    );
            }
        }

        return [
            'compras' => null,
            'compra' => $compra,
            'lineas' => $lineas,
            'cambios' => $cambios,
            'totalUnidades' => $totalUnidades,
            'totalDiferenciaCentavos' => $totalDiferenciaCentavos,
            'variantesPorCambio' => $variantesPorCambio,
            'seleccionados' => $seleccionados,
        ];
    }

    private function listadoCompras(array $filtros): LengthAwarePaginator
    {
        $consulta = DB::table('compra')
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->select([
                'compra.id',
                'compra.estado',
                'compra.fecha_hora',
                'compra.total',
                'compra.id_vendedor',
                'cliente.codigo_usuario as codigo_cliente',
                'cliente.nombres as cliente_nombres',
                'cliente.apellidos as cliente_apellidos',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', "
                ."'PED-' || compra.id::text) AS codigo_compra",
            )
            ->selectSub(
                DB::table('pago')
                    ->selectRaw('COALESCE(SUM(monto), 0)')
                    ->whereColumn('pago.id_compra', 'compra.id')
                    ->where('pago.estado', 'CONFIRMADO'),
                'monto_confirmado',
            )
            ->orderByDesc('compra.fecha_hora')
            ->orderByDesc('compra.id');

        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        if ($buscar !== '') {
            $patron = '%'.mb_strtolower($buscar).'%';

            $consulta->where(function (Builder $query) use ($patron): void {
                $query->whereRaw(
                    "LOWER(COALESCE(to_jsonb(compra)->>'codigo_compra', "
                    ."'PED-' || compra.id::text)) LIKE ?",
                    [$patron],
                )->orWhereRaw(
                    "LOWER(COALESCE(cliente.codigo_usuario, '')) LIKE ?",
                    [$patron],
                )->orWhereRaw(
                    "LOWER(COALESCE(cliente.nombres, '') || ' ' "
                    ."|| COALESCE(cliente.apellidos, '')) LIKE ?",
                    [$patron],
                );
            });
        }

        $canal = $filtros['canal'] ?? 'todos';
        if ($canal === 'web') {
            $consulta->whereNull('compra.id_vendedor');
        } elseif ($canal === 'pos') {
            $consulta->whereNotNull('compra.id_vendedor');
        }

        $estado = $filtros['estado'] ?? 'todos';
        if ($estado !== 'todos') {
            $consulta->where('compra.estado', $estado);
        }

        $porPagina = (int) ($filtros['por_pagina'] ?? 10);
        if (! in_array($porPagina, [10, 15, 20], true)) {
            $porPagina = 10;
        }

        $compras = $consulta
            ->paginate($porPagina)
            ->withQueryString();

        $etiquetasEstado = GestionPedidosService::estados();
        foreach ($compras as $compra) {
            $compra->canal = $compra->id_vendedor === null ? 'Pedido web' : 'Venta POS';
            $compra->etiqueta_estado = $etiquetasEstado[$compra->estado] ?? $compra->estado;
            $compra->puede_seleccionar = $compra->estado === 'ENTREGADO'
                && $this->centavos((string) $compra->monto_confirmado)
                    >= $this->centavos((string) $compra->total);
        }

        return $compras;
    }

    /**
     * @return array{mensaje: string}
     */
    public function registrar(Usuario $usuario, array $datos): array
    {
        $cacheKey = 'vendedor.cambios.confirmacion.'.hash_hmac(
            'sha256',
            $datos['nonce'],
            (string) config('app.key'),
        );

        if (! Cache::add($cacheKey, 'procesando', now()->addDay())) {
            throw ValidationException::withMessages([
                'cambios' => 'Esta confirmación ya fue recibida. Comprueba el resultado antes de volver a intentarlo.',
            ]);
        }

        try {
            $diferenciaTotal = DB::transaction(function () use ($usuario, $datos): int {
                $responsable = DB::table('usuario')
                    ->where('id', $usuario->id)
                    ->lockForUpdate()
                    ->first(['rol', 'estado']);

                if (! $responsable
                    || ! in_array($responsable->rol, ['VENDEDOR', 'ADMINISTRADOR'], true)
                    || (int) $responsable->estado !== 1) {
                    throw ValidationException::withMessages([
                        'cambios' => 'La cuenta no está autorizada para registrar cambios.',
                    ]);
                }

                $compra = DB::table('compra')
                    ->whereRaw(
                        "lower(COALESCE(to_jsonb(compra)->>'codigo_compra', "
                        ."'PED-' || compra.id::text)) = ?",
                        [mb_strtolower(trim($datos['codigo_compra']))],
                    )
                    ->select('compra.*')
                    ->selectRaw(
                        "COALESCE(to_jsonb(compra)->>'codigo_compra', "
                        ."'PED-' || compra.id::text) AS codigo_compra",
                    )
                    ->lockForUpdate()
                    ->first();

                if (! $compra || $compra->estado !== 'ENTREGADO') {
                    throw ValidationException::withMessages([
                        'codigo_compra' => 'Solo se admiten compras entregadas.',
                    ]);
                }

                $pagado = (int) DB::table('pago')
                    ->where('id_compra', $compra->id)
                    ->where('estado', 'CONFIRMADO')
                    ->selectRaw('COALESCE(SUM(monto) * 100, 0)::bigint AS total_centavos')
                    ->value('total_centavos');

                if ($pagado < $this->centavos((string) $compra->total)) {
                    throw ValidationException::withMessages([
                        'codigo_compra' => 'La compra debe estar pagada completamente.',
                    ]);
                }

                $detalleIds = collect($datos['cambios'])
                    ->pluck('id_detalle_compra')
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->sort()
                    ->values();
                $detalles = DB::table('detalle_compra')
                    ->where('id_compra', $compra->id)
                    ->whereIn('id_detalle', $detalleIds)
                    ->orderBy('id_detalle')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_detalle');

                if ($detalles->count() !== $detalleIds->count()) {
                    throw ValidationException::withMessages([
                        'cambios' => 'Un artículo ya no pertenece a la compra seleccionada.',
                    ]);
                }

                $cantidadesSolicitadas = collect($datos['cambios'])
                    ->countBy(fn (array $cambio): int => (int) $cambio['id_detalle_compra']);
                foreach ($cantidadesSolicitadas as $detalleId => $cantidad) {
                    $detalle = $detalles->get($detalleId);
                    $previos = DB::table('cambio_producto')
                        ->where('id_compra', $compra->id)
                        ->where('id_detalle_compra', $detalleId)
                        ->count();

                    if ($previos + $cantidad > (int) $detalle->cantidad) {
                        throw ValidationException::withMessages([
                            'cambios' => 'La cantidad seleccionada supera las unidades que quedan disponibles para cambio.',
                        ]);
                    }
                }

                $varianteReemplazoIds = collect($datos['cambios'])
                    ->pluck('id_variante_reemplazo')
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->sort()
                    ->values();
                $varianteIds = $varianteReemplazoIds
                    ->merge($detalles->pluck('id_variante_producto')->map(fn ($id): int => (int) $id))
                    ->unique()
                    ->sort()
                    ->values();
                $variantesBloqueadas = DB::table('variante_producto')
                    ->whereIn('id', $varianteIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                $variantes = $this->inventario->consultaDisponibilidad()
                    ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
                    ->addSelect('producto.nombre as producto_nombre')
                    ->whereIn('variante_producto.id', $varianteReemplazoIds)
                    ->where('variante_producto.estado', 'ACTIVO')
                    ->whereExists(function ($query): void {
                        $query->selectRaw('1')
                            ->from('producto')
                            ->whereColumn('producto.id', 'variante_producto.id_producto')
                            ->where('producto.estado', 'ACTIVO');
                    })
                    ->get()
                    ->keyBy('id');

                if ($variantesBloqueadas->count() !== $varianteIds->count()) {
                    throw ValidationException::withMessages([
                        'disponibilidad' => 'Un artículo de reemplazo dejó de estar disponible. Elige otro producto.',
                    ]);
                }

                $cantidadesReemplazo = collect($datos['cambios'])
                    ->countBy(fn (array $cambio): int => (int) $cambio['id_variante_reemplazo']);
                $lineasValidadas = [];
                $diferenciaTotal = 0;
                foreach ($datos['cambios'] as $cambio) {
                    $detalleId = (int) $cambio['id_detalle_compra'];
                    $varianteId = (int) $cambio['id_variante_reemplazo'];
                    $detalle = $detalles->get($detalleId);
                    $variante = $variantes->get($varianteId);
                    $varianteBloqueada = $variantesBloqueadas->get($varianteId);

                    if (! $variante || ! $varianteBloqueada || $variante->qr_inicial_vencido) {
                        throw ValidationException::withMessages([
                            'disponibilidad' => 'El producto seleccionado ya no está disponible. Selecciona otro artículo.',
                        ]);
                    }

                    $disponible = (int) $variante->stock - (int) $variante->qr_pendientes;
                    if ($disponible < (int) $cantidadesReemplazo[$varianteId]) {
                        throw ValidationException::withMessages([
                            'disponibilidad' => 'Producto: '.$variante->producto_nombre
                                .' — '.$variante->nombre.'. Solicitadas: '
                                .$cantidadesReemplazo[$varianteId].'. Disponibles: '
                                .max(0, $disponible).'. Selecciona otro artículo de reemplazo.',
                        ]);
                    }

                    $precioOriginal = $this->centavos((string) $detalle->precio_unitario);
                    $precioReemplazo = $this->centavos((string) $variante->precio);
                    if ($precioReemplazo < $precioOriginal) {
                        throw ValidationException::withMessages([
                            'cambios' => 'El producto de reemplazo no puede costar menos que el artículo original.',
                        ]);
                    }

                    $diferencia = $precioReemplazo - $precioOriginal;
                    $diferenciaTotal += $diferencia;
                    $lineasValidadas[] = [
                        'detalle_id' => $detalleId,
                        'variante_original_id' => (int) $detalle->id_variante_producto,
                        'variante_id' => $varianteId,
                        'condicion' => $cambio['condicion_devuelto'],
                        'precio_reemplazo' => $this->decimal($precioReemplazo),
                        'diferencia' => $diferencia,
                    ];
                }

                $this->validarCobro($datos, $diferenciaTotal);

                foreach ($lineasValidadas as $linea) {
                    $cambioId = DB::table('cambio_producto')->insertGetId([
                        'precio_reemplazo' => $linea['precio_reemplazo'],
                        'condicion_devuelto' => $linea['condicion'] === 'APTO'
                            ? 'APTO PARA REVENTA'
                            : 'DEFECTO DE ORIGEN',
                        'id_usuario_responsable' => $usuario->id,
                        'id_variante_reemplazo' => $linea['variante_id'],
                        'id_compra' => $compra->id,
                        'id_detalle_compra' => $linea['detalle_id'],
                    ]);

                    if ($linea['condicion'] === 'APTO') {
                        $this->registrarMovimiento(
                            $linea['variante_original_id'],
                            1,
                            'CAMBIO_DEVOLUCION',
                            (int) $cambioId,
                            (int) $usuario->id,
                            (int) $compra->id,
                            'Artículo devuelto apto para reventa; condición registrada: '
                                .$linea['condicion'].'.',
                        );
                    }

                    $this->registrarMovimiento(
                        $linea['variante_id'],
                        -1,
                        'CAMBIO_REEMPLAZO',
                        (int) $cambioId,
                        (int) $usuario->id,
                        (int) $compra->id,
                        'Artículo de reemplazo entregado; condición devuelta registrada: '
                            .$linea['condicion'].'.',
                    );

                    if ($linea['diferencia'] > 0) {
                        DB::table('pago')->insert([
                            'monto' => $this->decimal($linea['diferencia']),
                            'metodo_pago' => $datos['metodo_pago'],
                            'estado' => 'CONFIRMADO',
                            'fecha_hora_confirmacion' => now(),
                            'id_cambio_producto' => $cambioId,
                        ]);
                    }
                }

                if (filled($datos['observacion'] ?? null)) {
                    DB::table('bitacora')->insert([
                        'modulo' => 'Cambios',
                        'accion' => 'OBSERVACION_COBRO_CAMBIO',
                        'detalle' => 'Compra '.$compra->codigo_compra.': '
                            .trim($datos['observacion']),
                        'id_compra' => $compra->id,
                        'id_usuario' => $usuario->id,
                    ]);
                }

                return $diferenciaTotal;
            }, 3);
        } catch (\Throwable $error) {
            Cache::forget($cacheKey);

            throw $error;
        }

        return [
            'mensaje' => $diferenciaTotal > 0
                ? 'El cambio y el cobro adicional se registraron correctamente.'
                : 'El cambio se registró correctamente.',
        ];
    }

    private function compraElegible(string $codigo): ?object
    {
        $compra = DB::table('compra')
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->leftJoin('usuario as vendedor', 'vendedor.id', '=', 'compra.id_vendedor')
            ->whereRaw(
                "lower(COALESCE(to_jsonb(compra)->>'codigo_compra', "
                ."'PED-' || compra.id::text)) = ?",
                [mb_strtolower($codigo)],
            )
            ->where('compra.estado', 'ENTREGADO')
            ->select([
                'compra.id',
                'compra.estado',
                'compra.fecha_hora',
                'compra.total',
                'cliente.nombres as cliente_nombres',
                'cliente.apellidos as cliente_apellidos',
                'vendedor.id as vendedor_id',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', "
                ."'PED-' || compra.id::text) AS codigo_compra",
            )
            ->first();

        if (! $compra) {
            return null;
        }

        $pagado = DB::table('pago')
            ->where('id_compra', $compra->id)
            ->where('estado', 'CONFIRMADO')
            ->sum('monto');

        if ($this->centavos((string) $pagado) < $this->centavos((string) $compra->total)) {
            return null;
        }

        $compra->modalidad = $compra->vendedor_id === null ? 'Compra web' : 'Compra POS';

        return $compra;
    }

    private function lineasElegibles(int $compraId)
    {
        $lineas = DB::table('detalle_compra')
            ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->leftJoin('imagen_variante', function ($join): void {
                $join->on('imagen_variante.id_variante_producto', '=', 'variante_producto.id')
                    ->where('imagen_variante.orden', '=', 1);
            })
            ->where('detalle_compra.id_compra', $compraId)
            ->orderBy('detalle_compra.id_detalle')
            ->get([
                'detalle_compra.id_detalle',
                'detalle_compra.cantidad',
                'detalle_compra.precio_unitario',
                'detalle_compra.id_variante_producto',
                'variante_producto.codigo',
                'variante_producto.nombre as variante_nombre',
                'variante_producto.precio as precio_actual',
                'producto.nombre as producto_nombre',
                'imagen_variante.ruta_url as imagen',
            ]);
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

        return $lineas->map(function ($linea) use ($cambiosPorDetalle): object {
                $linea->cambios = $cambiosPorDetalle->get($linea->id_detalle, collect());
                $linea->cantidad_cambiada = $linea->cambios->count();
                $linea->unidades_disponibles_cambio = max(
                    0,
                    (int) $linea->cantidad - $linea->cantidad_cambiada,
                );
                $linea->imagen_url = ImagenProducto::url($linea->imagen);

                return $linea;
            });
    }

    private function buscarReemplazos(string $buscar, int $precioMinimoCentavos)
    {
        $termino = trim($buscar);

        if ($termino === '') {
            return collect();
        }

        return $this->inventario->consultaDisponibilidad()
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->leftJoin('imagen_variante', function ($join): void {
                $join->on('imagen_variante.id_variante_producto', '=', 'variante_producto.id')
                    ->where('imagen_variante.orden', '=', 1);
            })
            ->addSelect([
                'producto.nombre as producto_nombre',
                'producto.modelo',
                'imagen_variante.ruta_url as imagen',
            ])
            ->where('variante_producto.estado', 'ACTIVO')
            ->where('producto.estado', 'ACTIVO')
            ->whereRaw(
                'producto.nombre ILIKE ?',
                ['%'.addcslashes($termino, '%_\\').'%'],
            )
            ->whereRaw('variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0) > 0')
            ->whereNotExists(function (Builder $query): void {
                $this->qrInicialVencido($query);
            })
            ->orderBy('producto.nombre')
            ->orderBy('variante_producto.nombre')
            ->limit(8)
            ->get([
                'variante_producto.id',
                'variante_producto.codigo',
                'variante_producto.nombre',
                'variante_producto.calidad',
                'variante_producto.precio',
                'variante_producto.stock',
                'variante_producto.qr_pendientes',
                'variante_producto.unidades_disponibles',
                'producto.nombre as producto_nombre',
                'producto.modelo',
                'imagen_variante.ruta_url as imagen',
            ])
            ->map(function ($variante) use ($precioMinimoCentavos): object {
                $variante->imagen_url = ImagenProducto::url($variante->imagen);
                $variante->puede_seleccionar = $this->centavos((string) $variante->precio)
                    >= $precioMinimoCentavos;

                return $variante;
            });
    }

    private function varianteElegible(int $varianteId, int $precioMinimoCentavos): ?object
    {
        $variante = $this->inventario->consultaDisponibilidad()
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->leftJoin('imagen_variante', function ($join): void {
                $join->on('imagen_variante.id_variante_producto', '=', 'variante_producto.id')
                    ->where('imagen_variante.orden', '=', 1);
            })
            ->addSelect([
                'producto.nombre as producto_nombre',
                'imagen_variante.ruta_url as imagen',
            ])
            ->where('variante_producto.id', $varianteId)
            ->where('variante_producto.estado', 'ACTIVO')
            ->where('producto.estado', 'ACTIVO')
            ->whereRaw('(variante_producto.precio * 100)::bigint >= ?', [$precioMinimoCentavos])
            ->whereRaw('variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0) > 0')
            ->whereNotExists(function (Builder $query): void {
                $this->qrInicialVencido($query);
            })
            ->first([
                'variante_producto.id',
                'variante_producto.codigo',
                'variante_producto.nombre',
                'variante_producto.precio',
                'variante_producto.unidades_disponibles',
                'producto.nombre as producto_nombre',
                'imagen_variante.ruta_url as imagen',
            ]);

        if ($variante) {
            $variante->imagen_url = ImagenProducto::url($variante->imagen);
        }

        return $variante;
    }

    private function qrInicialVencido(Builder $query): void
    {
        $query->selectRaw('1')
            ->from('detalle_compra as detalle_qr_vencido')
            ->join('compra as compra_qr_vencido', 'compra_qr_vencido.id', '=', 'detalle_qr_vencido.id_compra')
            ->join('pago as pago_qr_vencido', function ($join): void {
                $join->on('pago_qr_vencido.id_compra', '=', 'compra_qr_vencido.id')
                    ->where('pago_qr_vencido.estado', 'PENDIENTE')
                    ->whereNotNull('pago_qr_vencido.fecha_vencimiento_qr');
            })
            ->whereColumn('detalle_qr_vencido.id_variante_producto', 'variante_producto.id')
            ->whereNull('compra_qr_vencido.id_vendedor')
            ->where('compra_qr_vencido.estado', 'PENDIENTE_PAGO')
            ->whereRaw(
                "pago_qr_vencido.fecha_vencimiento_qr + INTERVAL '2 minutes' <= CURRENT_TIMESTAMP",
            );
    }

    private function validarCobro(array $datos, int $diferenciaTotal): void
    {
        if ($diferenciaTotal === 0) {
            return;
        }

        if (! in_array($datos['metodo_pago'] ?? null, ['EFECTIVO', 'QR'], true)
            || ($datos['pago_verificado'] ?? null) !== '1') {
            throw ValidationException::withMessages([
                'pago_verificado' => 'Verifica y confirma el cobro presencial de la diferencia.',
            ]);
        }

        $recibido = $this->centavos((string) ($datos['monto_recibido'] ?? '0'));
        if ($recibido !== $diferenciaTotal) {
            throw ValidationException::withMessages([
                'monto_recibido' => 'El monto recibido debe coincidir con el total de diferencias.',
            ]);
        }
    }

    private function registrarMovimiento(
        int $varianteId,
        int $cantidad,
        string $motivo,
        int $cambioId,
        int $responsableId,
        int $compraId,
        string $detalle,
    ): void {
        $stockAnterior = (int) DB::table('variante_producto')
            ->where('id', $varianteId)
            ->value('stock');
        $movimientoId = DB::table('movimiento_stock')->insertGetId([
            'cantidad' => $cantidad,
            'motivo' => $motivo,
            'id_usuario_responsable' => $responsableId,
            'id_cambio_producto' => $cambioId,
            'id_variante_producto' => $varianteId,
        ]);

        DB::table('bitacora')->insert([
            'modulo' => 'Cambios',
            'accion' => $motivo === 'CAMBIO_REEMPLAZO'
                ? 'PRODUCTO_REEMPLAZO_ENTREGADO'
                : 'PRODUCTO_DEVUELTO_REINGRESADO',
            'detalle' => "{$detalle} Compra {$compraId}; cambio {$cambioId}; variante {$varianteId}.",
            'id_compra' => $compraId,
            'id_usuario' => $responsableId,
            'id_movimiento_stock' => $movimientoId,
        ]);

        $stockAplicado = (int) DB::table('variante_producto')
            ->where('id', $varianteId)
            ->value('stock');

        if ($stockAplicado !== $stockAnterior + $cantidad) {
            throw new LogicException(
                'El trigger de inventario no aplicó exactamente una vez el movimiento del cambio.',
            );
        }
    }

    private function centavos(string $monto): int
    {
        $texto = trim($monto);
        if (! preg_match('/\A(\d+)(?:\.(\d{1,2}))?\z/', $texto, $partes)) {
            throw new LogicException('El importe almacenado no tiene un formato monetario válido.');
        }

        return ((int) $partes[1] * 100) + (int) str_pad($partes[2] ?? '', 2, '0');
    }

    private function decimal(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }
}
