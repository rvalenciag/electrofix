<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;

class GuardarEquipoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $datos = [];

        foreach (['nombre', 'modelo'] as $campo) {
            if (is_string($this->input($campo))) {
                $datos[$campo] = trim($this->input($campo));
            }
        }

        if (array_key_exists('modelo', $datos) && $datos['modelo'] === '') {
            $datos['modelo'] = null;
        }

        $this->merge($datos);
    }

    public function authorize(): bool
    {
        return $this->user()?->rol === 'ADMINISTRADOR'
            && (int) $this->user()->fresh()->estado === 1;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'id_marca' => [
                'bail',
                'required',
                'integer',
                'between:1,32767',
                'exists:marca,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre del equipo.',
            'nombre.max' => 'El nombre del equipo no puede superar 120 caracteres.',
            'modelo.max' => 'El modelo no puede superar 120 caracteres.',
            'id_marca.required' => 'Selecciona una marca.',
            'id_marca.between' => 'Selecciona una marca válida.',
            'id_marca.exists' => 'La marca seleccionada ya no existe.',
            'id_marca.integer' => 'Selecciona una marca válida.',
        ];
    }
}
