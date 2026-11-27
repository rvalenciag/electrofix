<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCampoCategoriaRequest extends FormRequest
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
            'tipo_dato' => [
                'required',
                Rule::in(['TEXTO', 'ENTERO', 'DECIMAL', 'BOOLEANO', 'FECHA']),
            ],
            'unidad' => ['nullable', 'string', 'max:40'],
            'obligatorio' => ['required', 'boolean'],
            'orden' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre del campo.',
            'nombre.max' => 'El nombre del campo no puede superar 100 caracteres.',
            'tipo_dato.required' => 'Selecciona un tipo de dato.',
            'tipo_dato.in' => 'El tipo de dato seleccionado no es válido.',
            'unidad.max' => 'La unidad no puede superar 40 caracteres.',
            'obligatorio.required' => 'Indica si el campo es obligatorio.',
            'obligatorio.boolean' => 'El valor de obligatoriedad no es válido.',
            'orden.required' => 'Ingresa el orden de visualización.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden debe ser al menos 1.',
        ];
    }
}
