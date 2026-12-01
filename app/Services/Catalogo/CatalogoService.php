<?php

namespace App\Services\Catalogo;

use App\Models\CategoriaProducto;
use App\Models\Equipo;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\VarianteProducto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogoService
{
    /**
     * @param  array{buscar?: string, categoria?: int|string|null, marca?: int|string|null, estado?: string, por_pagina?: int|string}  $filtros
     * @return array{
     *     variantes: LengthAwarePaginator,
     *     categorias: Collection,
     *     marcas: Collection,
     *     totalProductos: int,
     *     variantesActivas: int,
     *     variantesInactivas: int,
     *     porPagina: int,
     *     filtros: array
     * }
     */
    public function listar(array $filtros): array
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $porPagina = (int) ($filtros['por_pagina'] ?? 10);

        $variantes = VarianteProducto::query()
            ->with([
                'producto.categoria:id,nombre',
                'marca:id,nombre',
                'imagenes',
            ])
            ->when($buscar !== '', function ($query) use ($buscar): void {
                $query->where(function ($consulta) use ($buscar): void {
                    $patron = '%'.$buscar.'%';

                    $consulta
                        ->whereRaw('lower(variante_producto.codigo) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(variante_producto.nombre) LIKE lower(?)', [$patron])
                        ->orWhereHas('producto', function ($producto) use ($patron): void {
                            $producto
                                ->whereRaw('lower(nombre) LIKE lower(?)', [$patron])
                                ->orWhereRaw('lower(COALESCE(modelo, \'\')) LIKE lower(?)', [$patron]);
                        });
                });
            })
            ->when(
                ! empty($filtros['categoria']),
                fn ($query) => $query->whereHas(
                    'producto',
                    fn ($producto) => $producto->where(
                        'id_categoria_producto',
                        $filtros['categoria'],
                    ),
                ),
            )
            ->when(
                ! empty($filtros['marca']),
                fn ($query) => $query->where('id_marca', $filtros['marca']),
            )
            ->when(
                in_array($filtros['estado'] ?? 'todos', ['ACTIVO', 'INACTIVO'], true),
                fn ($query) => $query->where('variante_producto.estado', $filtros['estado']),
            )
            ->orderBy('variante_producto.nombre')
            ->orderBy('variante_producto.codigo')
            ->orderBy('variante_producto.id')
            ->paginate($porPagina)
            ->withQueryString();

        return [
            'variantes' => $variantes,
            'categorias' => CategoriaProducto::query()
                ->orderBy('nombre')
                ->orderBy('id')
                ->get(['id', 'nombre']),
            'marcas' => Marca::query()
                ->orderBy('nombre')
                ->orderBy('id')
                ->get(['id', 'nombre']),
            'totalProductos' => Producto::query()->count(),
            'variantesActivas' => VarianteProducto::query()
                ->where('estado', 'ACTIVO')
                ->count(),
            'variantesInactivas' => VarianteProducto::query()
                ->where('estado', 'INACTIVO')
                ->count(),
            'porPagina' => $porPagina,
            'filtros' => $filtros,
        ];
    }

    /**
     * @return array{
     *     categorias: Collection,
     *     marcas: Collection,
     *     equipos: Collection,
     *     camposPorCategoria: array<int, array<int, array<string, mixed>>>
     * }
     */
    public function datosFormulario(): array
    {
        $categorias = CategoriaProducto::query()
            ->with(['campos' => fn ($query) => $query->orderBy('orden')->orderBy('id')])
            ->orderBy('nombre')
            ->orderBy('id')
            ->get();

        return [
            'categorias' => $categorias,
            'marcas' => Marca::query()->orderBy('nombre')->orderBy('id')->get(),
            'equipos' => Equipo::query()
                ->with('marca:id,nombre')
                ->orderBy('nombre')
                ->orderBy('id')
                ->get(),
            'camposPorCategoria' => $categorias->mapWithKeys(
                fn (CategoriaProducto $categoria) => [
                    $categoria->id => $categoria->campos->map(fn ($campo) => [
                        'id' => $campo->id,
                        'nombre' => $campo->nombre,
                        'tipo_dato' => $campo->tipo_dato,
                        'unidad' => $campo->unidad,
                        'obligatorio' => $campo->obligatorio,
                    ])->all(),
                ],
            )->all(),
        ];
    }

    /**
     * @return array<int, array{id: int, nombre: string, modelo: ?string, categoria: string}>
     */
    public function sugerencias(string $nombre): array
    {
        $nombre = trim($nombre);

        if ($nombre === '') {
            return [];
        }

        return Producto::query()
            ->with('categoria:id,nombre')
            ->whereRaw('lower(nombre) LIKE lower(?)', ['%'.$nombre.'%'])
            ->orderBy('nombre')
            ->orderBy('id')
            ->limit(8)
            ->get(['id', 'nombre', 'modelo', 'descripcion', 'id_categoria_producto'])
            ->map(fn (Producto $producto) => [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'modelo' => $producto->modelo,
                'descripcion' => $producto->descripcion,
                'id_categoria_producto' => $producto->id_categoria_producto,
                'categoria' => $producto->categoria->nombre,
            ])
            ->all();
    }

    /**
     * @return array{id: int, nombre: string, modelo: ?string, descripcion: ?string, id_categoria_producto: int, categoria: string}|null
     */
    public function productoSugerido(int $productoId): ?array
    {
        $producto = Producto::query()
            ->with('categoria:id,nombre')
            ->find($productoId);

        if (! $producto) {
            return null;
        }

        return [
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'modelo' => $producto->modelo,
            'descripcion' => $producto->descripcion,
            'id_categoria_producto' => $producto->id_categoria_producto,
            'categoria' => $producto->categoria->nombre,
        ];
    }

    public function varianteParaConfirmar(int $varianteId): ?VarianteProducto
    {
        return VarianteProducto::query()
            ->with(['producto:id,nombre', 'marca:id,nombre'])
            ->find($varianteId);
    }

    /**
     * @return array<int, int>
     */
    public function compatibilidadesProducto(int $productoId): array
    {
        return DB::table('compatibilidad')
            ->where('id_producto', $productoId)
            ->pluck('id_equipo')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array{
     *     variante: VarianteProducto,
     *     datosFormulario: array,
     *     valoresEspecificacion: array<int, string>,
     *     compatibilidades: array<int, int>
     * }
     */
    public function datosEdicionVariante(int $productoId, int $varianteId): array
    {
        $variante = VarianteProducto::query()
            ->with([
                'producto.categoria.campos' => fn ($query) => $query
                    ->orderBy('orden')
                    ->orderBy('id'),
                'marca',
                'imagenes',
            ])
            ->where('id_producto', $productoId)
            ->whereKey($varianteId)
            ->firstOrFail();

        return [
            'variante' => $variante,
            'datosFormulario' => $this->datosFormulario(),
            'valoresEspecificacion' => DB::table('valor_especificacion')
                ->where('id_variante_producto', $variante->id)
                ->pluck('valor', 'id_campo_categoria')
                ->mapWithKeys(fn ($valor, $campoId) => [(int) $campoId => (string) $valor])
                ->all(),
            'compatibilidades' => DB::table('compatibilidad')
                ->where('id_producto', $productoId)
                ->pluck('id_equipo')
                ->map(fn ($id) => (int) $id)
                ->all(),
        ];
    }

    /**
     * @param  array{nombre: string, modelo?: string|null, descripcion?: string|null, compatibilidad?: array<int, int|string>}  $datos
     */
    public function actualizarProducto(int $productoId, array $datos): Producto
    {
        return DB::transaction(function () use ($productoId, $datos): Producto {
            $producto = Producto::query()
                ->whereKey($productoId)
                ->lockForUpdate()
                ->firstOrFail();

            $producto->fill([
                'nombre' => trim($datos['nombre']),
                'modelo' => trim((string) ($datos['modelo'] ?? '')) ?: null,
                'descripcion' => trim((string) ($datos['descripcion'] ?? '')) ?: null,
            ]);
            $producto->save();

            if (array_key_exists('compatibilidad_enviada', $datos)) {
                $this->guardarCompatibilidades(
                    $producto->id,
                    $datos['compatibilidad'] ?? [],
                );
            }

            $this->registrarAuditoria(
                'ACTUALIZAR_PRODUCTO',
                "Producto {$producto->id} «{$producto->nombre}».",
            );

            return $producto->fresh('categoria');
        });
    }

    /**
     * @param  array<int, int|string>  $equipos
     */
    public function guardarCompatibilidades(int $productoId, array $equipos): void
    {
        $equipos = array_values(array_unique(array_map('intval', $equipos)));

        if ($equipos !== []) {
            $existentes = Equipo::query()
                ->whereKey($equipos)
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($existentes) !== count($equipos)) {
                throw ValidationException::withMessages([
                    'compatibilidad' => 'Uno de los equipos seleccionados ya no existe.',
                ]);
            }
        }

        DB::table('compatibilidad')
            ->where('id_producto', $productoId)
            ->delete();

        foreach ($equipos as $equipoId) {
            DB::table('compatibilidad')->insert([
                'id_producto' => $productoId,
                'id_equipo' => $equipoId,
                'observacion' => null,
            ]);
        }
    }

    private function registrarAuditoria(string $accion, string $detalle): void
    {
        DB::table('bitacora')->insert([
            'modulo' => 'Catálogo',
            'accion' => $accion,
            'detalle' => $detalle,
            'id_usuario' => auth()->id(),
        ]);
    }
}
