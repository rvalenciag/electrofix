<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrador\GuardarCategoriaRequest;
use App\Services\Administrador\CategoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(Request $request, CategoriaService $categoriaService): View
    {
        $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_campo' => ['nullable', 'string', 'max:100'],
        ]);

        $buscar = trim((string) $request->query('buscar', ''));
        $buscarCampo = trim((string) $request->query('buscar_campo', ''));
        $categoriaId = $request->integer('categoria') ?: null;

        return view('administrador.categorias.index', [
            ...$categoriaService->datosPantalla($buscar, $categoriaId, $buscarCampo),
            'buscar' => $buscar,
            'buscarCampo' => $buscarCampo,
            'mostrarNuevaCategoria' => $request->boolean('nueva_categoria'),
            'editarCategoriaId' => $request->integer('editar_categoria') ?: null,
            'confirmarCategoriaId' => $request->integer('confirmar_categoria') ?: null,
            'editarCampoId' => $request->integer('editar_campo') ?: null,
            'confirmarCampoId' => $request->integer('confirmar_campo') ?: null,
        ]);
    }

    public function store(
        GuardarCategoriaRequest $request,
        CategoriaService $categoriaService,
    ): RedirectResponse {
        $categoria = $categoriaService->crear($request->validated());

        return redirect()
            ->route('admin.categorias.index', ['categoria' => $categoria->id])
            ->with('status', 'La categoría se creó correctamente.');
    }

    public function update(
        GuardarCategoriaRequest $request,
        int $categoria,
        CategoriaService $categoriaService,
    ): RedirectResponse {
        $categoriaActualizada = $categoriaService->actualizar(
            $categoria,
            $request->validated(),
        );

        return redirect()
            ->route('admin.categorias.index', ['categoria' => $categoriaActualizada->id])
            ->with('status', 'La categoría se actualizó correctamente.');
    }

    public function destroy(int $categoria, CategoriaService $categoriaService): RedirectResponse
    {
        $categoriaService->eliminar($categoria);

        return redirect()
            ->route('admin.categorias.index')
            ->with('status', 'La categoría se eliminó correctamente.');
    }
}
