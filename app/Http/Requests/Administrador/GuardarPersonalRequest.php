<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

abstract class GuardarPersonalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'ADMINISTRADOR';
    }

    protected function validarCorreoDisponible(Validator $validator, ?int $exceptoId): void
    {
        if ($validator->errors()->has('correo')) {
            return;
        }

        $consulta = DB::table('usuario')
            ->whereRaw('lower(correo) = lower(?)', [$this->input('correo')]);

        if ($exceptoId !== null) {
            $consulta->where('id', '<>', $exceptoId);
        }

        if ($consulta->exists()) {
            $validator->errors()->add('correo', 'Este correo electrónico ya está registrado.');
        }
    }
}
