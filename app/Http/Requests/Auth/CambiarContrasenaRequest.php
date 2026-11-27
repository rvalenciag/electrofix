<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class CambiarContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'contrasena_actual' => ['required', 'string'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('contrasena_actual')
                    || ! $this->filled('contrasena_actual')) {
                    return;
                }

                if (! Hash::check(
                    $this->input('contrasena_actual'),
                    $this->user()->contrasena,
                )) {
                    $validator->errors()->add(
                        'contrasena_actual',
                        'La contraseña actual no es correcta.',
                    );
                }
            },
        ];
    }
}
