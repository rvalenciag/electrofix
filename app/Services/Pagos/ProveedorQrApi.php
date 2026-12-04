<?php

namespace App\Services\Pagos;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProveedorQrApi implements ProveedorPagoQr
{
    public function verificarHabilitacion(): void
    {
        if (blank(config('services.pagosya_sandbox.api_key'))
            || blank(config('services.pagosya_sandbox.base_url'))) {
            throw ValidationException::withMessages([
                'pago' => 'El servicio de pagos no está disponible por el momento. Intenta nuevamente más tarde.',
            ]);
        }
    }

    public function verificarConfirmacionSimulada(): void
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
                'pago' => 'La confirmación simulada está deshabilitada para este entorno o base de datos.',
            ]);
        }
    }

    public function nombre(): string
    {
        return 'pagosya_sandbox';
    }

    public function generar(
        string $orderId,
        int $montoCentavos,
        string $successUrl,
        string $cancelUrl,
        int $expirationMinutes = 5,
    ): array {
        $this->verificarHabilitacion();

        $baseUrl = rtrim(trim((string) config('services.pagosya_sandbox.base_url')), '/');
        $endpoint = $baseUrl.'/sandbox-create-checkout';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken((string) config('services.pagosya_sandbox.api_key'))
                ->connectTimeout(3)
                ->timeout(10)
                ->post($endpoint, [
                    'amount' => round($montoCentavos / 100, 2),
                    'currency' => 'BOB',
                    'order_id' => $orderId,
                    'expiration_minutes' => $expirationMinutes,
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                ]);

            if (! $response->successful()) {
                Log::warning('La API de pagos QR rechazó la solicitud.', [
                    'status' => $response->status(),
                    'order_id' => $orderId,
                ]);

                throw new \RuntimeException('Respuesta HTTP no satisfactoria.');
            }

            $payload = $response->json();
            $checkoutId = data_get($payload, 'checkout_id') ?? data_get($payload, 'id');
            $dataUrl = data_get($payload, 'qr.data_url') ?? data_get($payload, 'qr_image');
            $expiresAt = data_get($payload, 'expires_at');
            $status = strtoupper((string) data_get($payload, 'status'));
            $responseOrderId = data_get($payload, 'order_id');

            if (! is_string($checkoutId)
                || trim($checkoutId) === ''
                || mb_strlen($checkoutId) > 120
                || ! is_string($dataUrl)
                || ! preg_match('/^data:image\/[A-Za-z0-9.+-]+;base64,[A-Za-z0-9+\/=]+$/', $dataUrl)
                || ! is_string($expiresAt)
                || ! in_array($status, ['PENDING', 'PENDIENTE'], true)
                || (data_get($payload, 'success') !== null && data_get($payload, 'success') !== true)
                || ($responseOrderId !== null && $responseOrderId !== $orderId)
                || (data_get($payload, 'currency') !== null && data_get($payload, 'currency') !== 'BOB')
                || (data_get($payload, 'amount') !== null
                    && (float) data_get($payload, 'amount') !== round($montoCentavos / 100, 2))) {
                Log::warning('La API de pagos QR devolvió datos incompletos o inesperados.', [
                    'order_id' => $orderId,
                ]);

                throw new \RuntimeException('Respuesta inválida de la API.');
            }

            $vence = Carbon::parse($expiresAt);
            if ($vence->lessThanOrEqualTo(now())) {
                throw new \RuntimeException('El QR recibido ya venció.');
            }

            return [
                'referencia' => $orderId,
                'checkout_id' => $checkoutId,
                'data_url' => $dataUrl,
                'vence' => $vence,
            ];
        } catch (Throwable $exception) {
            Log::warning('No fue posible generar el QR de pago.', [
                'order_id' => $orderId,
                'exception' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'pago' => 'El servicio de pagos no está disponible por el momento. Intenta nuevamente más tarde.',
            ]);
        }
    }
}
