<?php

namespace App\Http\Requests\Administrador;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarStockMinimoRequest extends FormRequest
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
            'stock_minimo' => [
                'required',
                'integer',
                'min:0',
                'max:2147483647',
            ],
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:todos,sin_configurar,configurados'],
            'por_pagina' => ['nullable', 'integer', 'in:10,15,20'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
