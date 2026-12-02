<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Services\Catalogo\CatalogoPublicoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoPublicoService $catalogo) {}

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:160'],
            'categoria' => ['nullable', 'integer', 'exists:categoria_producto,id'],
            'marca' => ['nullable', 'integer', 'exists:marca,id'],
            'equipo' => ['nullable', 'integer', 'exists:equipo,id'],
            'calidad' => ['nullable', 'string', 'max:100'],
            'precio_min' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'precio_max' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                Rule::when(
                    $request->filled('precio_min'),
                    ['gte:precio_min'],
                ),
            ],
            'disponibles' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $filtros['disponibles'] = $request->boolean('disponibles');

        return view('tienda.catalogo.index', $this->catalogo->listado($filtros));
    }

    public function show(Request $request, int $producto)
    {
        $datos = $request->validate([
            'variante' => ['nullable', 'integer', 'min:1'],
        ]);

        return view(
            'tienda.catalogo.show',
            $this->catalogo->detalle($producto, isset($datos['variante']) ? (int) $datos['variante'] : null),
        );
    }
}
