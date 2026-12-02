<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\IniciarSesionRequest;
use App\Services\Auth\SesionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SesionController extends Controller
{
    public function create(): View
    {
        return view('auth.iniciar_sesion');
    }

    public function store(
        IniciarSesionRequest $request,
        SesionService $sesionService,
    ): RedirectResponse {
        $resultado = $sesionService->iniciar(
            $request->validated('correo'),
            $request->validated('contrasena'),
        );

        if ($resultado === SesionService::CREDENCIALES_INVALIDAS) {
            return back()
                ->withErrors(['credenciales' => 'El correo o la contraseña no son correctos.'])
                ->onlyInput('correo');
        }

        if ($resultado === SesionService::CUENTA_INACTIVA) {
            return back()
                ->withErrors(['credenciales' => 'Tu cuenta no está habilitada.'])
                ->onlyInput('correo');
        }

        $request->session()->regenerate();

        $rutaDestino = Auth::guard('web')->user()->rol === 'CLIENTE'
            ? 'tienda.catalogo.index'
            : 'vendedor.pos.index';

        return redirect()->route($rutaDestino);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('sesion.create')
            ->with('status', 'Tu sesión se cerró correctamente.');
    }
}
