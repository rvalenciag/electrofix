<?php

namespace App\Services\Administrador;

use App\Models\Equipo;
use App\Models\Marca;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipoService
{
    public function datosPantalla(
        string $buscar,
        ?int $marcaId,
        string $tab,
        int $porPagina = 10,
    ): array {
        $equipos = Equipo::query()
            ->with('marca:id,nombre')
            ->addSelect([
                'productos_asociados' => DB::table('compatibilidad')
                    ->selectRaw('count(distinct id_producto)')
                    ->whereColumn('compatibilidad.id_equipo', 'equipo.id'),
            ])
            ->when($buscar !== '', function ($query) use ($buscar): void {
                $query->where(function ($consulta) use ($buscar): void {
                    $consulta
                        ->whereRaw('lower(nombre) LIKE lower(?)', ['%'.$buscar.'%'])
                        ->orWhereRaw('lower(COALESCE(modelo, \'\')) LIKE lower(?)', [
                            '%'.$buscar.'%',
                        ])
                        ->orWhereHas('marca', function ($marca) use ($buscar): void {
                            $marca->whereRaw('lower(nombre) LIKE lower(?)', ['%'.$buscar.'%']);
                        });
                });
            })
            ->when($marcaId !== null, fn ($query) => $query->where('id_marca', $marcaId))
            ->orderBy('nombre')
            ->orderByRaw("COALESCE(modelo, '')")
            ->orderBy('id')
            ->paginate($porPagina)
            ->withQueryString();

        return [
            'equipos' => $equipos,
            'marcas' => Marca::query()->orderBy('nombre')->orderBy('id')->get(),
            'cantidadEquipos' => Equipo::query()->count(),
            'cantidadMarcas' => Marca::query()->count(),
            'productosCompatibles' => DB::table('compatibilidad')
                ->distinct()
                ->count('id_producto'),
        ];
    }

    /**
     * @param  array{nombre: string, modelo?: string|null, id_marca: int|string}  $datos
     */
    public function crear(array $datos): Equipo
    {
        $valores = $this->normalizar($datos);
        $this->validarMarca($valores['id_marca']);
        $this->validarCombinacionDisponible($valores);

        try {
            return DB::transaction(function () use ($valores): Equipo {
                $equipo = Equipo::query()->create($valores);

                $this->registrarAuditoria(
                    'CREAR_EQUIPO',
                    "Equipo {$equipo->id} «{$equipo->nombre}», "
                        ."modelo «{$equipo->modelo}», marca {$equipo->id_marca}.",
                );

                return $equipo;
            });
        } catch (QueryException $exception) {
            $this->convertirErrorDeEquipo($exception);

            throw $exception;
        }
    }

    /**
     * @param  array{nombre: string, modelo?: string|null, id_marca: int|string}  $datos
     */
    public function actualizar(int $equipoId, array $datos): Equipo
    {
        $valores = $this->normalizar($datos);
        $this->validarMarca($valores['id_marca']);
        $this->validarCombinacionDisponible($valores, $equipoId);

        try {
            return DB::transaction(function () use ($equipoId, $valores): Equipo {
                $equipo = Equipo::query()
                    ->whereKey($equipoId)
                    ->lockForUpdate()
                    ->firstOrFail();
                $anterior = "{$equipo->nombre} / {$equipo->modelo} / {$equipo->id_marca}";
                $equipo->update($valores);

                $this->registrarAuditoria(
                    'ACTUALIZAR_EQUIPO',
                    "Equipo {$equipo->id}: «{$anterior}» → «{$equipo->nombre} / "
                        ."{$equipo->modelo} / {$equipo->id_marca}».",
                );

                return $equipo->fresh();
            });
        } catch (QueryException $exception) {
            $this->convertirErrorDeEquipo($exception);

            throw $exception;
        }
    }

    public function eliminar(int $equipoId): void
    {
        DB::transaction(function () use ($equipoId): void {
            $equipo = Equipo::query()
                ->whereKey($equipoId)
                ->lockForUpdate()
                ->firstOrFail();
            $productos = DB::table('compatibilidad')
                ->where('id_equipo', $equipo->id)
                ->distinct()
                ->count('id_producto');

            if ($productos > 0) {
                throw ValidationException::withMessages([
                    'equipo' => 'No se puede eliminar el equipo porque tiene '
                        .$productos.' '.($productos === 1 ? 'producto' : 'productos')
                        .' asociado'.($productos === 1 ? '' : 's').' mediante compatibilidad.',
                ]);
            }

            try {
                $equipo->delete();
            } catch (QueryException $exception) {
                if (($exception->errorInfo[0] ?? null) === '23503'
                    && $this->nombreRestriccion(
                        (string) ($exception->errorInfo[2] ?? ''),
                    ) === 'fk_compatibilidad_equipo') {
                    throw ValidationException::withMessages([
                        'equipo' => 'No se puede eliminar el equipo porque tiene '
                            .'compatibilidades asociadas.',
                    ]);
                }

                throw $exception;
            }

            $this->registrarAuditoria(
                'ELIMINAR_EQUIPO',
                "Equipo {$equipo->id} «{$equipo->nombre}», modelo «{$equipo->modelo}».",
            );
        });
    }

    private function normalizar(array $datos): array
    {
        return [
            'nombre' => trim($datos['nombre']),
            'modelo' => trim((string) ($datos['modelo'] ?? '')) ?: null,
            'id_marca' => (int) $datos['id_marca'],
        ];
    }

    private function validarMarca(int $marcaId): void
    {
        if (! Marca::query()->whereKey($marcaId)->exists()) {
            throw ValidationException::withMessages([
                'id_marca' => 'La marca seleccionada ya no existe.',
            ]);
        }
    }

    private function validarCombinacionDisponible(
        array $datos,
        ?int $exceptoId = null,
    ): void {
        $consulta = Equipo::query()
            ->where('id_marca', $datos['id_marca'])
            ->whereRaw('lower(nombre) = lower(?)', [$datos['nombre']])
            ->whereRaw("lower(COALESCE(modelo, '')) = lower(?)", [$datos['modelo'] ?? ''])
            ->when($exceptoId !== null, fn ($query) => $query->whereKeyNot($exceptoId));

        if ($consulta->exists()) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe un equipo con esa marca, nombre y modelo.',
            ]);
        }
    }

    private function convertirErrorDeEquipo(QueryException $exception): void
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $detalle = (string) ($exception->errorInfo[2] ?? '');

        if ($sqlState === '23505'
            && str_contains($detalle, 'uq_equipo_modelo_marca_ci')) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe un equipo con esa marca, nombre y modelo.',
            ]);
        }

        if ($sqlState === '23503'
            && str_contains($detalle, 'fk_equipo_marca')) {
            throw ValidationException::withMessages([
                'id_marca' => 'La marca seleccionada ya no existe.',
            ]);
        }
    }

    private function nombreRestriccion(string $detalle): ?string
    {
        if (preg_match('/constraint "([^"]+)"/', $detalle, $coincidencias) !== 1) {
            return null;
        }

        return $coincidencias[1];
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
