<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrador\GuardarCampoCategoriaRequest;
use App\Services\Administrador\CampoCategoriaService;
use Illuminate\Http\RedirectResponse;

class CampoCategoriaController extends Controller
{
    public function store(
        GuardarCampoCategoriaRequest $request,
        int $categoria,
        CampoCategoriaService $campoCategoriaService,
    ): RedirectResponse {
        $campoCategoriaService->crear(
            $categoria,
            $request->validated(),
        );

        return redirect()
            ->route('admin.categorias.index', ['categoria' => $categoria])
            ->with('status', 'El campo se agregó correctamente.');
    }

    public function update(
        GuardarCampoCategoriaRequest $request,
        int $categoria,
        int $campo,
        CampoCategoriaService $campoCategoriaService,
    ): RedirectResponse {
        $campoCategoriaService->actualizar(
            $categoria,
            $campo,
            $request->validated(),
        );

        return redirect()
            ->route('admin.categorias.index', ['categoria' => $categoria])
            ->with('status', 'El campo se actualizó correctamente.');
    }

    public function destroy(
        int $categoria,
        int $campo,
        CampoCategoriaService $campoCategoriaService,
    ): RedirectResponse {
        $campoCategoriaService->eliminar($categoria, $campo);

        return redirect()
            ->route('admin.categorias.index', ['categoria' => $categoria])
            ->with('status', 'El campo se eliminó correctamente.');
    }
}
