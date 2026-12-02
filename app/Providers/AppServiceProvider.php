<?php

namespace App\Providers;

use App\Services\Pagos\ProveedorPagoQr;
use App\Services\Pagos\SimuladorPagoQr;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProveedorPagoQr::class, SimuladorPagoQr::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
