<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;

class GuardarMarcaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nombre'))) {
            $this->merge([
                'nombre' => trim($this->input('nombre')),
            ]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->rol === 'ADMINISTRADOR'
            && (int) $this->user()->fresh()->estado === 1;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre de la marca.',
            'nombre.max' => 'El nombre de la marca no puede superar 100 caracteres.',
        ];
    }
}
