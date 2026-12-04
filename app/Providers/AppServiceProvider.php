<?php

namespace App\Providers;

use App\Services\Pagos\ProveedorPagoQr;
use App\Services\Pagos\ProveedorQrApi;
use App\Services\Pagos\SimuladorPagoQr;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProveedorPagoQr::class, function (): ProveedorPagoQr {
            return match (config('services.payment_qr_provider')) {
                'simulador' => app(SimuladorPagoQr::class),
                'pagosya_sandbox' => app(ProveedorQrApi::class),
                default => throw new \InvalidArgumentException(
                    'El proveedor de pago QR configurado no es válido.',
                ),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole() && $this->app->environment('local')) {
            DevCommands::artisan('schedule:work', 'scheduler');
        }
    }
}
