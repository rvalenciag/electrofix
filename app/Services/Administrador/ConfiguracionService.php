<?php

namespace App\Services\Administrador;

use App\Models\Configuracion;
use App\Models\VarianteProducto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfiguracionService
{
    /**
     * @param  array{buscar?: string, estado?: string, por_pagina?: int|string}  $filtros
     * @return array{
     *     configuracion: Configuracion|null,
     *     variantes: LengthAwarePaginator,
     *     totalVariantes: int,
     *     sinMinimo: int,
     *     configuradas: int,
     *     filtros: array
     * }
     */
    public function datosPantalla(array $filtros): array
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $estado = $filtros['estado'] ?? 'sin_configurar';
        $porPagina = (int) ($filtros['por_pagina'] ?? 10);

        return [
            'configuracion' => Configuracion::query()->find(1),
            'variantes' => $this->consultaVariantes($buscar, $estado)
                ->with([
                    'producto:id,nombre,modelo',
                ])
                ->orderBy('producto.nombre')
                ->orderBy('variante_producto.nombre')
                ->orderBy('variante_producto.codigo')
                ->orderBy('variante_producto.id')
                ->paginate($porPagina)
                ->withQueryString(),
            'totalVariantes' => VarianteProducto::query()->count(),
            'sinMinimo' => VarianteProducto::query()
                ->where('stock_minimo', 0)
                ->count(),
            'configuradas' => VarianteProducto::query()
                ->where('stock_minimo', '>', 0)
                ->count(),
            'filtros' => $filtros,
        ];
    }

    public function inicializarConfiguracion(): bool
    {
        return DB::transaction(function (): bool {
            $insertados = DB::table('configuracion')->insertOrIgnore([
                'id' => 1,
                'plazo_vigencia_reserva' => 72,
            ]);

            if ($insertados === 0) {
                return false;
            }

            DB::table('bitacora')->insert([
                'modulo' => 'Configuración',
                'accion' => 'INICIALIZAR_CONFIGURACION',
                'detalle' => 'Se inicializó el plazo de vigencia de reserva en 72 horas.',
            ]);

            return true;
        });
    }

    public function actualizarPlazo(int $plazo): void
    {
        DB::transaction(function () use ($plazo): void {
            $configuracion = Configuracion::query()
                ->whereKey(1)
                ->lockForUpdate()
                ->first();

            if ($configuracion === null) {
                throw ValidationException::withMessages([
                    'plazo_vigencia_reserva' => 'La configuración del sistema no está inicializada.',
                ]);
            }

            $valorAnterior = (int) $configuracion->plazo_vigencia_reserva;

            if ($valorAnterior === $plazo) {
                return;
            }

            $configuracion->plazo_vigencia_reserva = $plazo;
            $configuracion->save();

            $this->auditar(
                'CONFIGURAR_PLAZO_RESERVA',
                "Plazo de vigencia de reserva: {$valorAnterior} a {$plazo} horas.",
            );
        });
    }

    public function actualizarStockMinimo(int $varianteId, int $stockMinimo): void
    {
        DB::transaction(function () use ($varianteId, $stockMinimo): void {
            $variante = VarianteProducto::query()
                ->whereKey($varianteId)
                ->lockForUpdate()
                ->first();

            if ($variante === null) {
                throw ValidationException::withMessages([
                    'variante' => 'La variante ya no está disponible. Actualiza el listado.',
                ]);
            }

            $valorAnterior = (int) $variante->stock_minimo;

            if ($valorAnterior === $stockMinimo) {
                return;
            }

            $variante->stock_minimo = $stockMinimo;
            $variante->save();

            $this->auditar(
                'CONFIGURAR_STOCK_MINIMO',
                "Stock mínimo de la variante {$variante->id}: {$valorAnterior} a {$stockMinimo}.",
            );
        });
    }

    private function consultaVariantes(string $buscar, string $estado): Builder
    {
        return VarianteProducto::query()
            ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->select('variante_producto.*')
            ->when($buscar !== '', function (Builder $consulta) use ($buscar): void {
                $patron = '%'.$buscar.'%';

                $consulta->where(function (Builder $coincidencias) use ($patron): void {
                    $coincidencias
                        ->whereRaw('lower(producto.nombre) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(COALESCE(producto.modelo, \'\')) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(variante_producto.nombre) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(variante_producto.codigo) LIKE lower(?)', [$patron]);
                });
            })
            ->when($estado === 'sin_configurar', function (Builder $consulta): void {
                $consulta->where('variante_producto.stock_minimo', 0);
            })
            ->when($estado === 'configurados', function (Builder $consulta): void {
                $consulta->where('variante_producto.stock_minimo', '>', 0);
            });
    }

    private function auditar(string $accion, string $detalle): void
    {
        DB::table('bitacora')->insert([
            'modulo' => 'Configuración',
            'accion' => $accion,
            'detalle' => $detalle,
            'id_usuario' => auth()->id(),
        ]);
    }
}
