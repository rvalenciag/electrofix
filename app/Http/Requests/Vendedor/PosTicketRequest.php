<?php

namespace App\Http\Requests\Vendedor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PosTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'accion' => ['required', Rule::in(['agregar', 'actualizar', 'quitar', 'vaciar', 'cliente', 'metodo'])],
            'variante_id' => [
                Rule::requiredIf(in_array($this->input('accion'), ['agregar', 'actualizar', 'quitar'], true)),
                'nullable',
                'integer',
                'min:1',
            ],
            'cantidad' => [
                Rule::requiredIf(in_array($this->input('accion'), ['agregar', 'actualizar'], true)),
                'nullable',
                'integer',
                'min:1',
                'max:2147483647',
            ],
            'codigo_cliente' => ['nullable', 'string', 'max:80'],
            'metodo_pago' => [
                Rule::requiredIf($this->input('accion') === 'metodo'),
                'nullable',
                Rule::in(['EFECTIVO', 'QR']),
            ],
        ];
    }
}
