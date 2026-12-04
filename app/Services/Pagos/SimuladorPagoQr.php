<?php

namespace App\Services\Pagos;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimuladorPagoQr implements ProveedorPagoQr
{
    public function verificarHabilitacion(): void
    {
        $permitido = app()->environment(['local', 'testing'])
            && (bool) config('services.payment_simulator.enabled')
            && DB::connection()->getDriverName() === 'pgsql'
            && in_array(
                DB::connection()->getDatabaseName(),
                config('services.payment_simulator.test_databases', []),
                true,
            );

        if (! $permitido) {
            throw ValidationException::withMessages([
                'pago' => 'La simulación está deshabilitada para este entorno o base de datos.',
            ]);
        }
    }

    public function verificarConfirmacionSimulada(): void
    {
        $this->verificarHabilitacion();
    }

    public function nombre(): string
    {
        return 'simulador';
    }

    public function generar(
        string $orderId,
        int $montoCentavos,
        string $successUrl,
        string $cancelUrl,
        int $expirationMinutes = 5,
    ): array
    {
        $this->verificarHabilitacion();

        if ((bool) config('services.payment_simulator.fail_generation')) {
            throw ValidationException::withMessages([
                'pago' => 'No se pudo generar el QR de simulación. No se creó ningún pedido.',
            ]);
        }

        return [
            'referencia' => sprintf('SIMULACION-ELECTROFIX-%s-%d', $orderId, $montoCentavos),
            'checkout_id' => null,
            'data_url' => null,
            'vence' => now()->addMinutes($expirationMinutes),
        ];
    }
}
