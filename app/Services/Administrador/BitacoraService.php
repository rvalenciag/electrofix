<?php

namespace App\Services\Administrador;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BitacoraService
{
    private const ZONA_HORARIA = 'America/La_Paz';

    private const ACCIONES_AUTOMATICAS = [
        'INICIALIZAR_CONFIGURACION',
        'QR_INICIAL_EXPIRADO',
        'RESERVA_VENCIDA_LIBERADA',
        'QR_SALDO_EXPIRADO',
    ];

    public function consultar(array $filtros): array
    {
        $registros = $this->consultaBase($filtros)
            ->orderByDesc('bitacora.fecha_hora')
            ->orderByDesc('bitacora.id')
            ->paginate(10)
            ->withQueryString();
        $registro = $filtros['registro'] === null
            ? null
            : $this->detalle($filtros['registro']);

        return [
            'registros' => $registros,
            'modulos' => DB::table('bitacora')->distinct()->orderBy('modulo')->pluck('modulo'),
            'acciones' => DB::table('bitacora')->distinct()->orderBy('accion')->pluck('accion'),
            'usuarios' => DB::table('bitacora')
                ->leftJoin('usuario', 'usuario.id', '=', 'bitacora.id_usuario')
                ->whereNotNull('bitacora.id_usuario')
                ->select('usuario.id', 'usuario.nombres', 'usuario.apellidos')
                ->distinct()
                ->orderBy('usuario.nombres')
                ->orderBy('usuario.apellidos')
                ->get(),
            'resumen' => $this->resumen($filtros),
            'registroDetalle' => $registro,
            'registroNoDisponible' => $filtros['registro'] !== null && $registro === null,
        ];
    }

    private function consultaBase(array $filtros): Builder
    {
        return DB::table('bitacora')
            ->leftJoin('usuario', 'usuario.id', '=', 'bitacora.id_usuario')
            ->leftJoin('movimiento_stock', 'movimiento_stock.id', '=', 'bitacora.id_movimiento_stock')
            ->leftJoin('variante_producto', 'variante_producto.id', '=', 'movimiento_stock.id_variante_producto')
            ->leftJoin('producto', 'producto.id', '=', 'variante_producto.id_producto')
            ->leftJoin('usuario as responsable', 'responsable.id', '=', 'movimiento_stock.id_usuario_responsable')
            ->when($filtros['modulo'] !== '', fn (Builder $query) => $query->where('bitacora.modulo', $filtros['modulo']))
            ->when($filtros['accion'] !== '', fn (Builder $query) => $query->where('bitacora.accion', $filtros['accion']))
            ->when($filtros['usuario'] !== '', function (Builder $query) use ($filtros): void {
                if ($filtros['usuario'] === 'sistema') {
                    $query->whereIn('bitacora.accion', self::ACCIONES_AUTOMATICAS);
                } elseif ($filtros['usuario'] === 'no-identificado') {
                    $query->whereNull('bitacora.id_usuario')
                        ->whereNotIn('bitacora.accion', self::ACCIONES_AUTOMATICAS);
                } else {
                    $query->where('bitacora.id_usuario', (int) $filtros['usuario']);
                }
            })
            ->when($filtros['inicio_utc'], fn (Builder $query) => $query->whereRaw(
                'bitacora.fecha_hora >= ?::timestamptz',
                [$filtros['inicio_utc']->format('Y-m-d H:i:sP')],
            ))
            ->when($filtros['fin_utc'], fn (Builder $query) => $query->whereRaw(
                'bitacora.fecha_hora < ?::timestamptz',
                [$filtros['fin_utc']->format('Y-m-d H:i:sP')],
            ))
            ->select([
                'bitacora.id',
                'bitacora.fecha_hora',
                'bitacora.modulo',
                'bitacora.accion',
                'bitacora.detalle',
                'bitacora.id_usuario',
                'bitacora.id_movimiento_stock',
                'usuario.nombres as usuario_nombres',
                'usuario.apellidos as usuario_apellidos',
                'movimiento_stock.id as movimiento_id',
                'movimiento_stock.cantidad as movimiento_cantidad',
                'movimiento_stock.motivo as movimiento_motivo',
                'movimiento_stock.fecha_hora as movimiento_fecha_hora',
                'variante_producto.nombre as variante',
                'variante_producto.codigo as codigo_variante',
                'producto.nombre as producto',
                'responsable.nombres as responsable_nombres',
                'responsable.apellidos as responsable_apellidos',
            ]);
    }

