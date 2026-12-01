<?php

namespace App\Http\Requests\Vendedor;

use Illuminate\Foundation\Http\FormRequest;

class GuardarProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->rol, ['VENDEDOR', 'ADMINISTRADOR'], true)
            && (int) $this->user()->fresh()->estado === 1;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:160'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
            'compatibilidad' => ['sometimes', 'array'],
            'compatibilidad_enviada' => ['sometimes', 'accepted'],
            'compatibilidad.*' => [
                'integer',
                'min:1',
                'max:32767',
                'distinct',
                'exists:equipo,id',
            ],
        ];
    }
}
