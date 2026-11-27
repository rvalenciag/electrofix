<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActualizarPerfilRequest;
use App\Http\Requests\Auth\CambiarContrasenaRequest;
use App\Services\Auth\PerfilService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function show(PerfilService $perfilService): View
    {
        $usuario = $perfilService->consultar(auth()->user());
        $puedeEditar = in_array($usuario->rol, ['CLIENTE', 'ADMINISTRADOR'], true);

        $vista = $usuario->rol === 'CLIENTE'
            ? 'auth.perfil'
            : 'auth.perfil_interno';

        return view($vista, compact('usuario', 'puedeEditar'));
    }

    public function update(
        ActualizarPerfilRequest $request,
        PerfilService $perfilService,
    ): RedirectResponse {
        $perfilService->actualizar(
            $request->user(),
            $request->safe()->only(['nombres', 'apellidos', 'correo', 'telefono']),
        );

        return redirect()
            ->route('perfil.show')
            ->with('status', 'Tus datos personales se actualizaron correctamente.');
    }

    public function updateContrasena(
        CambiarContrasenaRequest $request,
        PerfilService $perfilService,
    ): RedirectResponse {
        $perfilService->cambiarContrasena(
            $request->user(),
            $request->validated('contrasena'),
        );

        return redirect()
            ->route('perfil.show')
            ->with('status', 'Tu contraseña se actualizó correctamente.');
    }
}
