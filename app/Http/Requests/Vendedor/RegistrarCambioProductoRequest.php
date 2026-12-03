<?php

namespace App\Http\Requests\Vendedor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarCambioProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'codigo_compra' => ['required', 'string', 'max:16'],
            'cambios' => ['required', 'array', 'min:1', 'max:100'],
            'cambios.*.id_detalle_compra' => ['required', 'integer', 'min:1'],
            'cambios.*.id_variante_reemplazo' => [
                'required',
                'integer',
                'min:1',
                'exists:variante_producto,id',
            ],
            'cambios.*.condicion_devuelto' => [
                'required',
                Rule::in(['APTO', 'DEFECTO_ORIGEN']),
            ],
            'metodo_pago' => ['nullable', Rule::in(['EFECTIVO', 'QR'])],
            'monto_recibido' => [
                'nullable',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'regex:/\A\d+(?:\.\d{1,2})?\z/',
            ],
            'pago_verificado' => ['sometimes', Rule::in(['1'])],
            'observacion' => ['nullable', 'string', 'max:500'],
            'nonce' => ['required', 'uuid'],
        ];
    }
}
