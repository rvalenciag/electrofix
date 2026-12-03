<?php

namespace App\Services\Ventas;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ResumenDiarioVentasService
{
    public const ZONA_HORARIA_COMERCIAL = 'America/La_Paz';

    public function consultar(CarbonImmutable $dia, int $porPagina): array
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

        $ventas = $this->consultaBase($inicio, $fin)
            ->select([
                'compra.id',
                'compra.fecha_hora',
            ])
            ->selectRaw(
                "COALESCE(to_jsonb(compra)->>'codigo_compra', 'PED-' || compra.id::text) AS codigo_venta",
            )
            ->selectRaw('MAX(pago.metodo_pago) AS metodo_pago')
            ->selectRaw('SUM(pago.monto) AS total_cobrado')
            ->groupBy('compra.id', 'compra.fecha_hora')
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
