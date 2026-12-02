<?php

namespace App\Services\Ventas;

use App\Support\ImagenProducto;
use App\Models\Usuario;
use App\Models\VarianteProducto;
use App\Services\Inventario\InventarioService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use LogicException;

class PosService
{
    private const TICKET = 'vendedor.pos.ticket';

    private const CLIENTE = 'vendedor.pos.cliente';

    private const REVISION = 'vendedor.pos.revision';

    private const METODO_PAGO = 'vendedor.pos.metodo_pago';

    public function __construct(private readonly InventarioService $inventario) {}

    public function datosPantalla(Usuario $usuario, array $filtros = []): array
    {
        $variantes = $this->buscarVariantes($filtros);
        $categorias = DB::table('categoria_producto')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
        $lineas = $this->lineasTicket();
        $cliente = $this->clienteTicket();
        $subtotal = array_sum(array_map(
            fn (array $linea): int => $this->centavos($linea['precio']) * $linea['cantidad'],
            $lineas,
        ));
        $revision = $this->crearRevision($lineas, $cliente);
        $comprobante = $this->comprobante();
        $detallesComprobante = $comprobante
            ? DB::table('detalle_compra')
                ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
                ->where('detalle_compra.id_compra', $comprobante->id)
                ->orderBy('detalle_compra.id_detalle')
                ->get([
                    'variante_producto.nombre',
                    'variante_producto.codigo',
                    'detalle_compra.cantidad',
                    'detalle_compra.precio_unitario',
                ])
            : collect();

        return [
            'variantes' => $variantes,
            'categorias' => $categorias,
            'lineas' => $lineas,
            'cliente' => $cliente,
            'metodoPago' => Session::get(self::METODO_PAGO, 'EFECTIVO'),
            'totalCentavos' => $subtotal,
            'totalTexto' => $this->dinero($subtotal),
            'revision' => $revision,
            'usuario' => $usuario,
            'comprobante' => $comprobante,
            'detallesComprobante' => $detallesComprobante,
        ];
    }

    public function buscarVariantes(array $filtros): LengthAwarePaginator
    {
        return $this->consultaVariantes()
            ->where('variante_producto.estado', 'ACTIVO')
            ->where('producto.estado', 'ACTIVO')
            ->when(
                filled($filtros['buscar'] ?? null),
                fn (Builder $query) => $query->where(function (Builder $query) use ($filtros): void {
                    $termino = '%'.addcslashes(trim($filtros['buscar']), '%_\\').'%';
                    $query->where('variante_producto.codigo', 'ILIKE', $termino)
                        ->orWhere('variante_producto.nombre', 'ILIKE', $termino)
                        ->orWhere('producto.nombre', 'ILIKE', $termino)
                        ->orWhere('producto.modelo', 'ILIKE', $termino)
                        ->orWhereIn(
                            'variante_producto.id_marca',
                            DB::table('marca')->select('id')->where('nombre', 'ILIKE', $termino),
                        );
                }),
            )
            ->when(
                filled($filtros['categoria'] ?? null),
                fn (Builder $query) => $query->where(
                    'producto.id_categoria_producto',
                    (int) $filtros['categoria'],
                ),
            )
            ->orderBy('producto.nombre')
            ->orderBy('variante_producto.nombre')
            ->paginate(20, ['*'], 'page', max(1, (int) ($filtros['page'] ?? 1)))
            ->appends(array_filter([
                'buscar' => $filtros['buscar'] ?? null,
                'categoria' => $filtros['categoria'] ?? null,
            ], fn ($valor): bool => filled($valor)));
    }

    public function buscarCliente(string $codigo): array
    {
        $codigo = trim($codigo);
        $cliente = $codigo === '' ? null : Usuario::query()
            ->where('codigo_usuario', $codigo)
            ->where('rol', 'CLIENTE')
            ->where('estado', 1)
            ->first(['id', 'codigo_usuario', 'nombres', 'apellidos']);

        return $cliente
            ? ['valido' => true, 'codigo' => $cliente->codigo_usuario, 'nombre' => trim($cliente->nombres.' '.$cliente->apellidos)]
            : ['valido' => false, 'mensaje' => 'No se encontró un cliente activo con ese código. Puedes corregirlo o continuar sin asociarlo.'];
    }

