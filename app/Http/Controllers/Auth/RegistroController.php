<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroRequest;
use App\Services\Auth\RegistroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistroController extends Controller
{
    public function create(): View
    {
        return view('auth.registro');
    }

    public function store(
        RegistroRequest $request,
        RegistroService $registroService,
    ): RedirectResponse {
        $registroService->registrar($request->validated());

        return redirect()->route('sesion.create')
            ->with('status', 'Tu cuenta se creó correctamente. Ya puedes iniciar sesión.');
    }
}
