<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Validation\Validator;

class ActualizarPersonalRequest extends GuardarPersonalRequest
{
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100', 'not_regex:/^\s*$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'not_regex:/^\s*$/u'],
            'correo' => ['required', 'string', 'email', 'max:254'],
            'telefono' => ['required', 'string', 'max:25'],
            'contrasena' => ['nullable', 'string', 'min:8'],
            'rol' => ['required', 'in:VENDEDOR,ADMINISTRADOR'],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validarCorreoDisponible(
                $validator,
                (int) $this->route('usuario'),
            ),
        ];
    }
}
