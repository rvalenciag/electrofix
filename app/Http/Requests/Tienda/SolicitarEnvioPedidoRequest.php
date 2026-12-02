<?php

namespace App\Http\Requests\Tienda;

use Illuminate\Foundation\Http\FormRequest;

class SolicitarEnvioPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'CLIENTE'
            && (int) $this->user()->estado === 1;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('direccion'))) {
            $this->merge([
                'direccion' => trim($this->input('direccion')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'direccion' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'direccion.required' => 'Indica la dirección donde se coordinará la entrega.',
            'direccion.max' => 'La dirección no puede superar los 2000 caracteres.',
        ];
    }
}
