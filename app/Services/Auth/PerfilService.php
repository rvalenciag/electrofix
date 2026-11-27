<?php

namespace App\Services\Auth;

use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PerfilService
{
    public function consultar(Usuario $usuario): Usuario
    {
        return $usuario->fresh();
    }

    /**
     * @param  array{nombres: string, apellidos: string, correo: string, telefono: string}  $datos
     */
    public function actualizar(Usuario $usuario, array $datos): Usuario
    {
        try {
            $usuario->forceFill([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'correo' => $datos['correo'],
                'telefono' => $datos['telefono'],
            ])->save();
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23505'
                && str_contains(
                    (string) ($exception->errorInfo[2] ?? ''),
                    'uq_usuario_correo_ci',
                )) {
                throw ValidationException::withMessages([
                    'correo' => 'Este correo electrónico ya está registrado.',
                ]);
            }

            throw $exception;
        }

        return $usuario->fresh();
    }

    public function cambiarContrasena(Usuario $usuario, string $contrasena): void
    {
        $usuario->forceFill([
            'contrasena' => Hash::make($contrasena),
        ])->save();
    }
}
