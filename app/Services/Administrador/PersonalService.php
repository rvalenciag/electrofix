<?php

namespace App\Services\Administrador;

use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PersonalService
{
    /**
     * @param  array{buscar?: string, rol?: string, estado?: string, por_pagina?: int|string}  $filtros
     * @return array{
     *     personal: LengthAwarePaginator,
     *     totalPersonal: int,
     *     totalVendedores: int,
     *     totalAdministradores: int,
     *     filtros: array
     * }
     */
    public function listar(array $filtros): array
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $porPagina = (int) ($filtros['por_pagina'] ?? 10);
        $consulta = Usuario::query()
            ->whereIn('rol', ['VENDEDOR', 'ADMINISTRADOR'])
            ->when($buscar !== '', function ($query) use ($buscar): void {
                $patron = '%'.$buscar.'%';
                $query->where(function ($coincidencias) use ($patron): void {
                    $coincidencias
                        ->whereRaw('lower(nombres) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(apellidos) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(codigo_usuario) LIKE lower(?)', [$patron])
                        ->orWhereRaw('lower(correo) LIKE lower(?)', [$patron]);
                });
            })
            ->when(
                in_array($filtros['rol'] ?? 'todos', ['VENDEDOR', 'ADMINISTRADOR'], true),
                fn ($query) => $query->where('rol', $filtros['rol']),
            )
            ->when(
                in_array($filtros['estado'] ?? 'todos', ['1', '0'], true),
                fn ($query) => $query->where('estado', (int) $filtros['estado']),
            );

        return [
            'personal' => $consulta
                ->orderBy('nombres')
                ->orderBy('apellidos')
                ->orderBy('id')
                ->paginate($porPagina)
                ->withQueryString(),
            'totalPersonal' => Usuario::query()
                ->whereIn('rol', ['VENDEDOR', 'ADMINISTRADOR'])
                ->count(),
            'totalVendedores' => Usuario::query()->where('rol', 'VENDEDOR')->count(),
            'totalAdministradores' => Usuario::query()->where('rol', 'ADMINISTRADOR')->count(),
            'filtros' => $filtros,
        ];
    }

    public function buscarPorId(int $usuarioId): ?Usuario
    {
        return Usuario::query()
            ->whereKey($usuarioId)
            ->whereIn('rol', ['VENDEDOR', 'ADMINISTRADOR'])
            ->first();
    }

    /**
     * @param  array{nombres: string, apellidos: string, correo: string, telefono: string, contrasena: string, rol: string}  $datos
     */
    public function registrar(array $datos): Usuario
    {
        return DB::transaction(function () use ($datos): Usuario {
            try {
                $usuario = Usuario::query()->create([
                    'nombres' => trim($datos['nombres']),
                    'apellidos' => trim($datos['apellidos']),
                    'correo' => trim($datos['correo']),
                    'telefono' => trim($datos['telefono']),
                    'contrasena' => Hash::make($datos['contrasena']),
                    'estado' => 1,
                    'rol' => $datos['rol'],
                ]);
            } catch (QueryException $exception) {
                $this->convertirColisionCorreo($exception);
                throw $exception;
            }

            $usuario->refresh();
            $this->auditar('REGISTRAR_PERSONAL', $usuario);

            return $usuario;
        });
    }

    /**
     * @param  array{nombres: string, apellidos: string, correo: string, telefono: string, contrasena?: string|null, rol: string}  $datos
     */
    public function actualizar(int $usuarioId, array $datos): Usuario
    {
        return DB::transaction(function () use ($usuarioId, $datos): Usuario {
            $usuario = $this->bloquearPersonal($usuarioId);
            $rolAnterior = $usuario->rol;

            if ((int) $usuario->id === (int) auth()->id() && $datos['rol'] !== $rolAnterior) {
                throw ValidationException::withMessages([
                    'rol' => 'No puedes cambiar tu propio rol.',
                ]);
            }

            $usuario->forceFill([
                'nombres' => trim($datos['nombres']),
                'apellidos' => trim($datos['apellidos']),
                'correo' => trim($datos['correo']),
                'telefono' => trim($datos['telefono']),
                'rol' => (int) $usuario->id === (int) auth()->id()
                    ? $rolAnterior
                    : $datos['rol'],
            ]);

            if (! empty($datos['contrasena'])) {
                $usuario->contrasena = Hash::make($datos['contrasena']);
            }

            try {
                $usuario->save();
            } catch (QueryException $exception) {
                $this->convertirColisionCorreo($exception);
                throw $exception;
            }

            $usuario->refresh();
            $this->auditar('ACTUALIZAR_PERSONAL', $usuario);

            return $usuario;
        });
    }

    public function activar(int $usuarioId): void
    {
        $this->cambiarEstado($usuarioId, 0, 1, 'ACTIVAR_PERSONAL');
    }

    public function desactivar(int $usuarioId): void
    {
        if ((int) $usuarioId === (int) auth()->id()) {
            throw ValidationException::withMessages([
                'personal' => 'No puedes desactivar tu propia cuenta.',
            ]);
        }

        $this->cambiarEstado($usuarioId, 1, 0, 'DESACTIVAR_PERSONAL');
    }

    private function cambiarEstado(
        int $usuarioId,
        int $estadoEsperado,
        int $estadoNuevo,
        string $accion,
    ): void {
        DB::transaction(function () use (
            $usuarioId,
            $estadoEsperado,
            $estadoNuevo,
            $accion,
        ): void {
            $usuario = $this->bloquearPersonal($usuarioId);

            if ((int) $usuario->estado !== $estadoEsperado) {
                throw ValidationException::withMessages([
                    'personal' => 'El estado de la cuenta cambió. Actualiza el listado e inténtalo de nuevo.',
                ]);
            }

            $usuario->estado = $estadoNuevo;
            $usuario->save();
            $usuario->refresh();
            $this->auditar($accion, $usuario);
        });
    }

    private function bloquearPersonal(int $usuarioId): Usuario
    {
        $usuario = Usuario::query()
            ->whereKey($usuarioId)
            ->lockForUpdate()
            ->first();

        if (! $usuario || ! in_array($usuario->rol, ['VENDEDOR', 'ADMINISTRADOR'], true)) {
            throw ValidationException::withMessages([
                'personal' => 'La cuenta de personal no existe o ya no está disponible.',
            ]);
        }

        return $usuario;
    }

    private function auditar(string $accion, Usuario $usuario): void
    {
        DB::table('bitacora')->insert([
            'modulo' => 'Gestión de personal',
            'accion' => $accion,
            'detalle' => "Cuenta {$usuario->id}; rol {$usuario->rol}; estado {$usuario->estado}.",
            'id_usuario' => auth()->id(),
        ]);
    }

    private function convertirColisionCorreo(QueryException $exception): void
    {
        if (($exception->errorInfo[0] ?? null) === '23505'
            && str_contains(
                (string) ($exception->errorInfo[2] ?? ''),
                'uq_usuario_correo_ci',
            )) {
            throw ValidationException::withMessages([
                'correo' => 'Este correo electrónico ya está registrado.',
            ]);
        }
    }
}
