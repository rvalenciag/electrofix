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

    public function generar(int $compraId, int $montoCentavos): string
    {
        $this->verificarHabilitacion();

        if ((bool) config('services.payment_simulator.fail_generation')) {
            throw ValidationException::withMessages([
                'pago' => 'No se pudo generar el QR de simulación. No se creó ningún pedido.',
            ]);
        }

        return sprintf('SIMULACION-ELECTROFIX-%d-%d', $compraId, $montoCentavos);
    }
}
