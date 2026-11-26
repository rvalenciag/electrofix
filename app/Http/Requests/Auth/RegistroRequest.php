<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'string', 'email', 'max:254'],
            'telefono' => ['required', 'string', 'max:25'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('correo')) {
                    return;
                }

                $correoExiste = DB::table('usuario')
                    ->whereRaw('lower(correo) = lower(?)', [$this->input('correo')])
                    ->exists();

                if ($correoExiste) {
                    $validator->errors()->add(
                        'correo',
                        'Este correo electrónico ya está registrado.',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'nombres.required' => 'Ingresa tus nombres.',
            'nombres.max' => 'Los nombres no pueden superar los 100 caracteres.',
            'apellidos.required' => 'Ingresa tus apellidos.',
            'apellidos.max' => 'Los apellidos no pueden superar los 100 caracteres.',
            'correo.required' => 'Ingresa tu correo electrónico.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.max' => 'El correo no puede superar los 254 caracteres.',
            'telefono.required' => 'Ingresa tu teléfono.',
            'telefono.max' => 'El teléfono no puede superar los 25 caracteres.',
            'contrasena.required' => 'Ingresa una contraseña.',
            'contrasena.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'contrasena.confirmed' => 'La confirmación de contraseña no coincide.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'correo' => 'correo electrónico',
            'telefono' => 'teléfono',
            'contrasena' => 'contraseña',
        ];
    }
}
