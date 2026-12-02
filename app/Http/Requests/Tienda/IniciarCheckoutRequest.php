<?php

namespace App\Http\Requests\Tienda;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class IniciarCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user()?->fresh();

        return $usuario?->rol === 'CLIENTE' && (int) $usuario->estado === 1;
    }

    public function rules(): array
    {
        return [
            'modalidad_compra' => ['required', 'in:DIRECTA,RESERVA'],
            'modalidad_entrega' => ['required', 'in:RETIRO,ENVIO'],
            'datos_envio' => ['nullable', 'string', 'max:2000', 'required_if:modalidad_entrega,ENVIO'],
            'nonce' => ['required', 'string', 'size:64', 'regex:/\A[0-9a-f]{64}\z/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('modalidad_compra') === 'RESERVA'
                && $this->input('modalidad_entrega') !== 'RETIRO') {
                $validator->errors()->add('modalidad_entrega', 'Las reservas están disponibles únicamente para retiro en tienda.');
            }

            if ($this->input('modalidad_entrega') === 'ENVIO'
                && trim((string) $this->input('datos_envio')) === '') {
                $validator->errors()->add('datos_envio', 'Indica una dirección válida para el envío.');
            }
        });
    }
}
