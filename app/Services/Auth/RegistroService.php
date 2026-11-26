<?php

namespace App\Services\Auth;

use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegistroService
{
    /**
     * @param  array{
     *     nombres: string,
     *     apellidos: string,
     *     correo: string,
     *     telefono: string,
     *     contrasena: string
     * }  $datos
     */
    public function registrar(array $datos): Usuario
    {
        try {
            return Usuario::query()->create([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'correo' => $datos['correo'],
                'telefono' => $datos['telefono'],
                'contrasena' => Hash::make($datos['contrasena']),
                'rol' => 'CLIENTE',
                'estado' => 1,
            ]);
        } catch (QueryException $exception) {
            if ($this->esColisionDeCorreo($exception)) {
                throw ValidationException::withMessages([
                    'correo' => 'Este correo electrónico ya está registrado.',
                ]);
            }

            throw $exception;
        }
    }

    private function esColisionDeCorreo(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23505'
            && str_contains(
                (string) ($exception->errorInfo[2] ?? ''),
                'uq_usuario_correo_ci',
            );
    }
}
