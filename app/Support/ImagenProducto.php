<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class ImagenProducto
{
    public static function url(?string $ruta): ?string
    {
        if ($ruta === null || trim($ruta) === '') {
            return null;
        }

        if (str_starts_with($ruta, 'https://') || str_starts_with($ruta, 'http://')) {
            return $ruta;
        }

        if (str_starts_with($ruta, '/')) {
            return $ruta;
        }

        return Storage::disk('public')->url($ruta);
    }
}
