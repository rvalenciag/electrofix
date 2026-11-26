<?php

namespace App\Services\Auth;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SesionService
{
    public const AUTENTICADO = 'autenticado';

    public const CREDENCIALES_INVALIDAS = 'credenciales_invalidas';

    public const CUENTA_INACTIVA = 'cuenta_inactiva';

    public function iniciar(string $correo, string $contrasena): string
    {
        $usuario = Usuario::query()
            ->whereRaw('lower(correo) = lower(?)', [$correo])
            ->first();

        if (! $usuario || ! Hash::check($contrasena, $usuario->contrasena)) {
            return self::CREDENCIALES_INVALIDAS;
        }

        if ($usuario->estado !== 1) {
            return self::CUENTA_INACTIVA;
        }

        Auth::guard('web')->login($usuario);

        return self::AUTENTICADO;
    }
}
