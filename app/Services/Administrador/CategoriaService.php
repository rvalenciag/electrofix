<?php

namespace App\Services\Administrador;

use App\Models\CategoriaProducto;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoriaService
{
    public function datosPantalla(
        string $buscar,
        ?int $categoriaId,
        string $buscarCampo = '',
    ): array {
        $categorias = CategoriaProducto::query()
            ->with('padre:id,nombre')
            ->withCount(['campos', 'hijas'])
            ->when($buscar !== '', function ($query) use ($buscar): void {
                $query->whereRaw('lower(nombre) LIKE lower(?)', ['%'.$buscar.'%']);
            })
            ->orderBy('nombre')
            ->orderBy('id')
            ->get();

        $categoriaSeleccionada = $categoriaId === null
            ? $categorias->first()
            : CategoriaProducto::query()->find($categoriaId);

        if ($categoriaSeleccionada !== null) {
            $categoriaSeleccionada->setRelation(
                'campos',
                $categoriaSeleccionada->campos()
                    ->orderBy('orden')
                    ->orderBy('id')
                    ->get(),
            );
        }

        $camposFiltrados = $categoriaSeleccionada?->campos ?? collect();

        if ($buscarCampo !== '') {
            $buscarCampoNormalizado = mb_strtolower($buscarCampo);
            $camposFiltrados = $camposFiltrados
                ->filter(fn ($campo): bool => str_contains(
                    mb_strtolower($campo->nombre),
                    $buscarCampoNormalizado,
                ))
                ->values();
        }

        $idsCamposConValores = $categoriaSeleccionada?->campos
            ->pluck('id')
            ->isNotEmpty()
            ? DB::table('valor_especificacion')
                ->whereIn(
                    'id_campo_categoria',
                    $categoriaSeleccionada->campos->pluck('id'),
                )
                ->distinct()
                ->pluck('id_campo_categoria')
                ->map(fn ($id): int => (int) $id)
                ->all()
            : [];

        return [
            'categorias' => $categorias,
            'categoriaSeleccionada' => $categoriaSeleccionada,
            'camposFiltrados' => $camposFiltrados,
            'todasCategorias' => CategoriaProducto::query()
                ->orderBy('nombre')
                ->orderBy('id')
                ->get(['id', 'nombre', 'id_categoria_padre']),
            'idsCamposConValores' => $idsCamposConValores,
        ];
    }

    /**
     * @param  array{nombre: string, id_categoria_padre?: int|string|null}  $datos
     */
    public function crear(array $datos): CategoriaProducto
    {
        return DB::transaction(function () use ($datos): CategoriaProducto {
            DB::statement('LOCK TABLE categoria_producto IN SHARE ROW EXCLUSIVE MODE');

            $nombre = trim($datos['nombre']);
            $idCategoriaPadre = $this->idCategoriaPadre($datos['id_categoria_padre'] ?? null);

            if ($idCategoriaPadre !== null
                && ! CategoriaProducto::query()->whereKey($idCategoriaPadre)->exists()) {
                throw ValidationException::withMessages([
                    'id_categoria_padre' => 'La categoría superior seleccionada ya no existe.',
                ]);
            }

            $this->validarNombreDisponible($nombre, $idCategoriaPadre);

            try {
                $categoria = CategoriaProducto::query()->create([
                    'nombre' => $nombre,
                    'id_categoria_padre' => $idCategoriaPadre,
                ]);
            } catch (QueryException $exception) {
                $this->convertirErrorDeCategoria($exception);
                throw $exception;
            }

            $this->registrarAuditoria(
                'CREAR_CATEGORIA',
                "Categoría {$categoria->id}: {$categoria->nombre}.",
            );

            return $categoria;
        });
    }

    /**
     * @param  array{nombre: string, id_categoria_padre?: int|string|null}  $datos
     */
    public function actualizar(int $categoriaId, array $datos): CategoriaProducto
    {
        return DB::transaction(function () use ($categoriaId, $datos): CategoriaProducto {
            DB::statement('LOCK TABLE categoria_producto IN SHARE ROW EXCLUSIVE MODE');

            $categoria = CategoriaProducto::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->firstOrFail();

            $nombre = trim($datos['nombre']);
            $idCategoriaPadre = $this->idCategoriaPadre($datos['id_categoria_padre'] ?? null);

            if ($idCategoriaPadre !== null) {
                $this->validarPadreSinCiclo($categoria, $idCategoriaPadre);
            }

            $this->validarNombreDisponible($nombre, $idCategoriaPadre, $categoria->id);
            $nombreAnterior = $categoria->nombre;
            $padreAnterior = $categoria->id_categoria_padre;

            $categoria->fill([
                'nombre' => $nombre,
                'id_categoria_padre' => $idCategoriaPadre,
            ]);

            try {
                $categoria->save();
            } catch (QueryException $exception) {
                $this->convertirErrorDeCategoria($exception);
                throw $exception;
            }

            $this->registrarAuditoria(
                'ACTUALIZAR_CATEGORIA',
                "Categoría {$categoria->id}: «{$nombreAnterior}» → «{$categoria->nombre}»; "
                    ."padre {$padreAnterior} → {$categoria->id_categoria_padre}.",
            );

            return $categoria->fresh();
        });
    }

    public function eliminar(int $categoriaId): void
    {
        DB::transaction(function () use ($categoriaId): void {
            $categoria = CategoriaProducto::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->firstOrFail();

            $referencias = [];

            if ($categoria->hijas()->exists()) {
                $referencias[] = 'subcategorías';
            }

            if ($categoria->campos()->exists()) {
                $referencias[] = 'campos';
            }

            if (DB::table('producto')
                ->where('id_categoria_producto', $categoria->id)
                ->exists()) {
                $referencias[] = 'productos';
            }

            if ($referencias !== []) {
                throw ValidationException::withMessages([
                    'categoria' => 'No se puede eliminar la categoría porque tiene '
                        .implode(', ', $referencias).' asociados.',
                ]);
            }

            try {
                $categoria->delete();
            } catch (QueryException $exception) {
                if ($this->esRestriccionDeReferencia($exception)) {
                    throw ValidationException::withMessages([
                        'categoria' => 'No se puede eliminar la categoría porque tiene '
                            .'registros asociados.',
                    ]);
                }

                throw $exception;
            }

            $this->registrarAuditoria(
                'ELIMINAR_CATEGORIA',
                "Categoría {$categoria->id}: {$categoria->nombre}.",
            );
        });
    }

    private function validarNombreDisponible(
        string $nombre,
        ?int $idCategoriaPadre,
        ?int $exceptoId = null,
    ): void {
        $consulta = CategoriaProducto::query()
            ->whereRaw('lower(nombre) = lower(?)', [$nombre]);

        $consulta->whereRaw(
            'COALESCE(id_categoria_padre, 0::bigint) = ?',
            [$idCategoriaPadre ?? 0],
        );

        if ($exceptoId !== null) {
            $consulta->whereKeyNot($exceptoId);
        }

        if ($consulta->exists()) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe una categoría con ese nombre en el mismo nivel.',
            ]);
        }
    }

    private function validarPadreSinCiclo(
        CategoriaProducto $categoria,
        int $idCategoriaPadre,
    ): void {
        if ($idCategoriaPadre === (int) $categoria->id) {
            throw ValidationException::withMessages([
                'id_categoria_padre' => 'Una categoría no puede ser su propia categoría superior.',
            ]);
        }

        $resultado = DB::selectOne(
            'WITH RECURSIVE descendientes AS (
                SELECT id
                  FROM categoria_producto
                 WHERE id = ?
                UNION ALL
                SELECT categoria.id
                  FROM categoria_producto AS categoria
                  JOIN descendientes
                    ON categoria.id_categoria_padre = descendientes.id
            )
            SELECT EXISTS (
                SELECT 1
                  FROM descendientes
                 WHERE id = ?
            ) AS formaria_ciclo',
            [$categoria->id, $idCategoriaPadre],
        );

        if ((bool) $resultado->formaria_ciclo) {
            throw ValidationException::withMessages([
                'id_categoria_padre' => 'La categoría superior seleccionada formaría un ciclo.',
            ]);
        }
    }

    private function convertirErrorDeCategoria(QueryException $exception): void
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $detalle = (string) ($exception->errorInfo[2] ?? '');

        if ($sqlState === '23505'
            && str_contains($detalle, 'uq_categoria_producto_nombre_padre')) {
            throw ValidationException::withMessages([
                'nombre' => 'Ya existe una categoría con ese nombre en el mismo nivel.',
            ]);
        }

        if ($sqlState === '23503'
            && str_contains($detalle, 'fk_categoria_producto_padre')) {
            throw ValidationException::withMessages([
                'id_categoria_padre' => 'La categoría superior seleccionada ya no existe.',
            ]);
        }
    }

    private function esRestriccionDeReferencia(QueryException $exception): bool
    {
        $detalle = (string) ($exception->errorInfo[2] ?? '');

        return ($exception->errorInfo[0] ?? null) === '23503'
            && in_array(
                $this->nombreRestriccion($detalle),
                [
                    'fk_categoria_producto_padre',
                    'fk_campo_categoria_categoria',
                    'fk_producto_categoria',
                ],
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

    private function idCategoriaPadre(int|string|null $idCategoriaPadre): ?int
    {
        if ($idCategoriaPadre === null || $idCategoriaPadre === '') {
            return null;
        }

        return (int) $idCategoriaPadre;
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
