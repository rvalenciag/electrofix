<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administrador\ActualizarPersonalRequest;
use App\Http\Requests\Administrador\RegistrarPersonalRequest;
use App\Services\Administrador\PersonalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonalController extends Controller
{
    public function index(Request $request, PersonalService $personalService): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'rol' => ['nullable', 'in:todos,VENDEDOR,ADMINISTRADOR'],
            'estado' => ['nullable', 'in:todos,1,0'],
            'por_pagina' => ['nullable', 'integer', 'in:10,15,20'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('administrador.personal.index', [
            ...$personalService->listar($filtros),
            'mostrarRegistro' => $request->boolean('registrar'),
            'editarPersonalId' => $request->integer('editar') ?: null,
            'confirmarEstado' => $request->query('confirmar_estado'),
            'personalSeleccionado' => $request->integer('editar')
                ? $personalService->buscarPorId($request->integer('editar'))
                : null,
            'personalParaConfirmar' => $request->integer('confirmar_estado')
                ? $personalService->buscarPorId($request->integer('confirmar_estado'))
                : null,
        ]);
    }

    public function store(
        RegistrarPersonalRequest $request,
        PersonalService $personalService,
    ): RedirectResponse {
        $usuario = $personalService->registrar($request->validated());

        return redirect()
            ->route('admin.personal.index')
            ->with('status', "Se registró a {$usuario->nombres} {$usuario->apellidos}.");
    }

    public function update(
        ActualizarPersonalRequest $request,
        int $usuario,
        PersonalService $personalService,
    ): RedirectResponse {
        $personal = $personalService->actualizar($usuario, $request->validated());

        return redirect()
            ->route('admin.personal.index')
            ->with('status', "Se actualizaron los datos de {$personal->nombres} {$personal->apellidos}.");
    }

    public function activar(int $usuario, PersonalService $personalService): RedirectResponse
    {
        $personalService->activar($usuario);

        return redirect()
            ->route('admin.personal.index')
            ->with('status', 'La cuenta de personal se activó correctamente.');
    }

    public function desactivar(int $usuario, PersonalService $personalService): RedirectResponse
    {
        $personalService->desactivar($usuario);

        return redirect()
            ->route('admin.personal.index')
            ->with('status', 'La cuenta de personal se desactivó correctamente.');
    }
}
