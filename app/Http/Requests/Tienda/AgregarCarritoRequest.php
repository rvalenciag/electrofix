<?php

namespace App\Http\Requests\Tienda;

use Illuminate\Foundation\Http\FormRequest;

class AgregarCarritoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user()?->fresh();

        return $usuario?->rol === 'CLIENTE' && (int) $usuario->estado === 1;
    }

    public function rules(): array
    {
        return [
            'variante' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }
}
