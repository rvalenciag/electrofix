<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();
        $rol = $usuario?->fresh()->rol;

        if ($rol === 'ADMINISTRADOR' && in_array('VENDEDOR', $roles, true)) {
            return $next($request);
        }

        abort_unless($rol !== null && in_array($rol, $roles, true), 403);

        return $next($request);
    }
}
