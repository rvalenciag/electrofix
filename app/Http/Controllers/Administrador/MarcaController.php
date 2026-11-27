<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrador\GuardarMarcaRequest;
use App\Services\Administrador\MarcaService;
use Illuminate\Http\RedirectResponse;

class MarcaController extends Controller
{
    public function store(
        GuardarMarcaRequest $request,
        MarcaService $marcaService,
    ): RedirectResponse {
        $marcaService->crear($request->validated());

        return redirect()
            ->route('admin.equipos-marcas.index', ['tab' => 'marcas'])
            ->with('status', 'La marca se registró correctamente.');
    }

    public function update(
        GuardarMarcaRequest $request,
        int $marca,
        MarcaService $marcaService,
    ): RedirectResponse {
        $marcaService->actualizar($marca, $request->validated());

        return redirect()
            ->route('admin.equipos-marcas.index', ['tab' => 'marcas'])
            ->with('status', 'La marca se actualizó correctamente.');
    }

    public function destroy(int $marca, MarcaService $marcaService): RedirectResponse
    {
        $marcaService->eliminar($marca);

        return redirect()
            ->route('admin.equipos-marcas.index', ['tab' => 'marcas'])
            ->with('status', 'La marca se eliminó correctamente.');
    }
}
