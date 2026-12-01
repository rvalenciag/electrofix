<?php

namespace App\Console\Commands;

use App\Services\Administrador\ConfiguracionService;
use Illuminate\Console\Command;

class InicializarConfiguracionCommand extends Command
{
    protected $signature = 'configuracion:inicializar';

    protected $description = 'Inicializa el plazo de reserva en 72 horas solo si falta la configuración';

    public function handle(ConfiguracionService $configuracionService): int
    {
        try {
            $inicializada = $configuracionService->inicializarConfiguracion();
        } catch (\Throwable $exception) {
            $this->error(
                'No se pudo inicializar la configuración. Comprueba que el esquema de dominio esté instalado.',
            );

            report($exception);

            return self::FAILURE;
        }

        if (! $inicializada) {
            $this->components->info('La configuración existente se conservó sin cambios.');

            return self::SUCCESS;
        }

        $this->components->info('Configuración inicializada con un plazo de reserva de 72 horas.');

        return self::SUCCESS;
    }
}
