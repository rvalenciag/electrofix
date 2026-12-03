<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Services\Administrador\BitacoraService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BitacoraController extends Controller
{
    private const ZONA_HORARIA = 'America/La_Paz';

    public function index(Request $request, BitacoraService $bitacora)
    {
        $filtros = $this->validarFiltros($request);

        return view('administrador.bitacora.index', [
            ...$bitacora->consultar($filtros),
            'filtros' => $filtros,
        ]);
    }

    private function validarFiltros(Request $request): array
    {
        $entrada = [
            'modulo' => $request->query('modulo', ''),
            'usuario' => $request->query('usuario', ''),
            'accion' => $request->query('accion', ''),
            'desde' => $request->query('desde', ''),
            'hasta' => $request->query('hasta', ''),
            'registro' => $request->query('registro'),
            'page' => $request->query('page', 1),
        ];
        $validador = Validator::make($entrada, [
            'modulo' => ['nullable', 'string', 'max:80'],
            'usuario' => ['nullable', 'string', 'regex:/\A(?:sistema|no-identificado|[1-9]\d*)\z/'],
            'accion' => ['nullable', 'string', 'max:120'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'registro' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $validador->after(function ($validador) use ($entrada): void {
            if ($entrada['desde'] !== '' && $entrada['hasta'] !== ''
                && $entrada['desde'] > $entrada['hasta']) {
                $validador->errors()->add('hasta', 'La fecha inicial no puede ser posterior a la fecha final.');
            }
        });

        if ($validador->fails()) {
            throw new ValidationException($validador, redirect()
                ->route('admin.bitacora.index')
                ->withInput($request->query())
                ->withErrors($validador));
        }

        $datos = $validador->validated();
        $desde = $datos['desde'] ?: null;
        $hasta = $datos['hasta'] ?: null;

        return [
            'modulo' => (string) ($datos['modulo'] ?? ''),
            'usuario' => (string) ($datos['usuario'] ?? ''),
            'accion' => (string) ($datos['accion'] ?? ''),
            'desde' => $desde,
            'hasta' => $hasta,
            'registro' => isset($datos['registro']) ? (int) $datos['registro'] : null,
            'page' => (int) ($datos['page'] ?? 1),
            'inicio_utc' => $desde
                ? CarbonImmutable::createFromFormat('!Y-m-d', $desde, self::ZONA_HORARIA)->startOfDay()->utc()
                : null,
            'fin_utc' => $hasta
                ? CarbonImmutable::createFromFormat('!Y-m-d', $hasta, self::ZONA_HORARIA)->addDay()->startOfDay()->utc()
                : null,
        ];
    }
}
