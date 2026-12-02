<?php

namespace App\Http\Requests\Vendedor;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarMovimientoInventarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user();

        return $usuario !== null
            && $usuario->estado === 1
            && in_array($usuario->rol, ['VENDEDOR', 'ADMINISTRADOR'], true);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $this->adaptarSolicitudAnterior();

        return [
            'unidades_recibidas' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'danadas_entrega' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'ajuste' => ['required', 'integer', 'min:-2147483648', 'max:2147483647'],
            'merma_existente' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'stock_minimo' => ['prohibited'],
            'motivo' => ['prohibited'],
            'tipo' => ['sometimes', 'prohibited'],
            'cantidad' => ['sometimes', 'prohibited'],
        ];
    }

    private function adaptarSolicitudAnterior(): void
    {
        if (! $this->exists('tipo') || ! $this->exists('cantidad')) {
            return;
        }

        $cantidad = filter_var($this->input('cantidad'), FILTER_VALIDATE_INT);

        if ($cantidad === false || $cantidad < 1) {
            return;
        }

        $datos = match ($this->input('tipo')) {
            'REPOSICION' => [
                'unidades_recibidas' => $cantidad,
                'danadas_entrega' => 0,
                'ajuste' => 0,
                'merma_existente' => 0,
            ],
            'AJUSTE' => [
                'unidades_recibidas' => 0,
                'danadas_entrega' => 0,
                'ajuste' => -$cantidad,
                'merma_existente' => 0,
            ],
            default => [],
        };

        if ($datos !== []) {
            $this->merge($datos);
            $this->request->remove('tipo');
            $this->request->remove('cantidad');
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.required' => 'Completa los cuatro campos de movimientos.',
            '*.integer' => 'Las cantidades deben ser números enteros.',
            '*.min' => 'La cantidad está fuera del rango permitido.',
            '*.max' => 'La cantidad está fuera del rango permitido.',
            'stock_minimo.prohibited' => 'No se permite modificar el stock mínimo desde inventario.',
            'motivo.prohibited' => 'El motivo se asigna automáticamente según la operación.',
            'tipo.prohibited' => 'Los movimientos se determinan por los campos informados.',
            'cantidad.prohibited' => 'Los movimientos se determinan por los campos informados.',
        ];
    }
}
