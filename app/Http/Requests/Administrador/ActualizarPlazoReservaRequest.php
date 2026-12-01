<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarPlazoReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user()?->fresh();

        return $usuario?->rol === 'ADMINISTRADOR'
            && (int) $usuario->estado === 1;
    }

    public function rules(): array
    {
        return [
            'plazo_vigencia_reserva' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
        ];
    }
}
