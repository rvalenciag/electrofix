<?php

namespace App\Services\Pagos;

use Illuminate\Support\Carbon;

interface ProveedorPagoQr
{
    public function verificarHabilitacion(): void;

    public function verificarConfirmacionSimulada(): void;

    public function nombre(): string;

    /**
     * @return array{
     *     referencia: string,
     *     checkout_id: ?string,
     *     data_url: ?string,
     *     vence: Carbon
     * }
     */
    public function generar(
        string $orderId,
        int $montoCentavos,
        string $successUrl,
        string $cancelUrl,
        int $expirationMinutes = 5,
    ): array;
}