    private function detalle(int $id): ?object
    {
        $registro = $this->consultaBase([
            'modulo' => '',
            'accion' => '',
            'usuario' => '',
            'inicio_utc' => null,
            'fin_utc' => null,
        ])->where('bitacora.id', $id)->first();

        if ($registro) {
            $registro->usuario_etiqueta = $this->usuarioEtiqueta($registro);
            $registro->fecha_etiqueta = $this->fechaLocal($registro->fecha_hora);
            $registro->movimiento_fecha_etiqueta = $registro->movimiento_fecha_hora
                ? $this->fechaLocal($registro->movimiento_fecha_hora)
                : null;
            $registro->responsable_etiqueta = trim(
                ($registro->responsable_nombres ?? '').' '.($registro->responsable_apellidos ?? ''),
            ) ?: 'No identificado';
        }

        return $registro;
    }

    private function resumen(array $filtros): array
    {
        $consulta = DB::table('bitacora')
            ->when($filtros['modulo'] !== '', fn (Builder $query) => $query->where('modulo', $filtros['modulo']))
            ->when($filtros['accion'] !== '', fn (Builder $query) => $query->where('accion', $filtros['accion']))
            ->when($filtros['usuario'] !== '', function (Builder $query) use ($filtros): void {
                if ($filtros['usuario'] === 'sistema') {
                    $query->whereIn('accion', self::ACCIONES_AUTOMATICAS);
                } elseif ($filtros['usuario'] === 'no-identificado') {
                    $query->whereNull('id_usuario')->whereNotIn('accion', self::ACCIONES_AUTOMATICAS);
                } else {
                    $query->where('id_usuario', (int) $filtros['usuario']);
                }
            })
            ->when($filtros['inicio_utc'], fn (Builder $query) => $query->whereRaw(
                'fecha_hora >= ?::timestamptz',
                [$filtros['inicio_utc']->format('Y-m-d H:i:sP')],
            ))
            ->when($filtros['fin_utc'], fn (Builder $query) => $query->whereRaw(
                'fecha_hora < ?::timestamptz',
                [$filtros['fin_utc']->format('Y-m-d H:i:sP')],
            ));
        $eventos = (clone $consulta)->count();
        $movimientos = (clone $consulta)->whereNotNull('id_movimiento_stock')->count();
        $automaticos = (clone $consulta)
            ->whereIn('accion', self::ACCIONES_AUTOMATICAS)
            ->count();

        return [
            'eventos' => (int) $eventos,
            'movimientos' => (int) $movimientos,
            'automaticos' => (int) $automaticos,
        ];
    }

    public function usuarioEtiqueta(object $registro): string
    {
        if (in_array($registro->accion, self::ACCIONES_AUTOMATICAS, true)) {
            return 'Sistema';
        }

        if ($registro->id_usuario !== null) {
            return trim(($registro->usuario_nombres ?? '').' '.($registro->usuario_apellidos ?? ''))
                ?: 'No identificado';
        }

        return 'No identificado';
    }

    public function fechaLocal(string|\DateTimeInterface|null $fecha): string
    {
        return $fecha
            ? CarbonImmutable::parse($fecha)->setTimezone(self::ZONA_HORARIA)->format('d/m/Y · H:i')
            : '—';
    }
}
