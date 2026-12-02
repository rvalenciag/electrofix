<?php

namespace App\Services\Pagos;

interface ProveedorPagoQr
{
    public function verificarHabilitacion(): void;

    public function generar(int $compraId, int $montoCentavos): string;
}