    public function guardarCodigoCliente(?string $codigo): void
    {
        if (blank($codigo)) {
            Session::forget(self::CLIENTE);

            return;
        }

        $resultado = $this->buscarCliente($codigo);
        if (! $resultado['valido']) {
            throw ValidationException::withMessages(['codigo_cliente' => $resultado['mensaje']]);
        }

        Session::put(self::CLIENTE, $resultado['codigo']);
    }

    public function guardarMetodoPago(string $metodo): void
    {
        Session::put(self::METODO_PAGO, $metodo);
    }

    public function actualizarTicket(string $accion, ?int $varianteId, ?int $cantidad): void
    {
        $ticket = Session::get(self::TICKET, []);

        if ($accion === 'vaciar') {
            Session::forget([self::TICKET, self::REVISION]);

            return;
        }

        if ($varianteId === null) {
            throw ValidationException::withMessages(['variante_id' => 'Selecciona una variante válida.']);
        }
        if ($accion === 'quitar') {
            unset($ticket[$varianteId]);
            Session::put(self::TICKET, $ticket);

            return;
        }

        $variante = $this->consultaVariantes()
            ->where('variante_producto.id', $varianteId)
            ->where('variante_producto.estado', 'ACTIVO')
            ->where('producto.estado', 'ACTIVO')
            ->first();
        if (! $variante) {
            throw ValidationException::withMessages(['variante_id' => 'La variante ya no está disponible.']);
        }
        if ($variante->qr_inicial_vencido) {
            throw ValidationException::withMessages(['cantidad' => 'La disponibilidad requiere conciliar un pago QR inicial vencido.']);
        }
        if ($cantidad > (int) $variante->unidades_disponibles) {
            throw ValidationException::withMessages([
                'cantidad' => "Stock insuficiente: solicitadas {$cantidad}; disponibles {$variante->unidades_disponibles}.",
            ]);
        }

        $ticket[$varianteId] = $cantidad;
        Session::put(self::TICKET, $ticket);
    }

