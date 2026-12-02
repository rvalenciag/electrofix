<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProcesarVencimientosCompraCommand extends Command
{
    protected $signature = 'compras:procesar-vencimientos';

    protected $description = 'Expira QR iniciales y libera reservas vencidas de forma idempotente';

    public function handle(): int
    {
        $comprasQr = DB::table('pago')
            ->join('compra', 'compra.id', '=', 'pago.id_compra')
            ->where('pago.estado', 'PENDIENTE')
            ->where('compra.estado', 'PENDIENTE_PAGO')
            ->whereRaw("pago.fecha_vencimiento_qr + INTERVAL '2 minutes' <= CURRENT_TIMESTAMP")
            ->pluck('compra.id');

        foreach ($comprasQr as $compraId) {
            $this->expirarQr((int) $compraId);
        }

        $pagosSaldo = DB::table('pago')
            ->join('compra', 'compra.id', '=', 'pago.id_compra')
            ->where('pago.estado', 'PENDIENTE')
            ->where('compra.estado', '<>', 'PENDIENTE_PAGO')
            ->whereRaw("pago.fecha_vencimiento_qr + INTERVAL '2 minutes' <= CURRENT_TIMESTAMP")
            ->select('pago.id', 'compra.id as compra_id', 'compra.id_cliente')
            ->get();

        foreach ($pagosSaldo as $pago) {
            $this->expirarPagoSaldo(
                (int) $pago->id,
                (int) $pago->compra_id,
                $pago->id_cliente === null ? null : (int) $pago->id_cliente,
            );
        }

        $reservas = DB::table('compra')
            ->whereNull('id_vendedor')
            ->whereIn('estado', ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'])
            ->where('anticipo', '>', 0)
            ->whereNotNull('fecha_hora_vencimiento')
            ->where('fecha_hora_vencimiento', '<=', DB::raw('CURRENT_TIMESTAMP'))
            ->pluck('id');

        foreach ($reservas as $compraId) {
            $this->liberarReserva((int) $compraId);
        }

        return self::SUCCESS;
    }

    private function expirarQr(int $compraId): void
    {
        $ids = $this->varianteIds($compraId);
        sort($ids, SORT_NUMERIC);

        DB::transaction(function () use ($compraId, $ids): void {
            DB::table('variante_producto')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            $compra = DB::table('compra')->where('id', $compraId)->lockForUpdate()->first();
            $pago = DB::table('pago')
                ->where('id_compra', $compraId)
                ->where('estado', 'PENDIENTE')
                ->lockForUpdate()
                ->first();

            if (! $compra || $compra->estado !== 'PENDIENTE_PAGO' || ! $pago) {
                return;
            }
            if (now()->lessThanOrEqualTo(
                Carbon::parse($pago->fecha_vencimiento_qr)->addMinutes(2),
            )) {
                return;
            }

            DB::table('pago')->where('id', $pago->id)->update(['estado' => 'EXPIRADO']);
            DB::table('compra')->where('id', $compraId)->update([
                'estado' => 'CANCELADO',
                'fecha_hora_cancelacion' => now(),
            ]);
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => 'QR_INICIAL_EXPIRADO',
                'detalle' => 'Pedido cancelado por expiración del pago QR inicial.',
                'id_compra' => $compraId,
                'id_usuario' => $compra->id_cliente,
            ]);
        }, 3);
    }

    private function liberarReserva(int $compraId): void
    {
        $detalles = DB::table('detalle_compra')
            ->where('id_compra', $compraId)
            ->orderBy('id_variante_producto')
            ->get();
        $ids = $detalles->pluck('id_variante_producto')->map(fn ($id) => (int) $id)->all();
        sort($ids, SORT_NUMERIC);

        DB::transaction(function () use ($compraId, $detalles, $ids): void {
            DB::table('variante_producto')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            $compra = DB::table('compra')->where('id', $compraId)->lockForUpdate()->first();
            if (! $compra
                || ! in_array($compra->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RETIRO'], true)
                || (float) $compra->anticipo <= 0
                || now()->lessThanOrEqualTo($compra->fecha_hora_vencimiento)) {
                return;
            }

            $confirmadoCentavos = (int) round(
                (float) DB::table('pago')
                    ->where('id_compra', $compraId)
                    ->where('estado', 'CONFIRMADO')
                    ->sum('monto') * 100,
            );
            $totalCentavos = (int) round((float) $compra->total * 100);
            if ($confirmadoCentavos >= $totalCentavos) {
                return;
            }

            foreach ($detalles as $detalle) {
                $movimientoId = DB::table('movimiento_stock')->insertGetId([
                    'cantidad' => $detalle->cantidad,
                    'motivo' => 'LIBERACION_RESERVA',
                    'id_variante_producto' => $detalle->id_variante_producto,
                    'id_compra' => $compraId,
                    'id_detalle_compra' => $detalle->id_detalle,
                ]);
                DB::table('bitacora')->insert([
                    'modulo' => 'PAGOS',
                    'accion' => 'RESERVA_VENCIDA_LIBERADA',
                    'detalle' => 'Reserva vencida con saldo pendiente; unidades liberadas.',
                    'id_compra' => $compraId,
                    'id_usuario' => $compra->id_cliente,
                    'id_movimiento_stock' => $movimientoId,
                ]);
            }

            DB::table('compra')->where('id', $compraId)->update([
                'estado' => 'CANCELADO',
                'fecha_hora_cancelacion' => now(),
            ]);
        }, 3);
    }

    private function expirarPagoSaldo(int $pagoId, int $compraId, ?int $clienteId): void
    {
        DB::transaction(function () use ($pagoId, $compraId, $clienteId): void {
            $compra = DB::table('compra')
                ->where('id', $compraId)
                ->lockForUpdate()
                ->first();
            $pago = DB::table('pago')
                ->where('id', $pagoId)
                ->where('id_compra', $compraId)
                ->where('estado', 'PENDIENTE')
                ->lockForUpdate()
                ->first();

            if (! $compra || ! $pago || $compra->estado === 'PENDIENTE_PAGO'
                || now()->lessThanOrEqualTo(Carbon::parse($pago->fecha_vencimiento_qr)->addMinutes(2))) {
                return;
            }

            DB::table('pago')->where('id', $pagoId)->update(['estado' => 'EXPIRADO']);
            DB::table('bitacora')->insert([
                'modulo' => 'PAGOS',
                'accion' => 'QR_SALDO_EXPIRADO',
                'detalle' => 'Intento simulado de pago del saldo expirado; la reserva no se cancela por este vencimiento.',
                'id_compra' => $compraId,
                'id_usuario' => $clienteId,
            ]);
        }, 3);
    }

    /** @return list<int> */
    private function varianteIds(int $compraId): array
    {
        return DB::table('detalle_compra')
            ->where('id_compra', $compraId)
            ->pluck('id_variante_producto')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
