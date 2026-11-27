<?php

namespace App\Services\Administrador;

use App\Models\CampoCategoria;
use App\Models\CategoriaProducto;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CampoCategoriaService
{
    /**
     * @param  array{
     *     nombre: string,
     *     tipo_dato: string,
     *     unidad?: string|null,
     *     obligatorio: bool|string|int,
     *     orden: int|string
     * }  $datos
     */
    public function crear(int $categoriaId, array $datos): CampoCategoria
    {
        return DB::transaction(function () use ($categoriaId, $datos): CampoCategoria {
            $categoria = CategoriaProducto::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->firstOrFail();

            $valores = $this->normalizar($datos);
            $this->validarDisponibilidad($categoriaId, $valores);

            try {
                $campo = $categoria->campos()->create($valores);
            } catch (QueryException $exception) {
                $this->convertirErrorDeCampo($exception);
                throw $exception;
            }

            $this->registrarAuditoria(
                'CREAR_CAMPO',
                "Campo {$campo->id} «{$campo->nombre}» en categoría "
                    ."{$categoria->id} «{$categoria->nombre}».",
            );

            return $campo;
        });
    }

    /**
     * @param  array{
     *     nombre: string,
     *     tipo_dato: string,
     *     unidad?: string|null,
     *     obligatorio: bool|string|int,
     *     orden: int|string
     * }  $datos
     */
    public function actualizar(int $categoriaId, int $campoId, array $datos): CampoCategoria
    {
        return DB::transaction(function () use ($categoriaId, $campoId, $datos): CampoCategoria {
            $campo = CampoCategoria::query()
                ->where('id_categoria_producto', $categoriaId)
                ->whereKey($campoId)
                ->lockForUpdate()
                ->firstOrFail();

            $valores = $this->normalizar($datos);
            $hayValores = DB::table('valor_especificacion')
                ->where('id_campo_categoria', $campo->id)
                ->exists();

            if ($hayValores && $valores['tipo_dato'] !== $campo->tipo_dato) {
                throw ValidationException::withMessages([
                    'tipo_dato' => 'No se puede cambiar el tipo porque el campo tiene valores registrados.',
                ]);
            }

            $this->validarDisponibilidad($categoriaId, $valores, $campo->id);

            $nombreAnterior = $campo->nombre;
            $campo->fill($valores);

            try {
                $campo->save();
            } catch (QueryException $exception) {
                $this->convertirErrorDeCampo($exception);
                throw $exception;
            }

            $this->registrarAuditoria(
                'ACTUALIZAR_CAMPO',
                "Campo {$campo->id} en categoría {$categoriaId}: "
                    ."«{$nombreAnterior}» → «{$campo->nombre}».",
            );

            return $campo->fresh();
        });
    }

    public function eliminar(int $categoriaId, int $campoId): void
    {
        DB::transaction(function () use ($categoriaId, $campoId): void {
            $campo = CampoCategoria::query()
                ->where('id_categoria_producto', $categoriaId)
                ->whereKey($campoId)
                ->lockForUpdate()
                ->firstOrFail();

            if (DB::table('valor_especificacion')
                ->where('id_campo_categoria', $campo->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'campo' => 'No se puede eliminar el campo porque hay variantes con valores registrados.',
                ]);
            }

            try {
                $campo->delete();
            } catch (QueryException $exception) {
                if (($exception->errorInfo[0] ?? null) === '23503'
                    && str_contains(
                        (string) ($exception->errorInfo[2] ?? ''),
                        'fk_valor_especificacion_campo',
                    )) {
                    throw ValidationException::withMessages([
                        'campo' => 'No se puede eliminar el campo porque hay variantes con valores registrados.',
                    ]);
                }

                throw $exception;
            }

            $this->registrarAuditoria(
                'ELIMINAR_CAMPO',
                "Campo {$campo->id} «{$campo->nombre}» de categoría {$categoriaId}.",
            );
        });
    }

    private function validarDisponibilidad(
        int $categoriaId,
        array $datos,
        ?int $exceptoId = null,
    ): void {
        $duplicado = CampoCategoria::query()
            ->where('id_categoria_producto', $categoriaId)
            ->whereRaw('lower(nombre) = lower(?)', [$datos['nombre']])
            ->when($exceptoId !== null, fn ($query) => $query->whereKeyNot($exceptoId))
            ->exists();

        if ($duplicado) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe un campo con ese nombre en esta categoría.',
            ]);
        }

        $ordenOcupado = CampoCategoria::query()
            ->where('id_categoria_producto', $categoriaId)
            ->where('orden', $datos['orden'])
            ->when($exceptoId !== null, fn ($query) => $query->whereKeyNot($exceptoId))
            ->exists();

        if ($ordenOcupado) {
            throw ValidationException::withMessages([
                'orden' => 'Ese orden ya está ocupado por otro campo de la categoría.',
            ]);
        }
    }

    private function normalizar(array $datos): array
    {
        return [
            'nombre' => trim($datos['nombre']),
            'tipo_dato' => $datos['tipo_dato'],
            'unidad' => trim((string) ($datos['unidad'] ?? '')) ?: null,
            'obligatorio' => filter_var($datos['obligatorio'], FILTER_VALIDATE_BOOLEAN),
            'orden' => (int) $datos['orden'],
        ];
    }

    private function convertirErrorDeCampo(QueryException $exception): void
    {
        if (($exception->errorInfo[0] ?? null) !== '23505') {
            return;
        }

        $detalle = (string) ($exception->errorInfo[2] ?? '');

        if (str_contains($detalle, 'uq_campo_categoria_nombre_ci')) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe un campo con ese nombre en esta categoría.',
            ]);
        }

        if (str_contains($detalle, 'uq_campo_categoria_orden')) {
            throw ValidationException::withMessages([
                'orden' => 'Ese orden ya está ocupado por otro campo de la categoría.',
            ]);
        }
    }

    private function registrarAuditoria(string $accion, string $detalle): void
    {
        DB::table('bitacora')->insert([
            'modulo' => 'Categorías y campos',
            'accion' => $accion,
            'detalle' => $detalle,
            'id_usuario' => auth()->id(),
        ]);
    }
}
