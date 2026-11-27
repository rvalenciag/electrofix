<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class ActualizarPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->rol, ['CLIENTE', 'ADMINISTRADOR'], true);
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100', 'not_regex:/^\s*$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'not_regex:/^\s*$/u'],
            'correo' => ['required', 'string', 'email', 'max:254'],
            'telefono' => ['required', 'string', 'max:25'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('correo')) {
                    return;
                }

                $duplicado = DB::table('usuario')
                    ->whereRaw('lower(correo) = lower(?)', [$this->input('correo')])
                    ->where('id', '<>', $this->user()->id)
                    ->exists();

                if ($duplicado) {
                    $validator->errors()->add(
                        'correo',
                        'Este correo electrónico ya está registrado.',
                    );
                }
            },
        ];
    }
}
