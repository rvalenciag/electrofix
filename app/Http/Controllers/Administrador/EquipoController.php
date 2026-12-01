<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrador\GuardarEquipoRequest;
use App\Services\Administrador\EquipoService;
use App\Services\Administrador\MarcaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipoController extends Controller
{
    public function index(
        Request $request,
        EquipoService $equipoService,
        MarcaService $marcaService,
    ): View {
        $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'marca' => ['nullable', 'integer', 'exists:marca,id'],
            'uso' => ['nullable', 'in:todos,con_equipos,sin_equipos'],
            'por_pagina' => ['sometimes', 'integer', 'in:10,15,20'],
        ]);

        $tab = $request->query('tab') === 'marcas' ? 'marcas' : 'equipos';
        $buscar = trim((string) $request->query('buscar', ''));
        $marcaId = $request->integer('marca') ?: null;
        $uso = in_array($request->query('uso'), ['con_equipos', 'sin_equipos'], true)
            ? (string) $request->query('uso')
            : 'todos';
        $porPagina = (int) $request->query('por_pagina', 10);

        $datos = $equipoService->datosPantalla($buscar, $marcaId, $tab, $porPagina);

        return view('administrador.equipos.index', [
            ...$datos,
            'listaMarcas' => $tab === 'marcas'
                ? $marcaService->datosPantalla($buscar, $uso, $porPagina)['marcas']
                : null,
            'tab' => $tab,
            'buscar' => $buscar,
            'marcaSeleccionada' => $marcaId,
            'uso' => $uso,
            'porPagina' => $porPagina,
            'mostrarNuevoEquipo' => $request->boolean('nuevo_equipo'),
            'editarEquipoId' => $request->integer('editar_equipo') ?: null,
            'confirmarEquipoId' => $request->integer('confirmar_equipo') ?: null,
            'mostrarNuevaMarca' => $request->boolean('nueva_marca'),
            'editarMarcaId' => $request->integer('editar_marca') ?: null,
            'confirmarMarcaId' => $request->integer('confirmar_marca') ?: null,
        ]);
    }

    public function store(
        GuardarEquipoRequest $request,
        EquipoService $equipoService,
    ): RedirectResponse {
        $equipoService->crear($request->validated());

        return redirect()
            ->route('admin.equipos-marcas.index', ['tab' => 'equipos'])
            ->with('status', 'El equipo se registró correctamente.');
    }

    public function update(
        GuardarEquipoRequest $request,
        int $equipo,
        EquipoService $equipoService,
    ): RedirectResponse {
        $equipoService->actualizar($equipo, $request->validated());

        return redirect()
            ->route('admin.equipos-marcas.index', ['tab' => 'equipos'])
            ->with('status', 'El equipo se actualizó correctamente.');
    }

    public function destroy(int $equipo, EquipoService $equipoService): RedirectResponse
    {
        $equipoService->eliminar($equipo);

        return redirect()
            ->route('admin.equipos-marcas.index', ['tab' => 'equipos'])
            ->with('status', 'El equipo se eliminó correctamente.');
    }
}
