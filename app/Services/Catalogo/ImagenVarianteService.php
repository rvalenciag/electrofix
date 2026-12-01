<?php

namespace App\Services\Catalogo;

use App\Models\ImagenVariante;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImagenVarianteService
{
    /**
     * @param  array<int, UploadedFile>  $archivos
     * @return array<int, string>
     */
    public function guardar(array $archivos): array
    {
        $rutas = [];

        try {
            foreach ($archivos as $archivo) {
                $ruta = $archivo->store('catalogo/variantes', 'public');

                if (! $ruta) {
                    throw new \RuntimeException('No se pudo almacenar una imagen del catálogo.');
                }

                $rutas[] = $ruta;
            }
        } catch (Throwable $exception) {
            $this->eliminarNuevas($rutas);

            throw $exception;
        }

        return $rutas;
    }

    /**
     * @param  array<int, string>  $rutas
     */
    public function eliminarNuevas(array $rutas): void
    {
        foreach ($rutas as $ruta) {
            if (str_starts_with($ruta, 'catalogo/variantes/')) {
                Storage::disk('public')->delete($ruta);
            }
        }
    }

    /**
     * @param  array<int, string>  $rutas
     */
    public function eliminarSiNoReferenciadas(array $rutas): void
    {
        foreach (array_unique($rutas) as $ruta) {
            if (! str_starts_with($ruta, 'catalogo/variantes/')) {
                continue;
            }

            try {
                $referenciada = ImagenVariante::query()
                    ->where('ruta_url', $ruta)
                    ->exists();

                if (! $referenciada && ! Storage::disk('public')->delete($ruta)) {
                    Log::warning('No se pudo limpiar una imagen antigua del catálogo.', [
                        'ruta' => $ruta,
                    ]);
                }
            } catch (Throwable $exception) {
                Log::warning('Falló la limpieza de una imagen antigua del catálogo.', [
                    'ruta' => $ruta,
                    'exception' => $exception::class,
                ]);
            }
        }
    }
}