    public function registrarVenta(Usuario $usuario, array $datos): int
    {
        $lineas = $this->lineasTicket();
        if ($lineas === []) {
            throw ValidationException::withMessages(['ticket' => 'Agrega al menos un artículo antes de confirmar.']);
        }

        $cliente = $this->clienteTicket();
        $revisionActual = $this->crearRevision($lineas, $cliente);
        $revisionGuardada = Session::get(self::REVISION);
        if (! hash_equals((string) $revisionGuardada, $revisionActual)
            || ! hash_equals($revisionActual, $datos['revision'])) {
            throw ValidationException::withMessages(['revision' => 'El ticket cambió. Revisa nuevamente los precios y el total antes de confirmar.']);
        }
        if (! Cache::add(
            'vendedor.pos.confirmacion.'.hash_hmac('sha256', $datos['nonce'], (string) config('app.key')),
            'procesando',
            now()->addDay(),
        )) {
            throw ValidationException::withMessages(['venta' => 'Esta confirmación ya fue recibida. Comprueba el resultado antes de intentar otra venta.']);
        }

        $compraId = DB::transaction(function () use ($usuario, $datos, $lineas, $cliente): int {
            $vendedorActual = DB::table('usuario')
                ->where('id', $usuario->id)
                ->lockForUpdate()
                ->first(['rol', 'estado']);
            if (! $vendedorActual
                || ! in_array($vendedorActual->rol, ['VENDEDOR', 'ADMINISTRADOR'], true)
                || (int) $vendedorActual->estado !== 1) {
                throw ValidationException::withMessages(['venta' => 'La cuenta no está autorizada para registrar ventas.']);
            }

            $ids = array_map('intval', array_keys($lineas));
            sort($ids, SORT_NUMERIC);
            $bloqueadas = VarianteProducto::query()
                ->whereIn('variante_producto.id', $ids)
                ->orderBy('variante_producto.id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($bloqueadas->count() !== count($ids)) {
                throw ValidationException::withMessages(['ticket' => 'Una variante ya no está disponible. Revisa nuevamente el ticket.']);
            }
            $variantes = $this->consultaVariantes()
                ->whereIn('variante_producto.id', $ids)
                ->orderBy('variante_producto.id')
                ->get()
                ->keyBy('id');

            $total = 0;
            $lineasConfirmadas = [];
            foreach ($ids as $id) {
                $variante = $variantes->get($id);
                $cantidad = $lineas[$id]['cantidad'];
                if ($variante->estado !== 'ACTIVO' || $variante->producto_estado !== 'ACTIVO') {
                    throw ValidationException::withMessages(['ticket' => 'Un artículo dejó de estar activo. Revisa nuevamente el ticket.']);
                }
                if ($variante->qr_inicial_vencido) {
                    throw ValidationException::withMessages(['ticket' => 'Un pago QR inicial vencido requiere conciliación antes de vender.']);
                }
                if ($cantidad > (int) $variante->unidades_disponibles) {
                    throw ValidationException::withMessages([
                        'ticket' => "Stock insuficiente para {$variante->nombre}; disponibles {$variante->unidades_disponibles} unidades. Revisa el ticket.",
                    ]);
                }
                $precioCentavos = $this->centavos($variante->precio);
                if ($precioCentavos !== $lineas[$id]['precio_centavos']) {
                    throw ValidationException::withMessages(['revision' => 'Cambió el precio de un artículo. Revisa nuevamente el total antes de confirmar.']);
                }
                $total += $precioCentavos * $cantidad;
                $lineasConfirmadas[$id] = ['cantidad' => $cantidad, 'precio' => $precioCentavos];
            }

            $clienteActual = $cliente
                ? Usuario::query()->where('codigo_usuario', $cliente)->where('rol', 'CLIENTE')->where('estado', 1)->value('id')
                : null;
            if ($cliente !== null && $clienteActual === null) {
                throw ValidationException::withMessages(['cliente' => 'El cliente dejó de estar activo o ya no es válido. Corrige el código o continúa sin asociarlo.']);
            }
            $compraId = DB::table('compra')->insertGetId([
                'anticipo' => 0,
                'total' => $this->decimal($total),
                'estado' => 'ENTREGADO',
                'modalidad_entrega' => 'RETIRO',
                'datos_envio' => null,
                'id_vendedor' => $usuario->id,
                'id_cliente' => $clienteActual,
            ]);

            $detallePorVariante = [];
            foreach (array_values($lineasConfirmadas) as $posicion => $linea) {
                $varianteId = $ids[$posicion];
                $detallePorVariante[$varianteId] = $posicion + 1;
                DB::table('detalle_compra')->insert([
                    'id_compra' => $compraId,
                    'id_detalle' => $posicion + 1,
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario' => $this->decimal($linea['precio']),
                    'id_variante_producto' => $varianteId,
                ]);
            }

            DB::table('pago')->insert([
                'monto' => $this->decimal($total),
                'metodo_pago' => $datos['metodo_pago'],
                'estado' => 'CONFIRMADO',
                'fecha_hora_confirmacion' => now(),
                'id_compra' => $compraId,
            ]);

            foreach ($lineasConfirmadas as $indice => $linea) {
                $detalle = $detallePorVariante[$indice];
                $movimientoId = DB::table('movimiento_stock')->insertGetId([
                    'cantidad' => -$linea['cantidad'],
                    'motivo' => 'VENTA_POS',
                    'id_usuario_responsable' => $usuario->id,
                    'id_variante_producto' => $indice,
                    'id_compra' => $compraId,
                    'id_detalle_compra' => $detalle,
                ]);
                DB::table('bitacora')->insert([
                    'modulo' => 'POS',
                    'accion' => 'VENTA_POS_REGISTRADA',
                    'detalle' => "Venta presencial; variante {$indice}; cantidad {$linea['cantidad']}; método {$datos['metodo_pago']}.",
                    'id_compra' => $compraId,
                    'id_usuario' => $usuario->id,
                    'id_movimiento_stock' => $movimientoId,
                ]);
            }

            $esperado = [];
            foreach ($lineasConfirmadas as $id => $linea) {
                $esperado[$id] = (int) $variantes->get($id)->stock - $linea['cantidad'];
            }
            foreach ($esperado as $id => $stock) {
                if ((int) DB::table('variante_producto')->where('id', $id)->value('stock') !== $stock) {
                    throw new LogicException('El trigger de inventario no aplicó exactamente una vez el movimiento de venta.');
                }
            }

            return (int) $compraId;
        }, 3);

        Session::forget([self::TICKET, self::CLIENTE, self::REVISION]);
        Session::put('vendedor.pos.comprobante', $compraId);

        return $compraId;
    }

