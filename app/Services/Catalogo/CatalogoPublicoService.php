<?php

namespace App\Services\Catalogo;

use App\Support\ImagenProducto;
use App\Models\Producto;
use App\Services\Inventario\InventarioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CatalogoPublicoService
{
    public function __construct(private readonly InventarioService $inventario) {}

    public function listado(array $filtros): array
    {
        $variantes = $this->variantesFiltradas($filtros);
        $productos = Producto::query()
            ->with('categoria:id,nombre')
            ->where('producto.estado', 'ACTIVO')
            ->when(
                filled($filtros['categoria'] ?? null),
                fn (Builder $query) => $query->where(
                    'producto.id_categoria_producto',
                    $filtros['categoria'],
                ),
            )
            ->when(
                filled($filtros['equipo'] ?? null),
                fn (Builder $query) => $query->whereExists(
                    fn ($compatibilidades) => $compatibilidades
                        ->selectRaw('1')
                        ->from('compatibilidad')
                        ->whereColumn('compatibilidad.id_producto', 'producto.id')
                        ->where('compatibilidad.id_equipo', $filtros['equipo']),
                ),
            )
            ->whereIn('producto.id', (clone $variantes)->select('variante_producto.id_producto'))
            ->orderBy('producto.nombre')
            ->orderBy('producto.id')
            ->paginate(15)
            ->withQueryString();

        $variantesPagina = (clone $variantes)
            ->whereIn('variante_producto.id_producto', $productos->getCollection()->pluck('id'))
            ->with(['marca:id,nombre', 'imagenes'])
            ->orderBy('variante_producto.id')
            ->get()
            ->groupBy('id_producto');

        $productos->getCollection()->transform(function (Producto $producto) use ($variantesPagina): Producto {
            $producto->setRelation('variantesPublicas', $variantesPagina->get($producto->id, new Collection));

            return $producto;
        });

        return [
            'productos' => $productos,
            'categorias' => DB::table('categoria_producto')->orderBy('nombre')->get(['id', 'nombre']),
            'calidades' => DB::table('variante_producto')
                ->where('estado', 'ACTIVO')
                ->whereNotNull('calidad')
                ->whereRaw("btrim(calidad) <> ''")
                ->distinct()
                ->orderBy('calidad')
                ->pluck('calidad'),
            'marcas' => DB::table('marca')
                ->whereIn('id', DB::table('variante_producto')
                    ->where('estado', 'ACTIVO')
                    ->select('id_marca'))
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'equipos' => DB::table('equipo')
                ->join('marca', 'marca.id', '=', 'equipo.id_marca')
                ->orderBy('marca.nombre')
                ->orderBy('equipo.nombre')
                ->get([
                    'equipo.id',
                    'equipo.nombre',
                    'equipo.modelo',
                    'marca.nombre as marca',
                ]),
            'filtros' => $filtros,
        ];
    }

    public function detalle(int $productoId, ?int $varianteId = null): array
    {
        $producto = Producto::query()
            ->with('categoria:id,nombre')
            ->where('estado', 'ACTIVO')
            ->findOrFail($productoId);

        $variantes = $this->inventario->consultaDisponibilidad()
            ->where('variante_producto.id_producto', $producto->id)
            ->where('variante_producto.estado', 'ACTIVO')
            ->with([
                'marca:id,nombre',
                'imagenes',
            ])
            ->orderBy('variante_producto.id')
            ->get();

        if ($variantes->isEmpty()) {
            abort(404);
        }

        $seleccionada = $varianteId === null
            ? $variantes->first()
            : $variantes->firstWhere('id', $varianteId);

        if (! $seleccionada) {
            abort(404);
        }

        $especificaciones = DB::table('valor_especificacion')
            ->join('campo_categoria', 'campo_categoria.id', '=', 'valor_especificacion.id_campo_categoria')
            ->where('valor_especificacion.id_variante_producto', $seleccionada->id)
            ->orderBy('campo_categoria.orden')
            ->get([
                'campo_categoria.nombre',
                'campo_categoria.unidad',
                'valor_especificacion.valor',
            ]);

        $compatibilidades = DB::table('compatibilidad')
            ->join('equipo', 'equipo.id', '=', 'compatibilidad.id_equipo')
            ->join('marca', 'marca.id', '=', 'equipo.id_marca')
            ->where('compatibilidad.id_producto', $producto->id)
            ->orderBy('marca.nombre')
            ->orderBy('equipo.nombre')
            ->get([
                'marca.nombre as marca',
                'equipo.nombre',
                'equipo.modelo',
                'compatibilidad.observacion',
            ]);

        return compact('producto', 'variantes', 'seleccionada', 'especificaciones', 'compatibilidades');
    }

    public function recomendaciones(array $productosExcluidos): array
    {
        return $this->inventario->consultaDisponibilidad()
            ->where('variante_producto.estado', 'ACTIVO')
            ->whereHas('producto', fn (Builder $producto) => $producto->where('estado', 'ACTIVO'))
            ->when(
                $productosExcluidos !== [],
                fn (Builder $query) => $query->whereNotIn(
                    'variante_producto.id_producto',
                    $productosExcluidos,
                ),
            )
            ->with(['producto:id,nombre', 'imagenes'])
            ->orderBy('variante_producto.id')
            ->limit(30)
            ->get()
            ->filter(fn ($variante) => (int) $variante->unidades_disponibles > 0
                && ! $variante->qr_inicial_vencido)
            ->unique('id_producto')
            ->take(3)
            ->map(fn ($variante) => [
                'id' => (int) $variante->id,
                'producto_id' => (int) $variante->id_producto,
                'nombre' => $variante->producto->nombre,
                'precio' => (string) $variante->precio,
                'precio_texto' => $this->precioVisible((string) $variante->precio),
                'imagen' => ImagenProducto::url($variante->imagenes->first()?->ruta_url),
            ])
            ->values()
            ->all();
    }

    private function precioVisible(string $precio): string
    {
        $importe = number_format((float) $precio, 2, ',', '.');

        return str_ends_with($importe, ',00')
            ? substr($importe, 0, -3)
            : $importe;
    }

    private function variantesFiltradas(array $filtros): Builder
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));

        return $this->inventario->consultaDisponibilidad()
            ->where('variante_producto.estado', 'ACTIVO')
            ->whereHas('producto', fn (Builder $producto) => $producto->where('estado', 'ACTIVO'))
            ->when(
                filled($filtros['marca'] ?? null),
                fn (Builder $query) => $query->where('variante_producto.id_marca', $filtros['marca']),
            )
            ->when(
                filled($filtros['calidad'] ?? null),
                fn (Builder $query) => $query->whereRaw(
                    'lower(COALESCE(variante_producto.calidad, \'\')) = lower(?)',
                    [$filtros['calidad']],
                ),
            )
            ->when(
                filled($filtros['precio_min'] ?? null),
                fn (Builder $query) => $query->where('variante_producto.precio', '>=', $filtros['precio_min']),
            )
            ->when(
                filled($filtros['precio_max'] ?? null),
                fn (Builder $query) => $query->where('variante_producto.precio', '<=', $filtros['precio_max']),
            )
            ->when(
                ($filtros['disponibles'] ?? false) === true,
                fn (Builder $query) => $query
                    ->whereRaw('variante_producto.stock - COALESCE(qr_comprometidos.unidades, 0) > 0')
                    ->whereNotExists(function ($qrVencido): void {
                        $qrVencido
                            ->selectRaw('1')
                            ->from('detalle_compra as detalle_qr_vencido')
                            ->join(
                                'compra as compra_qr_vencido',
                                'compra_qr_vencido.id',
                                '=',
                                'detalle_qr_vencido.id_compra',
                            )
                            ->join('pago as pago_qr_vencido', function ($join): void {
                                $join->on(
                                    'pago_qr_vencido.id_compra',
                                    '=',
                                    'compra_qr_vencido.id',
                                )
                                    ->where('pago_qr_vencido.estado', 'PENDIENTE')
                                    ->whereNotNull('pago_qr_vencido.fecha_vencimiento_qr');
                            })
                            ->whereColumn(
                                'detalle_qr_vencido.id_variante_producto',
                                'variante_producto.id',
                            )
                            ->whereNull('compra_qr_vencido.id_vendedor')
                            ->where('compra_qr_vencido.estado', 'PENDIENTE_PAGO')
                            ->whereRaw(
                                "pago_qr_vencido.fecha_vencimiento_qr + INTERVAL '2 minutes' "
                                .'<= CURRENT_TIMESTAMP',
                            );
                    }),
            )
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                $patron = '%'.$buscar.'%';
                $query->where(function (Builder $coincidencias) use ($patron): void {
                    $coincidencias
                        ->whereRaw('lower(variante_producto.nombre) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(COALESCE(variante_producto.calidad, \'\')) LIKE lower(?)', [$patron])
                        ->orWhereHas('producto', function (Builder $producto) use ($patron): void {
                            $producto
                                ->whereRaw('lower(nombre) LIKE lower(?)', [$patron])
                                ->orWhereRaw('lower(COALESCE(modelo, \'\')) LIKE lower(?)', [$patron]);
                        })
                        ->orWhereHas('marca', fn (Builder $marca) => $marca
                            ->whereRaw('lower(nombre) LIKE lower(?)', [$patron]));
                });
            })
            ->orderBy('variante_producto.id');
    }
}
