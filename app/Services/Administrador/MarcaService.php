<?php

namespace App\Services\Administrador;

use App\Models\Marca;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarcaService
{
    public function datosPantalla(string $buscar, string $uso, int $porPagina = 10): array
    {
        $marcas = Marca::query()
            ->withCount([
                'equipos',
            ])
            ->addSelect([
                'variantes_count' => DB::table('variante_producto')
                    ->selectRaw('count(*)')
                    ->whereColumn('variante_producto.id_marca', 'marca.id'),
            ])
            ->when($buscar !== '', function ($query) use ($buscar): void {
                $query->whereRaw('lower(nombre) LIKE lower(?)', ['%'.$buscar.'%']);
            })
            ->when($uso === 'con_equipos', function ($query): void {
                $query->has('equipos');
            })
            ->when($uso === 'sin_equipos', function ($query): void {
                $query->doesntHave('equipos');
            })
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate($porPagina)
            ->withQueryString();

        return [
            'marcas' => $marcas,
            'cantidadMarcas' => Marca::query()->count(),
        ];
    }

    /**
     * @param  array{nombre: string}  $datos
     */
    public function crear(array $datos): Marca
    {
        $nombre = trim($datos['nombre']);
        $this->validarNombreDisponible($nombre);

        try {
            return DB::transaction(function () use ($nombre): Marca {
                $marca = Marca::query()->create(['nombre' => $nombre]);

                $this->registrarAuditoria(
                    'CREAR_MARCA',
                    "Marca {$marca->id}: {$marca->nombre}.",
                );

                return $marca;
            });
        } catch (QueryException $exception) {
            $this->convertirErrorDeMarca($exception);

            throw $exception;
        }
    }

    /**
     * @param  array{nombre: string}  $datos
     */
    public function actualizar(int $marcaId, array $datos): Marca
    {
        $nombre = trim($datos['nombre']);
        $this->validarNombreDisponible($nombre, $marcaId);

        try {
            return DB::transaction(function () use ($marcaId, $nombre): Marca {
                $marca = Marca::query()
                    ->whereKey($marcaId)
                    ->lockForUpdate()
                    ->firstOrFail();
                $nombreAnterior = $marca->nombre;
                $marca->update(['nombre' => $nombre]);

                $this->registrarAuditoria(
                    'ACTUALIZAR_MARCA',
                    "Marca {$marca->id}: «{$nombreAnterior}» → «{$marca->nombre}».",
                );

                return $marca->fresh();
            });
        } catch (QueryException $exception) {
            $this->convertirErrorDeMarca($exception);

            throw $exception;
        }
    }

    public function eliminar(int $marcaId): void
    {
        DB::transaction(function () use ($marcaId): void {
            $marca = Marca::query()
                ->whereKey($marcaId)
                ->lockForUpdate()
                ->firstOrFail();
            $equipos = $marca->equipos()->count();
            $variantes = DB::table('variante_producto')
                ->where('id_marca', $marca->id)
                ->count();

            if ($equipos > 0 || $variantes > 0) {
                throw ValidationException::withMessages([
                    'marca' => $this->mensajeReferencias($equipos, $variantes),
                ]);
            }

            try {
                $marca->delete();
            } catch (QueryException $exception) {
                if ($this->esReferenciaDeMarca($exception)) {
                    throw ValidationException::withMessages([
                        'marca' => 'No se puede eliminar la marca porque tiene equipos '
                            .'o variantes asociados.',
                    ]);
                }

                throw $exception;
            }

            $this->registrarAuditoria(
                'ELIMINAR_MARCA',
                "Marca {$marca->id}: {$marca->nombre}.",
            );
        });
    }

    private function validarNombreDisponible(string $nombre, ?int $exceptoId = null): void
    {
        $consulta = Marca::query()
            ->whereRaw('lower(nombre) = lower(?)', [$nombre])
            ->when($exceptoId !== null, fn ($query) => $query->whereKeyNot($exceptoId));

        if ($consulta->exists()) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe una marca con ese nombre.',
            ]);
        }
    }

    private function convertirErrorDeMarca(QueryException $exception): void
    {
        $detalle = (string) ($exception->errorInfo[2] ?? '');

        if (($exception->errorInfo[0] ?? null) === '23505'
            && str_contains($detalle, 'uq_marca_nombre_ci')) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe una marca con ese nombre.',
            ]);
        }
    }

    private function esReferenciaDeMarca(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23503'
            && in_array(
                $this->nombreRestriccion((string) ($exception->errorInfo[2] ?? '')),
                ['fk_equipo_marca', 'fk_variante_producto_marca'],
                true,
            );
    }

    private function nombreRestriccion(string $detalle): ?string
    {
        if (preg_match('/constraint "([^"]+)"/', $detalle, $coincidencias) !== 1) {
            return null;
        }

        return $coincidencias[1];
    }

    private function mensajeReferencias(int $equipos, int $variantes): string
    {
        $referencias = [];

        if ($equipos > 0) {
            $referencias[] = $equipos.' '.($equipos === 1 ? 'equipo asociado' : 'equipos asociados');
        }

        if ($variantes > 0) {
            $referencias[] = $variantes.' '.($variantes === 1 ? 'variante asociada' : 'variantes asociadas');
        }

        return 'No se puede eliminar la marca porque tiene '.implode(' y ', $referencias).'.';
    }

    private function registrarAuditoria(string $accion, string $detalle): void
    {
        DB::table('bitacora')->insert([
            'modulo' => 'Equipos y marcas',
            'accion' => $accion,
            'detalle' => $detalle,
            'id_usuario' => auth()->id(),
        ]);
    }
}
