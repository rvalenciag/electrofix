<?php

namespace App\Http\Requests\Vendedor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarVentaPosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'metodo_pago' => ['required', Rule::in(['EFECTIVO', 'QR'])],
            'confirmar_pago' => ['required', 'accepted'],
            'revision' => ['required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/'],
            'nonce' => ['required', 'uuid'],
        ];
    }
}
