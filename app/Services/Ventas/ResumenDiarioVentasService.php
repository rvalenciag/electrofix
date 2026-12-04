<?php

namespace App\Services\Ventas;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ResumenDiarioVentasService
{
    public const ZONA_HORARIA_COMERCIAL = 'America/La_Paz';

    public function consultar(CarbonImmutable $dia, int $porPagina, string $buscar = ''): array
    {
        $inicio = $dia->setTimezone(self::ZONA_HORARIA_COMERCIAL)->startOfDay()->utc();
        $fin = $inicio->addDay();

        $resumen = $this->consultaBase($inicio, $fin)
            ->selectRaw('COUNT(DISTINCT compra.id) AS cantidad_ventas')
            ->selectRaw('COALESCE(SUM(pago.monto), 0) AS total_recaudado')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN pago.metodo_pago = 'EFECTIVO' THEN pago.monto ELSE 0 END), 0) AS total_efectivo",
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN pago.metodo_pago = 'QR' THEN pago.monto ELSE 0 END), 0) AS total_qr",
            )
            ->first();

        $consultaVentas = $this->consultaBase($inicio, $fin)
            ->join('usuario as vendedor', 'vendedor.id', '=', 'compra.id_vendedor')
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->when(trim($buscar) !== '', function (Builder $query) use ($buscar): void {
                $termino = '%'.trim($buscar).'%';

                $query->where(function (Builder $filtro) use ($termino): void {
                    $filtro
                        ->whereRaw(
                            "COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) ILIKE ?",
                            [$termino],
                        )
                        ->orWhere('cliente.codigo_usuario', 'ILIKE', $termino)
                        ->orWhere('cliente.nombres', 'ILIKE', $termino)
                        ->orWhere('cliente.apellidos', 'ILIKE', $termino)
                        ->orWhereRaw(
                            "concat_ws(' ', cliente.nombres, cliente.apellidos) ILIKE ?",
                            [$termino],
                        );
                });
            });

        $ventas = $consultaVentas
            ->select([
                'compra.id',
                'compra.fecha_hora',
                'cliente.codigo_usuario as cliente_codigo',
                'cliente.nombres as cliente_nombres',
                'cliente.apellidos as cliente_apellidos',
                'vendedor.nombres as vendedor_nombres',
                'vendedor.apellidos as vendedor_apellidos',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo_venta",
            )
            ->selectRaw('MAX(pago.metodo_pago) AS metodo_pago')
            ->selectRaw('SUM(pago.monto) AS total_cobrado')
            ->groupBy(
                'compra.id',
                'compra.fecha_hora',
                'cliente.codigo_usuario',
                'cliente.nombres',
                'cliente.apellidos',
                'vendedor.nombres',
                'vendedor.apellidos',
            )
            ->orderByDesc('compra.fecha_hora')
            ->orderByDesc('compra.id')
            ->paginate($porPagina)
            ->withQueryString();
        $ventas->through(function (object $venta): object {
            $venta->hora_local = CarbonImmutable::parse($venta->fecha_hora)
                ->setTimezone(self::ZONA_HORARIA_COMERCIAL)
                ->format('H:i');
            $venta->total_cobrado_formateado = $this->formatearImporte($venta->total_cobrado);

            return $venta;
        });

        $total = (float) $resumen->total_recaudado;
        $efectivo = (float) $resumen->total_efectivo;
        $porcentajeEfectivo = $total > 0 ? (int) round(($efectivo / $total) * 100) : 0;

        return [
            'ventas' => $ventas,
            'cantidadVentas' => (int) $resumen->cantidad_ventas,
            'totalRecaudado' => $this->formatearImporte($resumen->total_recaudado),
            'totalEfectivo' => $this->formatearImporte($resumen->total_efectivo),
            'totalQr' => $this->formatearImporte($resumen->total_qr),
            'porcentajeEfectivo' => $porcentajeEfectivo,
            'porcentajeQr' => $total > 0 ? 100 - $porcentajeEfectivo : 0,
            'porcentajeEfectivoTexto' => $total > 0 ? $porcentajeEfectivo : 0,
            'porcentajeQrTexto' => $total > 0 ? 100 - $porcentajeEfectivo : 0,
        ];
    }

    public function detalle(int $compraId): array
    {
        $compra = DB::table('compra')
            ->join('usuario as vendedor', 'vendedor.id', '=', 'compra.id_vendedor')
            ->leftJoin('usuario as cliente', 'cliente.id', '=', 'compra.id_cliente')
            ->join('pago', function ($join): void {
                $join->on('pago.id_compra', '=', 'compra.id')
                    ->where('pago.estado', '=', 'CONFIRMADO');
            })
            ->where('compra.id', $compraId)
            ->whereNotNull('compra.id_vendedor')
            ->where('compra.estado', '<>', 'CANCELADO')
            ->select([
                'compra.id',
                'compra.fecha_hora',
                'compra.total',
                'cliente.codigo_usuario as cliente_codigo',
                'cliente.nombres as cliente_nombres',
                'cliente.apellidos as cliente_apellidos',
                'vendedor.nombres as vendedor_nombres',
                'vendedor.apellidos as vendedor_apellidos',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo_venta",
            )
            ->selectRaw('MAX(pago.metodo_pago) AS metodo_pago')
            ->selectRaw('SUM(pago.monto) AS total_pagado')
            ->groupBy(
                'compra.id',
                'compra.fecha_hora',
                'compra.total',
                'cliente.codigo_usuario',
                'cliente.nombres',
                'cliente.apellidos',
                'vendedor.nombres',
                'vendedor.apellidos',
            )
            ->first();

        abort_if($compra === null, 404);

        $compra->fecha_local = CarbonImmutable::parse($compra->fecha_hora)
            ->setTimezone(self::ZONA_HORARIA_COMERCIAL)
            ->format('d/m/Y');
        $compra->hora_local = CarbonImmutable::parse($compra->fecha_hora)
            ->setTimezone(self::ZONA_HORARIA_COMERCIAL)
            ->format('H:i');
        $productos = DB::table('detalle_compra')
            ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->where('detalle_compra.id_compra', $compraId)
            ->orderBy('detalle_compra.id_detalle')
            ->get([
                'detalle_compra.id_detalle',
                'detalle_compra.cantidad',
                'detalle_compra.precio_unitario',
                'producto.nombre as producto',
                'variante_producto.nombre as variante',
                'variante_producto.codigo',
            ])
            ->map(function (object $producto): object {
                $producto->subtotal = (float) $producto->cantidad * (float) $producto->precio_unitario;
                $producto->precio_unitario_formateado = $this->formatearImporte($producto->precio_unitario);
                $producto->subtotal_formateado = $this->formatearImporte($producto->subtotal);

                return $producto;
            });

        $cambios = DB::table('cambio_producto as cambio')
            ->join('detalle_compra', function ($join): void {
                $join->on('detalle_compra.id_compra', '=', 'cambio.id_compra')
                    ->on('detalle_compra.id_detalle', '=', 'cambio.id_detalle_compra');
            })
            ->join('variante_producto as original', 'original.id', '=', 'detalle_compra.id_variante_producto')
            ->join('producto as producto_original', 'producto_original.id', '=', 'original.id_producto')
            ->join('variante_producto as reemplazo', 'reemplazo.id', '=', 'cambio.id_variante_reemplazo')
            ->join('producto as producto_reemplazo', 'producto_reemplazo.id', '=', 'reemplazo.id_producto')
            ->leftJoin('pago as pago_cambio', function ($join): void {
                $join->on('pago_cambio.id_cambio_producto', '=', 'cambio.id')
                    ->where('pago_cambio.estado', '=', 'CONFIRMADO');
            })
            ->where('cambio.id_compra', $compraId)
            ->orderBy('cambio.fecha_hora')
            ->orderBy('cambio.id')
            ->get([
                'cambio.id',
                'cambio.fecha_hora',
                'producto_original.nombre as producto_original',
                'original.nombre as variante_original',
                'producto_reemplazo.nombre as producto_reemplazo',
                'reemplazo.nombre as variante_reemplazo',
                'pago_cambio.monto as diferencia_cobrada',
            ])
            ->map(function (object $cambio): object {
                $cambio->fecha_local = CarbonImmutable::parse($cambio->fecha_hora)
                    ->setTimezone(self::ZONA_HORARIA_COMERCIAL)
                    ->format('d/m/Y · H:i');
                $cambio->diferencia_cobrada_formateada = $cambio->diferencia_cobrada !== null
                    ? $this->formatearImporte($cambio->diferencia_cobrada)
                    : null;

                return $cambio;
            });

        return compact('compra', 'productos', 'cambios');
    }

    public function comprobante(int $compraId): array
    {
        $detalle = $this->detalle($compraId);
        $compra = $detalle['compra'];

        $detallesComprobante = DB::table('detalle_compra')
            ->join('variante_producto', 'variante_producto.id', '=', 'detalle_compra.id_variante_producto')
            ->where('detalle_compra.id_compra', $compraId)
            ->orderBy('detalle_compra.id_detalle')
            ->get([
                'detalle_compra.cantidad',
                'detalle_compra.precio_unitario',
                'variante_producto.nombre',
                'variante_producto.codigo',
            ]);

        return [
            'comprobante' => (object) [
                'id' => $compra->id,
                'fecha_hora' => $compra->fecha_hora,
                'total' => $compra->total,
                'metodo_pago' => $compra->metodo_pago,
                'vendedor_nombres' => $compra->vendedor_nombres,
                'vendedor_apellidos' => $compra->vendedor_apellidos,
                'cliente_codigo' => $compra->cliente_codigo,
                'cliente_nombres' => $compra->cliente_nombres,
                'cliente_apellidos' => $compra->cliente_apellidos,
            ],
            'detallesComprobante' => $detallesComprobante,
        ];
    }

    private function consultaBase(CarbonImmutable $inicio, CarbonImmutable $fin): Builder
    {
        return DB::table('compra')
            ->join('pago', 'pago.id_compra', '=', 'compra.id')
            ->whereNotNull('compra.id_vendedor')
            ->where('compra.estado', '<>', 'CANCELADO')
            ->where('pago.estado', 'CONFIRMADO')
            ->whereRaw(
                'compra.fecha_hora >= ?::timestamptz',
                [$inicio->format('Y-m-d H:i:sP')],
            )
            ->whereRaw(
                'compra.fecha_hora < ?::timestamptz',
                [$fin->format('Y-m-d H:i:sP')],
            );
    }

    private function formatearImporte(string|int|float|null $importe): string
    {
        $decimal = number_format((float) $importe, 2, '.', '');
        [$unidades, $centavos] = explode('.', $decimal);
        $texto = 'Bs '.number_format((int) $unidades, 0, ',', '.');

        if ((int) $centavos !== 0) {
            $texto .= ','.$centavos;
        }

        return $texto;
    }
}
