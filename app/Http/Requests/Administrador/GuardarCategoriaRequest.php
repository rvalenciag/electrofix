<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'ADMINISTRADOR'
            && (int) $this->user()->fresh()->estado === 1;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'id_categoria_padre' => [
                'nullable',
                'integer',
                Rule::exists('categoria_producto', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre de la categoría.',
            'nombre.max' => 'El nombre de la categoría no puede superar 100 caracteres.',
            'id_categoria_padre.exists' => 'La categoría superior seleccionada no existe.',
        ];
    }
}
