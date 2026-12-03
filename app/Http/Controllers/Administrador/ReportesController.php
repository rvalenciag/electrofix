<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Services\Administrador\ReportesService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesController extends Controller
{
    private const ZONA_HORARIA = 'America/La_Paz';

    private const VISTAS = ['resumen', 'ventas', 'productos', 'reservas', 'inventario'];

    public function index(Request $request, ReportesService $reportes)
    {
        $filtros = $this->validarFiltros($request);

        return view('administrador.reportes.index', [
            ...$reportes->consultar($filtros),
            'filtros' => $filtros,
            'vistas' => self::VISTAS,
        ]);
    }

    public function exportar(Request $request, ReportesService $reportes): StreamedResponse
    {
        $filtros = $this->validarFiltros($request);
        $filas = $reportes->filasExportacion($filtros);
        $nombre = 'reporte-'.$filtros['vista'].'-'.$filtros['desde'].'-'.$filtros['hasta'].'.csv';

        return response()->streamDownload(function () use ($filas): void {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");

            foreach ($filas as $fila) {
                fputcsv($salida, $fila);
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validarFiltros(Request $request): array
    {
        $hoy = CarbonImmutable::now(self::ZONA_HORARIA);
        $periodo = (string) $request->query('periodo', 'mensual');

        if (! in_array($periodo, ['diario', 'semanal', 'mensual', 'rango'], true)) {
            $periodo = 'mensual';
        }

        $fechaReferencia = $request->query('desde');
        $fechaValida = is_string($fechaReferencia)
            && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $fechaReferencia)
            && checkdate(
                (int) substr($fechaReferencia, 5, 2),
                (int) substr($fechaReferencia, 8, 2),
                (int) substr($fechaReferencia, 0, 4),
            );
        $fecha = $fechaValida
            ? CarbonImmutable::createFromFormat('!Y-m-d', $fechaReferencia, self::ZONA_HORARIA)
            : $hoy;

        $porPeriodo = match ($periodo) {
            'diario' => [$fecha->toDateString(), $fecha->toDateString()],
            'semanal' => [
                $fecha->startOfWeek(CarbonImmutable::MONDAY)->toDateString(),
                $fecha->endOfWeek(CarbonImmutable::SUNDAY)->toDateString(),
            ],
            'mensual' => [$fecha->startOfMonth()->toDateString(), $fecha->endOfMonth()->toDateString()],
            default => [
                is_string($request->query('desde')) ? $request->query('desde') : $hoy->startOfMonth()->toDateString(),
                is_string($request->query('hasta')) ? $request->query('hasta') : $hoy->toDateString(),
            ],
        };

        $datos = Validator::make([
            'vista' => $request->query('vista', 'resumen'),
            'periodo' => $periodo,
            'desde' => $request->query('desde', $porPeriodo[0]),
            'hasta' => $request->query('hasta', $porPeriodo[1]),
            'buscar' => $request->query('buscar', ''),
            'page' => $request->query('page', 1),
        ], [
            'vista' => ['required', 'in:'.implode(',', self::VISTAS)],
            'periodo' => ['required', 'in:diario,semanal,mensual,rango'],
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'buscar' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        if ($periodo !== 'rango') {
            $datos['desde'] = $porPeriodo[0];
            $datos['hasta'] = $porPeriodo[1];
        }

        return [
            ...$datos,
            'buscar' => trim((string) ($datos['buscar'] ?? '')),
            'inicio_utc' => CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $datos['desde'],
                self::ZONA_HORARIA,
            )->startOfDay()->utc(),
            'fin_utc' => CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $datos['hasta'],
                self::ZONA_HORARIA,
            )->addDay()->startOfDay()->utc(),
        ];
    }
}
