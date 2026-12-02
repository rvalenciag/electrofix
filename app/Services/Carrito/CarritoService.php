<?php

namespace App\Services\Carrito;

use App\Services\Inventario\InventarioService;
use App\Support\ImagenProducto;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CarritoService
{
    private const CLAVE = 'tienda.carrito';

    public function __construct(private readonly InventarioService $inventario) {}

    public function datos(Request $request): array
    {
        $lineas = $this->lineas($request);
        $variantes = $this->inventario->consultaDisponibilidad()
            ->with(['producto', 'marca', 'imagenes'])
            ->whereIn('variante_producto.id', $lineas->keys())
            ->get()
            ->keyBy('id');
        $items = [];
        $totalCentavos = 0;

        foreach ($lineas as $varianteId => $cantidad) {
            $variante = $variantes->get($varianteId);

            if (! $variante) {
                $items[] = $this->lineaNoDisponible((int) $varianteId, $cantidad);

                continue;
            }

            $disponibilidadIncierta = (bool) $variante->qr_inicial_vencido;
            $disponibles = (int) $variante->unidades_disponibles;
            $activa = $variante->estado === 'ACTIVO'
                && $variante->producto?->estado === 'ACTIVO';
            $estado = ! $activa
                ? 'inactiva'
                : ($disponibilidadIncierta
                    ? 'revision'
                    : ($disponibles < $cantidad ? 'insuficiente' : 'disponible'));
            $precioCentavos = $this->aCentavos((string) $variante->precio);
            $subtotalCentavos = $precioCentavos * $cantidad;
            $totalCentavos += $subtotalCentavos;
            $items[] = [
                'id' => (int) $varianteId,
                'producto_id' => (int) $variante->id_producto,
                'nombre' => $variante->nombre,
                'producto' => $variante->producto?->nombre ?? 'Producto no disponible',
                'codigo' => $variante->codigo,
                'imagen' => ImagenProducto::url($variante->imagenes->first()?->ruta_url),
                'cantidad' => $cantidad,
                'precio_centavos' => $precioCentavos,
                'subtotal_centavos' => $subtotalCentavos,
                'precio' => $this->formatear($precioCentavos),
                'subtotal' => $this->formatear($subtotalCentavos),
                'precio_texto' => $this->formatearVista($precioCentavos),
                'subtotal_texto' => $this->formatearVista($subtotalCentavos),
                'disponibles' => max(0, $disponibles),
                'estado' => $estado,
                'mensaje' => match ($estado) {
                    'inactiva' => 'Esta variante ya no está disponible.',
                    'revision' => 'Disponibilidad en revisión; no se puede confirmar ahora.',
                    'insuficiente' => 'La disponibilidad actual no alcanza para esta cantidad.',
                    default => '',
                },
            ];
        }

        return [
            'items' => $items,
            'cantidad' => $lineas->sum(),
            'total_centavos' => $totalCentavos,
            'total' => $this->formatear($totalCentavos),
            'total_texto' => $this->formatearVista($totalCentavos),
        ];
    }

    public function agregar(Request $request, int $varianteId, int $cantidad): array
    {
        $lineas = $this->lineas($request);
        $total = ($lineas->get($varianteId, 0)) + $cantidad;
        $this->validarDisponibilidad($varianteId, $total);
        $lineas->put($varianteId, $total);
        $this->guardar($request, $lineas);

        return $this->datos($request);
    }

    public function actualizar(Request $request, int $varianteId, int $cantidad): array
    {
        $lineas = $this->lineas($request);

        if (! $lineas->has($varianteId)) {
            abort(404);
        }

        $this->validarDisponibilidad($varianteId, $cantidad);
        $lineas->put($varianteId, $cantidad);
        $this->guardar($request, $lineas);

        return $this->datos($request);
    }

    public function eliminar(Request $request, int $varianteId): array
    {
        $lineas = $this->lineas($request);
        $lineas->forget($varianteId);
        $this->guardar($request, $lineas);

        return $this->datos($request);
    }

    private function validarDisponibilidad(int $varianteId, int $cantidad): void
    {
        $variante = $this->inventario->consultaDisponibilidad()
            ->where('variante_producto.id', $varianteId)
            ->where('variante_producto.estado', 'ACTIVO')
            ->whereHas('producto', fn ($producto) => $producto->where('estado', 'ACTIVO'))
            ->first();

        if (! $variante) {
            throw ValidationException::withMessages([
                'variante' => 'La variante seleccionada ya no está disponible.',
            ]);
        }

        if ($variante->qr_inicial_vencido) {
            throw ValidationException::withMessages([
                'cantidad' => 'La disponibilidad está en revisión. Inténtalo nuevamente más tarde.',
            ]);
        }

        $disponibles = (int) $variante->unidades_disponibles;

        if ($disponibles <= 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'La variante está agotada.',
            ]);
        }

        if ($cantidad > $disponibles) {
            throw ValidationException::withMessages([
                'cantidad' => "Solo hay {$disponibles} unidades disponibles.",
            ]);
        }
    }

    private function lineas(Request $request): Collection
    {
        $carrito = $request->session()->get(self::CLAVE, []);
        $usuarioId = $request->user()->getAuthIdentifier();

        if (($carrito['cliente_id'] ?? null) !== $usuarioId) {
            return collect();
        }

        return collect($carrito['lineas'] ?? [])
            ->filter(fn ($cantidad, $id) => ctype_digit((string) $id) && is_int($cantidad) && $cantidad > 0)
            ->mapWithKeys(fn ($cantidad, $id) => [(int) $id => $cantidad]);
    }

    private function guardar(Request $request, Collection $lineas): void
    {
        if ($lineas->isEmpty()) {
            $request->session()->forget(self::CLAVE);

            return;
        }

        $request->session()->put(self::CLAVE, [
            'cliente_id' => $request->user()->getAuthIdentifier(),
            'lineas' => $lineas->all(),
        ]);
    }

    private function aCentavos(string $precio): int
    {
        [$unidades, $decimales] = array_pad(explode('.', $precio, 2), 2, '00');

        return ((int) $unidades * 100) + (int) str_pad(substr($decimales, 0, 2), 2, '0');
    }

    private function formatear(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }

    private function formatearVista(int $centavos): string
    {
        $importe = number_format($centavos / 100, 2, ',', '.');

        return str_ends_with($importe, ',00')
            ? substr($importe, 0, -3)
            : $importe;
    }

    private function lineaNoDisponible(int $varianteId, int $cantidad): array
    {
        return [
            'id' => $varianteId,
            'producto_id' => null,
            'nombre' => 'Variante no disponible',
            'producto' => 'Producto no disponible',
            'codigo' => '',
            'imagen' => null,
            'cantidad' => $cantidad,
            'precio_centavos' => 0,
            'subtotal_centavos' => 0,
            'precio' => '0.00',
            'subtotal' => '0.00',
            'precio_texto' => '0',
            'subtotal_texto' => '0',
            'disponibles' => 0,
            'estado' => 'inactiva',
            'mensaje' => 'Esta variante ya no está disponible.',
        ];
    }
}