    public function nuevaVenta(): void
    {
        Session::forget([self::TICKET, self::CLIENTE, self::REVISION]);
    }

    private function consultaVariantes(): Builder
    {
        return $this->inventario->consultaDisponibilidad()
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->leftJoin('marca', 'marca.id', '=', 'variante_producto.id_marca')
            ->leftJoin('categoria_producto', 'categoria_producto.id', '=', 'producto.id_categoria_producto')
            ->addSelect([
                'marca.nombre as marca_nombre',
                'producto.nombre as producto_nombre',
                'producto.modelo as producto_modelo',
                'producto.estado as producto_estado',
                'categoria_producto.nombre as categoria_nombre',
                'imagen_url' => DB::table('imagen_variante')
                    ->select('ruta_url')
                    ->whereColumn('id_variante_producto', 'variante_producto.id')
                    ->orderBy('orden')
                    ->limit(1),
            ]);
    }

    private function lineasTicket(): array
    {
        $ticket = Session::get(self::TICKET, []);
        if ($ticket === []) {
            return [];
        }
        $variantes = $this->consultaVariantes()->whereIn('variante_producto.id', array_keys($ticket))->get()->keyBy('id');
        $lineas = [];
        foreach ($ticket as $id => $cantidad) {
            $variante = $variantes->get($id);
            if (! $variante) {
                continue;
            }
            $precioCentavos = $this->centavos($variante->precio);
            $lineas[$id] = [
                'id' => (int) $id,
                'nombre' => $variante->nombre,
                'producto' => $variante->producto_nombre,
                'codigo' => $variante->codigo,
                'precio' => $variante->precio,
                'precio_centavos' => $precioCentavos,
                'cantidad' => (int) $cantidad,
                'disponible' => (int) $variante->unidades_disponibles,
                'qr_vencido' => (bool) $variante->qr_inicial_vencido,
                'calidad' => $variante->calidad,
                'imagen' => ImagenProducto::url($variante->imagen_url),
            ];
        }

        return $lineas;
    }

    private function clienteTicket(): ?string
    {
        return Session::get(self::CLIENTE);
    }

    private function crearRevision(array $lineas, ?string $cliente): string
    {
        $datos = array_map(fn (array $linea): array => [
            'id' => $linea['id'],
            'cantidad' => $linea['cantidad'],
            'precio_centavos' => $linea['precio_centavos'],
            'disponible' => $linea['disponible'],
            'qr_vencido' => $linea['qr_vencido'],
        ], array_values($lineas));
        $revision = hash_hmac('sha256', json_encode([$datos, $cliente]), (string) config('app.key'));
        Session::put(self::REVISION, $revision);

        return $revision;
    }

    private function comprobante(): ?object
    {
        $id = Session::get('vendedor.pos.comprobante');
        if (! $id) {
            return null;
        }
        Session::forget('vendedor.pos.comprobante');

        return DB::table('compra')
            ->join('usuario as vendedor', 'vendedor.id', '=', 'compra.id_vendedor')
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->join('pago', 'pago.id_compra', '=', 'compra.id')
            ->where('compra.id', $id)
            ->select([
                'compra.id',
                'compra.fecha_hora',
                'compra.total',
                'pago.metodo_pago',
                'vendedor.nombres as vendedor_nombres',
                'vendedor.apellidos as vendedor_apellidos',
                'cliente.codigo_usuario as cliente_codigo',
                'cliente.nombres as cliente_nombres',
                'cliente.apellidos as cliente_apellidos',
            ])
            ->first();
    }

    private function dinero(int $centavos): string
    {
        $unidades = intdiv($centavos, 100);
        $texto = 'Bs '.number_format($unidades, 0, ',', '.');

        if ($centavos % 100 !== 0) {
            $texto .= ','.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
        }

        return $texto;
    }

    private function decimal(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function centavos(string|int|float $monto): int
    {
        $texto = trim((string) $monto);
        if (! preg_match('/\A(\d+)(?:\.(\d{1,2}))?\z/', $texto, $partes)) {
            throw new LogicException('El precio almacenado no tiene formato monetario válido.');
        }

        return ((int) $partes[1] * 100) + (int) str_pad($partes[2] ?? '', 2, '0');
    }
}
