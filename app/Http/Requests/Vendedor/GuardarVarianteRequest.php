<?php

namespace App\Http\Requests\Vendedor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarVarianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->rol, ['VENDEDOR', 'ADMINISTRADOR'], true)
            && (int) $this->user()->fresh()->estado === 1;
    }

    public function rules(): array
    {
        $esAltaProducto = $this->route('producto') === null;
        $esActualizacion = $this->route('variante') !== null;
        $esAdministrador = $this->user()?->fresh()->rol === 'ADMINISTRADOR';

        return [
            'producto' => [
                $esAltaProducto ? 'required' : 'prohibited',
                'array',
            ],
            'producto.nombre' => [
                Rule::requiredIf($esAltaProducto),
                'string',
                'max:160',
            ],
            'producto.modelo' => ['nullable', 'string', 'max:120'],
            'producto.descripcion' => ['nullable', 'string'],
            'producto.id_categoria_producto' => [
                Rule::requiredIf($esAltaProducto),
                'integer',
                'min:1',
                'max:32767',
                'exists:categoria_producto,id',
            ],
            'nombre' => ['required', 'string', 'max:160'],
            'codigo' => ['required', 'string', 'max:80'],
            'calidad' => ['nullable', 'string', 'max:100'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'descripcion' => ['nullable', 'string'],
            'stock_minimo' => [
                $esAdministrador ? 'nullable' : 'prohibited',
                'integer',
                'min:0',
                'max:2147483647',
            ],
            'stock_inicial' => [
                $esActualizacion ? 'prohibited' : 'nullable',
                'integer',
                'min:0',
                'max:2147483647',
            ],
            'id_marca' => [
                'required',
                'integer',
                'min:1',
                'max:32767',
                'exists:marca,id',
            ],
            'especificaciones' => ['sometimes', 'array'],
            'especificaciones.*' => ['nullable', 'string'],
            'compatibilidad' => [
                $esAltaProducto ? 'sometimes' : 'prohibited',
                'array',
            ],
            'compatibilidad.*' => [
                'integer',
                'min:1',
                'max:32767',
                'distinct',
                'exists:equipo,id',
            ],
            'imagenes' => ['sometimes', 'array', 'max:5'],
            'imagenes.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'imagenes_eliminar' => ['sometimes', 'array'],
            'imagenes_eliminar.*' => ['integer', 'min:1'],
        ];
    }
}
