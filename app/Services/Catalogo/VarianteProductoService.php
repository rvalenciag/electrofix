<?php

namespace App\Services\Catalogo;

use App\Models\CampoCategoria;
use App\Models\CategoriaProducto;
use App\Models\ImagenVariante;
use App\Models\Producto;
use App\Models\VarianteProducto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class VarianteProductoService
{
    public function __construct(
        private readonly CatalogoService $catalogoService,
        private readonly ImagenVarianteService $imagenService,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crearProductoConVariante(array $datos): VarianteProducto
    {
        $productoDatos = $datos['producto'];
        $categoriaId = (int) $productoDatos['id_categoria_producto'];
        $rutasNuevas = [];

        try {
            return DB::transaction(function () use (
                $datos,
                $productoDatos,
                $categoriaId,
                &$rutasNuevas,
            ): VarianteProducto {
                [$categoria, $campos] = $this->bloquearCategoriaYCampos($categoriaId);
                $valores = $this->validarEspecificaciones(
                    $campos,
                    $datos['especificaciones'] ?? [],
                    [],
                    true,
                );

                $producto = Producto::query()->create([
                    'nombre' => trim($productoDatos['nombre']),
                    'modelo' => trim((string) ($productoDatos['modelo'] ?? '')) ?: null,
                    'descripcion' => trim((string) ($productoDatos['descripcion'] ?? '')) ?: null,
                    'estado' => 'ACTIVO',
                    'id_categoria_producto' => $categoria->id,
                ]);

                $variante = $this->crearVariante($producto->id, $datos);
                $this->guardarValores($variante->id, $valores);
                $this->catalogoService->guardarCompatibilidades(
                    $producto->id,
                    $datos['compatibilidad'] ?? [],
                );
                $rutasNuevas = $this->guardarImagenes(
                    $variante,
                    $datos['imagenes'] ?? [],
                    $rutasNuevas,
                );
                $this->registrarStockInicial($variante, $datos);
                $this->registrarAuditoria(
                    'CREAR_PRODUCTO_VARIANTE',
                    "Producto {$producto->id} «{$producto->nombre}», "
                        ."variante {$variante->id} «{$variante->nombre}».",
                );

                return $variante->fresh([
                    'producto.categoria',
                    'marca',
                    'imagenes',
                ]);
            });
        } catch (Throwable $exception) {
            $this->imagenService->eliminarNuevas($rutasNuevas);
            $this->convertirErrorDeCatalogo($exception);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function agregarVariante(int $productoId, array $datos): VarianteProducto
    {
        $productoInicial = Producto::query()->findOrFail($productoId);
        $rutasNuevas = [];

        try {
            return DB::transaction(function () use (
                $productoId,
                $productoInicial,
                $datos,
                &$rutasNuevas,
            ): VarianteProducto {
                [$categoria, $campos] = $this->bloquearCategoriaYCampos(
                    (int) $productoInicial->id_categoria_producto,
                );
                $producto = Producto::query()
                    ->whereKey($productoId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $producto->id_categoria_producto !== (int) $categoria->id) {
                    throw ValidationException::withMessages([
                        'producto' => 'La categoría del producto cambió. Actualiza el formulario.',
                    ]);
                }

                $valores = $this->validarEspecificaciones(
                    $campos,
                    $datos['especificaciones'] ?? [],
                    [],
                    true,
                );
                $variante = $this->crearVariante($producto->id, $datos);
                $this->guardarValores($variante->id, $valores);
                $rutasNuevas = $this->guardarImagenes(
                    $variante,
                    $datos['imagenes'] ?? [],
                    $rutasNuevas,
                );
                $this->registrarStockInicial($variante, $datos);
                $this->registrarAuditoria(
                    'CREAR_VARIANTE',
                    "Variante {$variante->id} «{$variante->nombre}» "
                        ."agregada al producto {$producto->id}.",
                );

                return $variante->fresh([
                    'producto.categoria',
                    'marca',
                    'imagenes',
                ]);
            });
        } catch (Throwable $exception) {
            $this->imagenService->eliminarNuevas($rutasNuevas);
            $this->convertirErrorDeCatalogo($exception);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(
        int $productoId,
        int $varianteId,
        array $datos,
    ): VarianteProducto {
        $productoInicial = Producto::query()->findOrFail($productoId);
        $rutasNuevas = [];
        $rutasAntiguas = [];

        try {
            $variante = DB::transaction(function () use (
                $productoId,
                $varianteId,
                $productoInicial,
                $datos,
                &$rutasNuevas,
                &$rutasAntiguas,
            ): VarianteProducto {
                [$categoria, $campos] = $this->bloquearCategoriaYCampos(
                    (int) $productoInicial->id_categoria_producto,
                );
                $producto = Producto::query()
                    ->whereKey($productoId)
                    ->lockForUpdate()
                    ->firstOrFail();
                $variante = VarianteProducto::query()
                    ->where('id_producto', $producto->id)
                    ->whereKey($varianteId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $producto->id_categoria_producto !== (int) $categoria->id) {
                    throw ValidationException::withMessages([
                        'producto' => 'La categoría del producto cambió. Actualiza el formulario.',
                    ]);
                }

                $especificaciones = $this->prepararActualizacionEspecificaciones(
                    $variante->id,
                    $campos,
                    $datos['especificaciones'] ?? [],
                    array_key_exists('especificaciones', $datos),
                );

                $cambiosVariante = [
                    'codigo' => trim($datos['codigo']),
                    'nombre' => trim($datos['nombre']),
                    'calidad' => trim((string) ($datos['calidad'] ?? '')) ?: null,
                    'precio' => $datos['precio'],
                    'descripcion' => trim((string) ($datos['descripcion'] ?? '')) ?: null,
                    'id_marca' => (int) $datos['id_marca'],
                ];

                if (array_key_exists('stock_minimo', $datos)) {
                    $cambiosVariante['stock_minimo'] = (int) $datos['stock_minimo'];
                }

                $variante->fill($cambiosVariante);
                $variante->save();

                if ($especificaciones !== null) {
                    $this->guardarValores($variante->id, $especificaciones);
                }

                $rutasAntiguas = $this->actualizarImagenes(
                    $variante,
                    $datos['imagenes'] ?? [],
                    array_map('intval', $datos['imagenes_eliminar'] ?? []),
                    $rutasNuevas,
                );

                $this->registrarAuditoria(
                    'ACTUALIZAR_VARIANTE',
                    "Variante {$variante->id} «{$variante->nombre}» "
                        ."del producto {$producto->id}.",
                );

                return $variante->fresh([
                    'producto.categoria',
                    'marca',
                    'imagenes',
                ]);
            });
        } catch (Throwable $exception) {
            $this->imagenService->eliminarNuevas($rutasNuevas);
            $this->convertirErrorDeCatalogo($exception);

            throw $exception;
        }

        $this->imagenService->eliminarSiNoReferenciadas($rutasAntiguas);

        return $variante;
    }

    public function darDeBaja(int $productoId, int $varianteId): void
    {
        $this->actualizarEstado($productoId, $varianteId, 'INACTIVO');
    }

    public function reactivar(int $productoId, int $varianteId): void
    {
        $this->actualizarEstado($productoId, $varianteId, 'ACTIVO');
    }

    /**
     * @return array{0: CategoriaProducto, 1: Collection<int, CampoCategoria>}
     */
    private function bloquearCategoriaYCampos(int $categoriaId): array
    {
        $categoria = CategoriaProducto::query()
            ->whereKey($categoriaId)
            ->lockForUpdate()
            ->firstOrFail();
        $campos = CampoCategoria::query()
            ->where('id_categoria_producto', $categoria->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        return [$categoria, $campos];
    }

    private function crearVariante(int $productoId, array $datos): VarianteProducto
    {
        return VarianteProducto::query()->create([
            'codigo' => trim($datos['codigo']),
            'nombre' => trim($datos['nombre']),
            'calidad' => trim((string) ($datos['calidad'] ?? '')) ?: null,
            'precio' => $datos['precio'],
            'estado' => 'ACTIVO',
            'descripcion' => trim((string) ($datos['descripcion'] ?? '')) ?: null,
            'stock_minimo' => (int) ($datos['stock_minimo'] ?? 0),
            'id_producto' => $productoId,
            'id_marca' => (int) $datos['id_marca'],
        ]);
    }

    /**
     * @param  Collection<int, CampoCategoria>  $campos
     * @param  array<int|string, mixed>  $entrada
     * @param  array<int, string>  $existentes
     * @return array<int, string|null>
     */
    private function validarEspecificaciones(
        $campos,
        array $entrada,
        array $existentes,
        bool $requerirObligatorios,
    ): array {
        $camposPorId = $campos->keyBy(fn (CampoCategoria $campo) => (string) $campo->id);

        foreach (array_keys($entrada) as $campoId) {
            if (! $camposPorId->has((string) $campoId)) {
                throw ValidationException::withMessages([
                    'especificaciones' => 'Una especificación no pertenece a la categoría del producto.',
                ]);
            }
        }

        $valores = [];

        foreach ($campos as $campo) {
            $crudo = $entrada[$campo->id] ?? $entrada[(string) $campo->id] ?? null;
            $valor = trim((string) ($crudo ?? ''));

            if ($valor === '') {
                if ($requerirObligatorios && $campo->obligatorio) {
                    throw ValidationException::withMessages([
                        "especificaciones.{$campo->id}" => "Completa el campo obligatorio «{$campo->nombre}».",
                    ]);
                }

                $valores[$campo->id] = null;

                continue;
            }

            $valores[$campo->id] = $this->validarTipoDeDato($campo, $valor);
        }

        return $valores;
    }

    /**
     * @param  Collection<int, CampoCategoria>  $campos
     * @param  array<int|string, mixed>  $entrada
     * @return array<int, string|null>|null
     */
    private function prepararActualizacionEspecificaciones(
        int $varianteId,
        $campos,
        array $entrada,
        bool $fueEnviada,
    ): ?array {
        if (! $fueEnviada) {
            return null;
        }

        $existentes = DB::table('valor_especificacion')
            ->where('id_variante_producto', $varianteId)
            ->pluck('valor', 'id_campo_categoria')
            ->mapWithKeys(fn ($valor, $campoId) => [(int) $campoId => (string) $valor])
            ->all();
        $propuestos = $this->validarEspecificaciones(
            $campos,
            $entrada,
            $existentes,
            false,
        );
        $cambioEspecificaciones = false;

        foreach ($propuestos as $campoId => $valor) {
            if (($existentes[$campoId] ?? null) !== $valor) {
                $cambioEspecificaciones = true;

                break;
            }
        }

        if (! $cambioEspecificaciones) {
            return null;
        }

        return $this->validarEspecificaciones(
            $campos,
            $entrada,
            $existentes,
            true,
        );
    }

    private function validarTipoDeDato(CampoCategoria $campo, string $valor): string
    {
        $valido = match ($campo->tipo_dato) {
            'TEXTO' => true,
            'ENTERO' => preg_match('/^-?\d+$/', $valor) === 1,
            'DECIMAL' => is_numeric($valor),
            'BOOLEANO' => in_array(mb_strtolower($valor), ['true', 'false'], true),
            'FECHA' => $this->esFechaValida($valor),
            default => false,
        };

        if (! $valido) {
            throw ValidationException::withMessages([
                "especificaciones.{$campo->id}" => "El valor de «{$campo->nombre}» no coincide con el tipo {$campo->tipo_dato}.",
            ]);
        }

        return $campo->tipo_dato === 'BOOLEANO'
            ? mb_strtolower($valor)
            : $valor;
    }

    private function esFechaValida(string $valor): bool
    {
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $errores = \DateTimeImmutable::getLastErrors();

        return $fecha !== false
            && $fecha->format('Y-m-d') === $valor
            && ($errores === false
                || ($errores['warning_count'] === 0 && $errores['error_count'] === 0));
    }

    /**
     * @param  array<int, string|null>  $valores
     */
    private function guardarValores(int $varianteId, array $valores): void
    {
        if ($valores === []) {
            return;
        }

        DB::table('valor_especificacion')
            ->where('id_variante_producto', $varianteId)
            ->delete();

        foreach ($valores as $campoId => $valor) {
            if ($valor === null) {
                continue;
            }

            DB::table('valor_especificacion')->insert([
                'id_variante_producto' => $varianteId,
                'id_campo_categoria' => $campoId,
                'valor' => $valor,
            ]);
        }
    }

    /**
     * @param  array<int, UploadedFile>  $archivos
     * @param  array<int, string>  $rutasNuevas
     * @return array<int, string>
     */
    private function guardarImagenes(
        VarianteProducto $variante,
        array $archivos,
        array &$rutasNuevas,
    ): array {
        $rutasNuevas = $this->imagenService->guardar($archivos);
        $orden = 1;

        foreach ($rutasNuevas as $ruta) {
            ImagenVariante::query()->create([
                'ruta_url' => $ruta,
                'orden' => $orden++,
                'id_variante_producto' => $variante->id,
            ]);
        }

        return $rutasNuevas;
    }

    /**
     * @param  array<int, UploadedFile>  $archivos
     * @param  array<int, int>  $eliminarIds
     * @param  array<int, string>  $rutasNuevas
     * @return array<int, string>
     */
    private function actualizarImagenes(
        VarianteProducto $variante,
        array $archivos,
        array $eliminarIds,
        array &$rutasNuevas,
    ): array {
        $imagenes = ImagenVariante::query()
            ->where('id_variante_producto', $variante->id)
            ->orderBy('orden')
            ->lockForUpdate()
            ->get();
        $imagenesAEliminar = $imagenes->whereIn('id', $eliminarIds);

        if ($imagenesAEliminar->count() !== count(array_unique($eliminarIds))) {
            throw ValidationException::withMessages([
                'imagenes_eliminar' => 'Una imagen seleccionada no pertenece a esta variante.',
            ]);
        }

        $cantidadConservada = $imagenes->count() - $imagenesAEliminar->count();

        if ($cantidadConservada + count($archivos) > 5) {
            throw ValidationException::withMessages([
                'imagenes' => 'Cada variante puede tener como máximo cinco fotografías.',
            ]);
        }

        $rutasAntiguas = $imagenesAEliminar
            ->pluck('ruta_url')
            ->all();

        foreach ($imagenesAEliminar as $imagen) {
            $imagen->delete();
        }

        $rutasNuevas = $this->imagenService->guardar($archivos);
        $orden = (int) ImagenVariante::query()
            ->where('id_variante_producto', $variante->id)
            ->max('orden');

        foreach ($rutasNuevas as $ruta) {
            ImagenVariante::query()->create([
                'ruta_url' => $ruta,
                'orden' => ++$orden,
                'id_variante_producto' => $variante->id,
            ]);
        }

        return $rutasAntiguas;
    }

    private function registrarStockInicial(VarianteProducto $variante, array $datos): void
    {
        $cantidad = (int) ($datos['stock_inicial'] ?? 0);

        if ($cantidad === 0) {
            return;
        }

        DB::table('movimiento_stock')->insert([
            'cantidad' => $cantidad,
            'motivo' => 'STOCK_INICIAL',
            'id_usuario_responsable' => auth()->id(),
            'id_variante_producto' => $variante->id,
        ]);
    }

    private function actualizarEstado(
        int $productoId,
        int $varianteId,
        string $estado,
    ): void {
        DB::transaction(function () use ($productoId, $varianteId, $estado): void {
            $variante = VarianteProducto::query()
                ->where('id_producto', $productoId)
                ->whereKey($varianteId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($variante->estado === $estado) {
                return;
            }

            $variante->estado = $estado;
            $variante->save();

            $this->registrarAuditoria(
                $estado === 'INACTIVO' ? 'DAR_DE_BAJA_VARIANTE' : 'REACTIVAR_VARIANTE',
                "Variante {$variante->id} «{$variante->nombre}» "
                    ."del producto {$productoId}: {$estado}.",
            );
        });
    }

    private function convertirErrorDeCatalogo(Throwable $exception): void
    {
        if (! $exception instanceof QueryException) {
            return;
        }

        $sqlState = $exception->errorInfo[0] ?? null;
        $detalle = (string) ($exception->errorInfo[2] ?? '');

        if ($sqlState === '23505'
            && str_contains($detalle, 'uq_variante_producto_codigo')) {
            throw ValidationException::withMessages([
                'codigo' => 'Ya existe una variante con ese código.',
            ]);
        }

        if ($sqlState === '23503'
            && str_contains($detalle, 'fk_variante_producto_marca')) {
            throw ValidationException::withMessages([
                'id_marca' => 'La marca seleccionada ya no existe.',
            ]);
        }
    }

    private function registrarAuditoria(string $accion, string $detalle): void
    {
        DB::table('bitacora')->insert([
            'modulo' => 'Catálogo',
            'accion' => $accion,
            'detalle' => $detalle,
            'id_usuario' => auth()->id(),
        ]);
    }
}
