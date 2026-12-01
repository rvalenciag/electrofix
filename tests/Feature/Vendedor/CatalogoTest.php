<?php

namespace Tests\Feature\Vendedor;

use App\Models\Usuario;
use App\Services\Catalogo\ImagenVarianteService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\SessionManager;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendedor_consulta_catalogo_real_y_puede_registrar_producto_con_stock_cero(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Accesorios');
        $marcaId = $this->crearMarca('Marca de catálogo');

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.index'))
            ->assertOk()
            ->assertSee('Artículos del catálogo')
            ->assertSee('data-catalogo-listado', false)
            ->assertSee('data-catalogo-filtros', false)
            ->assertSee('form="buscar-catalogo-form"', false)
            ->assertSee('method="GET"', false);

        $this->post(route('vendedor.catalogo.store'), [
            'producto' => [
                'nombre' => 'Cargador de prueba',
                'modelo' => 'Modelo inicial',
                'id_categoria_producto' => $categoriaId,
            ],
            'nombre' => 'Cargador USB-C',
            'codigo' => 'CATALOGO-TEST-001',
            'precio' => '19.90',
            'id_marca' => $marcaId,
            'stock_inicial' => '0',
        ])
            ->assertRedirect(route('vendedor.catalogo.index'))
            ->assertSessionHas('status');

        $productoId = (int) DB::table('producto')
            ->where('nombre', 'Cargador de prueba')
            ->value('id');
        $varianteId = (int) DB::table('variante_producto')
            ->where('codigo', 'CATALOGO-TEST-001')
            ->value('id');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteId,
            'id_producto' => $productoId,
            'id_marca' => $marcaId,
            'stock' => 0,
        ]);
        $this->assertDatabaseMissing('movimiento_stock', [
            'id_variante_producto' => $varianteId,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'CREAR_PRODUCTO_VARIANTE',
            'id_usuario' => $vendedor->id,
        ]);
    }

    public function test_listado_filtra_y_conserva_busqueda_y_filtros_en_la_paginacion(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Catálogo filtrable');
        $marcaId = $this->crearMarca('Marca filtrable');
        $productoId = $this->crearProducto($categoriaId, 'Cargador filtrable');

        for ($indice = 1; $indice <= 11; $indice++) {
            $this->crearVariante(
                $productoId,
                $marcaId,
                sprintf('LISTA-%02d', $indice),
            );
        }

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.index', [
                'buscar' => 'Cargador filtrable',
                'categoria' => $categoriaId,
                'marca' => $marcaId,
                'estado' => 'ACTIVO',
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('LISTA-11')
            ->assertDontSee('LISTA-01')
            ->assertSee('name="buscar"', false)
            ->assertSee('value="Cargador filtrable"', false)
            ->assertSee('data-catalogo-paginacion', false)
            ->assertSee('page=1', false)
            ->assertSee('buscar=Cargador%20filtrable', false)
            ->assertSee('categoria='.$categoriaId, false)
            ->assertSee('marca='.$marcaId, false)
            ->assertSee('estado=ACTIVO', false);
    }

    public function test_catalogo_admite_cantidades_por_pagina_y_conserva_el_valor_al_paginar(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Paginación variable');
        $marcaId = $this->crearMarca('Marca paginación variable');
        $productoId = $this->crearProducto($categoriaId, 'Producto paginación variable');

        for ($indice = 1; $indice <= 21; $indice++) {
            $this->crearVariante(
                $productoId,
                $marcaId,
                sprintf('TAMANO-%02d', $indice),
            );
        }

        $respuesta = $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.index'))
            ->assertOk()
            ->assertViewHas('porPagina', 10)
            ->assertSee('name="por_pagina"', false)
            ->assertSee('form="buscar-catalogo-form"', false)
            ->assertSee('value="10"', false)
            ->assertSee('data-catalogo-submit', false)
            ->assertSee('TAMANO-10')
            ->assertDontSee('TAMANO-11');
        $this->assertSame(1, substr_count($respuesta->getContent(), 'name="por_pagina"'));

        $this->get(route('vendedor.catalogo.index', ['por_pagina' => 15]))
            ->assertOk()
            ->assertViewHas('porPagina', 15)
            ->assertSee('TAMANO-15')
            ->assertDontSee('TAMANO-16');

        $this->get(route('vendedor.catalogo.index', ['por_pagina' => 20]))
            ->assertOk()
            ->assertViewHas('porPagina', 20)
            ->assertSee('TAMANO-20')
            ->assertDontSee('TAMANO-21');

        $this->get(route('vendedor.catalogo.index', [
            'buscar' => 'Producto paginación variable',
            'categoria' => $categoriaId,
            'marca' => $marcaId,
            'estado' => 'ACTIVO',
            'por_pagina' => 15,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('TAMANO-21')
            ->assertDontSee('TAMANO-15')
            ->assertSee('por_pagina=15', false)
            ->assertSee('buscar=Producto%20paginaci%C3%B3n%20variable', false)
            ->assertSee('categoria='.$categoriaId, false)
            ->assertSee('marca='.$marcaId, false)
            ->assertSee('estado=ACTIVO', false);
    }

    public function test_catalogo_rechaza_cantidades_por_pagina_no_permitidas(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.index', ['por_pagina' => 12]))
            ->assertRedirect()
            ->assertSessionHasErrors('por_pagina');
    }

    public function test_cliente_no_puede_consultar_ni_modificar_catalogo(): void
    {
        $cliente = Usuario::factory()->create([
            'rol' => 'CLIENTE',
            'estado' => 1,
        ]);

        $this->actingAs($cliente)
            ->get(route('vendedor.catalogo.index'))
            ->assertForbidden();

        $this->actingAs($cliente)
            ->post(route('vendedor.catalogo.store'), [])
            ->assertForbidden();
    }

    public function test_agrega_variante_a_producto_existente_sin_cambiar_datos_compartidos(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Repuestos');
        $marcaId = $this->crearMarca('Marca existente');
        $productoId = (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto compartido',
            'modelo' => 'Modelo conservado',
            'descripcion' => 'Descripción conservada',
            'id_categoria_producto' => $categoriaId,
        ]);

        $this->actingAs($vendedor)
            ->post(route('vendedor.variantes.store', $productoId), [
                'nombre' => 'Variante adicional',
                'codigo' => 'CATALOGO-TEST-002',
                'precio' => '29.50',
                'id_marca' => $marcaId,
                'stock_inicial' => '3',
            ])
            ->assertRedirect(route('vendedor.catalogo.index'));

        $varianteId = (int) DB::table('variante_producto')
            ->where('codigo', 'CATALOGO-TEST-002')
            ->value('id');

        $this->assertDatabaseHas('producto', [
            'id' => $productoId,
            'nombre' => 'Producto compartido',
            'modelo' => 'Modelo conservado',
            'descripcion' => 'Descripción conservada',
        ]);
        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteId,
            'id_producto' => $productoId,
            'stock' => 3,
        ]);
        $this->assertDatabaseHas('movimiento_stock', [
            'id_variante_producto' => $varianteId,
            'cantidad' => 3,
            'motivo' => 'STOCK_INICIAL',
            'id_usuario_responsable' => $vendedor->id,
        ]);
    }

    public function test_vendedor_no_ve_ni_puede_modificar_stock_minimo(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Componentes');
        $marcaId = $this->crearMarca('Marca reservada');
        $productoId = (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto con stock mínimo reservado',
            'id_categoria_producto' => $categoriaId,
        ]);
        $varianteId = (int) DB::table('variante_producto')->insertGetId([
            'codigo' => 'CATALOGO-TEST-003',
            'nombre' => 'Variante protegida',
            'precio' => 10,
            'stock_minimo' => 7,
            'id_producto' => $productoId,
            'id_marca' => $marcaId,
        ]);

        $this->actingAs($vendedor)
            ->get(route('vendedor.variantes.edit', [$productoId, $varianteId]))
            ->assertOk()
            ->assertDontSee('name="stock_minimo"', false)
            ->assertDontSee('Stock mínimo');

        $this->put(route('vendedor.variantes.update', [$productoId, $varianteId]), [
            'nombre' => 'Variante protegida',
            'codigo' => 'CATALOGO-TEST-003',
            'precio' => '10.00',
            'id_marca' => $marcaId,
            'stock_minimo' => 0,
        ])->assertSessionHasErrors('stock_minimo');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteId,
            'stock_minimo' => 7,
        ]);
    }

    public function test_administrador_puede_consultar_y_modificar_stock_minimo(): void
    {
        $administrador = Usuario::factory()->create([
            'rol' => 'ADMINISTRADOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Baterías');
        $marcaId = $this->crearMarca('Marca administrable');
        $productoId = (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto administrable',
            'id_categoria_producto' => $categoriaId,
        ]);
        $varianteId = (int) DB::table('variante_producto')->insertGetId([
            'codigo' => 'CATALOGO-TEST-004',
            'nombre' => 'Variante administrable',
            'precio' => 10,
            'stock_minimo' => 2,
            'id_producto' => $productoId,
            'id_marca' => $marcaId,
        ]);

        $this->actingAs($administrador)
            ->get(route('vendedor.variantes.edit', [$productoId, $varianteId]))
            ->assertOk()
            ->assertSee('name="stock_minimo"', false);

        $this->put(route('vendedor.variantes.update', [$productoId, $varianteId]), [
            'nombre' => 'Variante administrable',
            'codigo' => 'CATALOGO-TEST-004',
            'precio' => '10.00',
            'id_marca' => $marcaId,
            'stock_minimo' => 12,
        ])->assertRedirect(route('vendedor.catalogo.index'));

        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteId,
            'stock_minimo' => 12,
        ]);
    }

    public function test_editar_producto_actualiza_datos_compartidos_y_compatibilidad_sin_cambiar_categoria(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Reparación');
        $marcaId = $this->crearMarca('Marca equipos');
        $equipoId = $this->crearEquipo($marcaId, 'Equipo compatible');
        $productoId = $this->crearProducto(
            $categoriaId,
            'Producto original',
            'Modelo original',
            'Descripción original',
        );
        $this->crearVariante($productoId, $marcaId, 'COMPARTIDO-001');
        DB::table('compatibilidad')->insert([
            'id_producto' => $productoId,
            'id_equipo' => $equipoId,
            'observacion' => 'Compatibilidad existente',
        ]);

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.edit', $productoId))
            ->assertOk()
            ->assertSee('Modificar este producto afectará a todas sus variantes')
            ->assertSee('Categoría (no modificable)');

        $this->put(route('vendedor.catalogo.update', $productoId), [
            'nombre' => 'Producto actualizado',
            'modelo' => 'Modelo actualizado',
            'descripcion' => 'Descripción actualizada',
            'id_categoria_producto' => 99999,
            'compatibilidad_enviada' => '1',
            'compatibilidad' => [$equipoId],
        ])->assertRedirect(route('vendedor.catalogo.index'));

        $this->assertDatabaseHas('producto', [
            'id' => $productoId,
            'nombre' => 'Producto actualizado',
            'modelo' => 'Modelo actualizado',
            'descripcion' => 'Descripción actualizada',
            'id_categoria_producto' => $categoriaId,
        ]);
        $this->assertDatabaseHas('compatibilidad', [
            'id_producto' => $productoId,
            'id_equipo' => $equipoId,
            'observacion' => null,
        ]);
        $this->assertDatabaseHas('variante_producto', [
            'codigo' => 'COMPARTIDO-001',
            'id_producto' => $productoId,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTUALIZAR_PRODUCTO',
            'id_usuario' => $vendedor->id,
        ]);

        $this->from(route('vendedor.catalogo.edit', $productoId))
            ->put(route('vendedor.catalogo.update', $productoId), [
                'nombre' => 'No se debe guardar',
                'modelo' => 'No se debe guardar',
                'descripcion' => 'No se debe guardar',
                'compatibilidad_enviada' => '1',
                'compatibilidad' => [99999],
            ])
            ->assertSessionHasErrors('compatibilidad.0');

        $this->assertDatabaseHas('producto', [
            'id' => $productoId,
            'nombre' => 'Producto actualizado',
        ]);
    }

    public function test_rechaza_producto_incompleto_marca_inexistente_y_codigo_duplicado_sin_escrituras_parciales(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Accesorios de prueba');
        $marcaId = $this->crearMarca('Marca validación');
        $productoExistente = $this->crearProducto($categoriaId, 'Producto existente');
        $this->crearVariante($productoExistente, $marcaId, 'CODIGO-OCUPADO');
        $this->actingAs($vendedor);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => '',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Variante inválida',
                'codigo' => 'CODIGO-NUEVO',
                'precio' => '10.00',
                'id_marca' => 99999,
            ])
            ->assertSessionHasErrors([
                'producto.nombre',
                'id_marca',
            ]);

        $this->assertDatabaseMissing('producto', [
            'nombre' => 'Variante inválida',
        ]);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto no persistido',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Otra variante',
                'codigo' => 'CODIGO-OCUPADO',
                'precio' => '10.00',
                'id_marca' => $marcaId,
            ])
            ->assertSessionHasErrors('codigo');

        $this->assertDatabaseMissing('producto', [
            'nombre' => 'Producto no persistido',
        ]);
        $this->assertDatabaseCount('variante_producto', 1);
    }

    public function test_busqueda_de_sugerencias_es_solo_lectura_y_lista_real(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Búsqueda');
        $productoId = $this->crearProducto(
            $categoriaId,
            'Batería Galaxy',
            'SM-G991',
            'Producto de búsqueda',
        );

        $respuesta = $this->actingAs($vendedor)
            ->getJson(route('vendedor.catalogo.sugerencias', ['nombre' => 'batería']));

        $respuesta->assertOk()
            ->assertJsonPath('0.id', $productoId)
            ->assertJsonPath('0.nombre', 'Batería Galaxy')
            ->assertJsonPath('0.modelo', 'SM-G991')
            ->assertJsonPath('0.categoria', 'Búsqueda');

        $this->assertDatabaseCount('producto', 1);
        $this->assertDatabaseCount('variante_producto', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_csrf_protege_las_escrituras_y_el_formulario_entrega_token(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.create'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $middleware = new class(app(), app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        $sesion = app(SessionManager::class)->driver();
        $sesion->start();
        $sesion->put('_token', str()->random(40));

        $solicitudSinToken = Request::create('/vendedor/catalogo', 'POST');
        $solicitudSinToken->setLaravelSession($sesion);

        try {
            $middleware->handle($solicitudSinToken, fn () => response('ok'));
            self::fail('El middleware debía rechazar la solicitud sin token CSRF.');
        } catch (TokenMismatchException) {
            $this->assertTrue(true);
        }

        $solicitudConToken = Request::create('/vendedor/catalogo', 'POST', [
            '_token' => $sesion->token(),
        ]);
        $solicitudConToken->setLaravelSession($sesion);

        $this->assertSame(
            'ok',
            $middleware->handle($solicitudConToken, fn () => response('ok'))->getContent(),
        );
    }

    public function test_cancelar_registro_y_edicion_conserva_el_catalogo(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Cancelar sin cambios');
        $marcaId = $this->crearMarca('Marca cancelar');
        $productoId = $this->crearProducto($categoriaId, 'Producto sin cambios');
        $varianteId = $this->crearVariante($productoId, $marcaId, 'CANCEL-001');

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.create'))
            ->assertOk()
            ->assertSee(route('vendedor.catalogo.index'));

        $this->get(route('vendedor.variantes.edit', [$productoId, $varianteId]))
            ->assertOk()
            ->assertSee(route('vendedor.catalogo.index'));

        $this->assertDatabaseHas('producto', [
            'id' => $productoId,
            'nombre' => 'Producto sin cambios',
        ]);
        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteId,
            'codigo' => 'CANCEL-001',
        ]);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_producto_o_variante_que_ya_no_existe_redirige_al_catalogo_actualizado(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Registro obsoleto');
        $marcaId = $this->crearMarca('Marca obsoleta');
        $productoId = $this->crearProducto($categoriaId, 'Producto disponible');

        $this->actingAs($vendedor)
            ->get(route('vendedor.variantes.edit', [$productoId, 32767]))
            ->assertRedirect(route('vendedor.catalogo.index'))
            ->assertSessionHasErrors('producto');

        $this->get(route('vendedor.catalogo.index', ['confirmar_baja' => 32767]))
            ->assertRedirect(route('vendedor.catalogo.index'))
            ->assertSessionHasErrors('producto');

        $this->post(route('vendedor.variantes.store', 32767), [
            'nombre' => 'Variante sin producto',
            'codigo' => 'STALE-PRODUCT-001',
            'precio' => '10.00',
            'id_marca' => $marcaId,
        ])
            ->assertRedirect(route('vendedor.catalogo.index'))
            ->assertSessionHasErrors('producto');

        $this->assertDatabaseHas('producto', [
            'id' => $productoId,
            'nombre' => 'Producto disponible',
        ]);
        $this->assertDatabaseCount('variante_producto', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_formulario_restaurado_reconstruye_la_seleccion_y_los_valores_tras_un_error(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Restaurar formulario');
        $marcaId = $this->crearMarca('Marca restauración');
        $campoId = (int) DB::table('campo_categoria')->insertGetId([
            'nombre' => 'Capacidad restaurada',
            'tipo_dato' => 'TEXTO',
            'obligatorio' => false,
            'orden' => 1,
            'id_categoria_producto' => $categoriaId,
        ]);
        $productoId = $this->crearProducto(
            $categoriaId,
            'Producto que debe conservarse',
            'Modelo restaurado',
            'Descripción restaurada',
        );
        $this->actingAs($vendedor);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.variantes.store', $productoId), [
                'producto_existente_id' => $productoId,
                'nombre' => 'Variante conservada',
                'codigo' => 'RESTORE-001',
                'precio' => '10.00',
                'id_marca' => 99999,
                'especificaciones' => [$campoId => '128 GB'],
            ])
            ->assertRedirect(route('vendedor.catalogo.create'))
            ->assertSessionHasErrors('id_marca');

        $this->get(route('vendedor.catalogo.create'))
            ->assertOk()
            ->assertSee('Producto que debe conservarse')
            ->assertSee('Modelo restaurado')
            ->assertSee('Variante conservada')
            ->assertSee('data-valores-especificacion-inicial', false)
            ->assertSee('128 GB');

        $this->assertDatabaseCount('variante_producto', 0);
    }

    public function test_baja_y_reactivacion_cambian_solo_la_variante_seleccionada(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Accesorios varios');
        $marcaId = $this->crearMarca('Marca de estados');
        $productoId = $this->crearProducto($categoriaId, 'Producto con variantes');
        $varianteBajaId = $this->crearVariante($productoId, $marcaId, 'ESTADO-001');
        $varianteActivaId = $this->crearVariante($productoId, $marcaId, 'ESTADO-002');

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.index', ['confirmar_baja' => $varianteBajaId]))
            ->assertOk()
            ->assertSee('¿Dar de baja este artículo?');

        $this->post(route('vendedor.variantes.baja', [$productoId, $varianteBajaId]))
            ->assertRedirect(route('vendedor.catalogo.index'));

        $this->assertDatabaseHas('producto', [
            'id' => $productoId,
            'estado' => 'ACTIVO',
        ]);
        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteBajaId,
            'estado' => 'INACTIVO',
        ]);
        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteActivaId,
            'estado' => 'ACTIVO',
        ]);

        $this->post(route('vendedor.variantes.reactivar', [$productoId, $varianteBajaId]))
            ->assertRedirect(route('vendedor.catalogo.index'));

        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteBajaId,
            'estado' => 'ACTIVO',
        ]);
        $this->assertDatabaseCount('bitacora', 2);
    }

    public function test_variante_de_otro_producto_no_se_puede_actualizar_desde_ruta_manipulada(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Alcance de ruta');
        $marcaId = $this->crearMarca('Marca alcance');
        $productoUno = $this->crearProducto($categoriaId, 'Producto uno');
        $productoDos = $this->crearProducto($categoriaId, 'Producto dos');
        $varianteDos = $this->crearVariante($productoDos, $marcaId, 'SCOPE-002');

        $this->actingAs($vendedor)
            ->put(route('vendedor.variantes.update', [$productoUno, $varianteDos]), [
                'nombre' => 'No autorizado',
                'codigo' => 'SCOPE-002',
                'precio' => '99.00',
                'id_marca' => $marcaId,
            ])
            ->assertRedirect(route('vendedor.catalogo.index'))
            ->assertSessionHasErrors('producto');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteDos,
            'id_producto' => $productoDos,
            'nombre' => 'Variante de prueba',
            'precio' => 10,
        ]);
    }

    public function test_catalogo_escapa_texto_proporcionado_por_producto_y_variante(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Escapado HTML');
        $marcaId = $this->crearMarca('Marca escapado');
        $productoId = $this->crearProducto(
            $categoriaId,
            '<script>alert("xss")</script>',
        );
        $this->crearVariante(
            $productoId,
            $marcaId,
            'ESCAPE-001',
            '<img src=x onerror=alert(1)>',
        );

        $this->actingAs($vendedor)
            ->get(route('vendedor.catalogo.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_editar_elimina_solo_imagen_propietaria_ya_no_referenciada(): void
    {
        Storage::fake('public');
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Eliminar imagen');
        $marcaId = $this->crearMarca('Marca eliminar imagen');
        $productoId = $this->crearProducto($categoriaId, 'Producto con foto');
        $varianteId = $this->crearVariante($productoId, $marcaId, 'IMAGE-DELETE-001');
        $ruta = 'catalogo/variantes/propia.png';
        Storage::disk('public')->put($ruta, $this->pngBytes());
        $imagenId = (int) DB::table('imagen_variante')->insertGetId([
            'ruta_url' => $ruta,
            'orden' => 1,
            'id_variante_producto' => $varianteId,
        ]);

        $this->actingAs($vendedor)
            ->put(route('vendedor.variantes.update', [$productoId, $varianteId]), [
                'nombre' => 'Variante de prueba',
                'codigo' => 'IMAGE-DELETE-001',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes_eliminar' => [$imagenId],
            ])
            ->assertRedirect(route('vendedor.catalogo.index'));

        $this->assertDatabaseMissing('imagen_variante', [
            'id' => $imagenId,
        ]);
        Storage::disk('public')->assertMissing($ruta);
    }

    public function test_especificaciones_obligatorias_y_tipo_se_validan_sin_crear_datos_parciales(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Especificaciones');
        $marcaId = $this->crearMarca('Marca especificaciones');
        $campoId = (int) DB::table('campo_categoria')->insertGetId([
            'nombre' => 'Capacidad',
            'tipo_dato' => 'ENTERO',
            'obligatorio' => true,
            'orden' => 1,
            'id_categoria_producto' => $categoriaId,
        ]);
        $this->actingAs($vendedor);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto incompleto',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Variante incompleta',
                'codigo' => 'SPEC-001',
                'precio' => '10.00',
                'id_marca' => $marcaId,
            ])
            ->assertSessionHasErrors("especificaciones.{$campoId}");

        $this->assertDatabaseMissing('producto', [
            'nombre' => 'Producto incompleto',
        ]);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto con tipo inválido',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Variante inválida',
                'codigo' => 'SPEC-002',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'especificaciones' => [$campoId => '1.5'],
            ])
            ->assertSessionHasErrors("especificaciones.{$campoId}");

        $this->assertDatabaseMissing('producto', [
            'nombre' => 'Producto con tipo inválido',
        ]);
    }

    public function test_editar_sin_cambios_de_especificaciones_preserva_valores_ausentes_ya_obligatorios(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Campo obligatorio posterior');
        $marcaId = $this->crearMarca('Marca campo posterior');
        $campoId = (int) DB::table('campo_categoria')->insertGetId([
            'nombre' => 'Voltaje',
            'tipo_dato' => 'ENTERO',
            'obligatorio' => false,
            'orden' => 1,
            'id_categoria_producto' => $categoriaId,
        ]);
        $campoOpcionalId = (int) DB::table('campo_categoria')->insertGetId([
            'nombre' => 'Color',
            'tipo_dato' => 'TEXTO',
            'obligatorio' => false,
            'orden' => 2,
            'id_categoria_producto' => $categoriaId,
        ]);
        $productoId = $this->crearProducto($categoriaId, 'Producto histórico');
        $varianteId = $this->crearVariante($productoId, $marcaId, 'HIST-001');

        DB::table('campo_categoria')
            ->where('id', $campoId)
            ->update(['obligatorio' => true]);

        $this->actingAs($vendedor)
            ->put(route('vendedor.variantes.update', [$productoId, $varianteId]), [
                'nombre' => 'Variante histórica editada',
                'codigo' => 'HIST-001',
                'precio' => '15.00',
                'id_marca' => $marcaId,
            ])
            ->assertRedirect(route('vendedor.catalogo.index'));

        $this->assertDatabaseHas('variante_producto', [
            'id' => $varianteId,
            'nombre' => 'Variante histórica editada',
        ]);
        $this->assertDatabaseMissing('valor_especificacion', [
            'id_variante_producto' => $varianteId,
            'id_campo_categoria' => $campoId,
        ]);

        $this->from(route('vendedor.variantes.edit', [$productoId, $varianteId]))
            ->put(route('vendedor.variantes.update', [$productoId, $varianteId]), [
                'nombre' => 'Variante histórica editada',
                'codigo' => 'HIST-001',
                'precio' => '15.00',
                'id_marca' => $marcaId,
                'especificaciones' => [
                    $campoId => '',
                    $campoOpcionalId => 'Negro',
                ],
            ])
            ->assertSessionHasErrors("especificaciones.{$campoId}");
    }

    public function test_imagen_png_se_guarda_y_archivo_no_admitido_se_rechaza(): void
    {
        Storage::fake('public');
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Fotografías');
        $marcaId = $this->crearMarca('Marca fotografías');
        $this->actingAs($vendedor);

        $this->post(route('vendedor.catalogo.store'), [
            'producto' => [
                'nombre' => 'Producto con imagen',
                'id_categoria_producto' => $categoriaId,
            ],
            'nombre' => 'Variante con PNG',
            'codigo' => 'IMAGE-001',
            'precio' => '10.00',
            'id_marca' => $marcaId,
            'imagenes' => [
                UploadedFile::fake()->createWithContent(
                    'producto.png',
                    base64_decode(
                        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/cWQAAAAASUVORK5CYII=',
                    ),
                ),
            ],
        ])->assertRedirect(route('vendedor.catalogo.index'));

        $varianteId = (int) DB::table('variante_producto')
            ->where('codigo', 'IMAGE-001')
            ->value('id');
        $ruta = DB::table('imagen_variante')
            ->where('id_variante_producto', $varianteId)
            ->value('ruta_url');

        $this->assertNotEmpty($ruta);
        Storage::disk('public')->assertExists($ruta);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto PDF rechazado',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Archivo inválido',
                'codigo' => 'IMAGE-002',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes' => [
                    UploadedFile::fake()->create('archivo.pdf', 10, 'application/pdf'),
                ],
            ])
            ->assertSessionHasErrors('imagenes.0');

        $this->assertDatabaseMissing('producto', [
            'nombre' => 'Producto PDF rechazado',
        ]);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto con contenido inválido',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Archivo con extensión engañosa',
                'codigo' => 'IMAGE-003',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes' => [
                    $this->archivoTemporalNoImagen(),
                ],
            ])
            ->assertSessionHasErrors('imagenes.0');
    }

    public function test_jpeg_y_webp_validos_se_almacenan(): void
    {
        Storage::fake('public');
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Formatos admitidos');
        $marcaId = $this->crearMarca('Marca formatos');
        $this->actingAs($vendedor);

        foreach ([
            ['JPEG', 'FORMATO-JPEG-001', $this->fakeJpeg('producto.jpg')],
            ['WebP', 'FORMATO-WEBP-001', $this->fakeWebp('producto.webp')],
        ] as [$nombre, $codigo, $imagen]) {
            $this->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => "Producto {$nombre}",
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => "Variante {$nombre}",
                'codigo' => $codigo,
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes' => [$imagen],
            ])->assertRedirect(route('vendedor.catalogo.index'));
        }

        $this->assertDatabaseCount('imagen_variante', 2);
        foreach (DB::table('imagen_variante')->pluck('ruta_url') as $ruta) {
            Storage::disk('public')->assertExists($ruta);
        }
    }

    public function test_rechaza_mas_de_cinco_imagenes_y_archivos_mayores_a_cinco_megabytes(): void
    {
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Límites de imagen');
        $marcaId = $this->crearMarca('Marca límites');
        $this->actingAs($vendedor);

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto con demasiadas imágenes',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Variante con seis imágenes',
                'codigo' => 'IMAGE-LIMIT-001',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes' => array_map(
                    fn (int $indice) => $this->fakePng("imagen-{$indice}.png"),
                    range(1, 6),
                ),
            ])
            ->assertSessionHasErrors('imagenes');

        $this->from(route('vendedor.catalogo.create'))
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto con imagen grande',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Variante con imagen grande',
                'codigo' => 'IMAGE-LIMIT-002',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes' => [
                    $this->fakePng('imagen-grande.png', 5 * 1024 * 1024),
                ],
            ])
            ->assertSessionHasErrors('imagenes.0');

        $this->assertDatabaseCount('producto', 0);
        $this->assertDatabaseCount('variante_producto', 0);
    }

    public function test_fallo_al_guardar_imagen_limpia_las_cargas_parciales(): void
    {
        Storage::fake('public');
        $rutaParcial = 'catalogo/variantes/subida-parcial.png';

        try {
            app(ImagenVarianteService::class)->guardar([
                $this->subidaConAlmacenamientoControlado(
                    'primera.png',
                    false,
                    $rutaParcial,
                ),
                $this->subidaConAlmacenamientoControlado(
                    'segunda.png',
                    true,
                    'catalogo/variantes/no-se-crea.png',
                ),
            ]);
            self::fail('Se esperaba la excepción del segundo archivo.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Fallo de almacenamiento simulado.', $exception->getMessage());
        }

        Storage::disk('public')->assertMissing($rutaParcial);
        $this->assertDatabaseCount('imagen_variante', 0);
    }

    public function test_error_de_auditoria_revierte_registro_y_limpia_imagen_subida(): void
    {
        Storage::fake('public');
        $vendedor = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 1,
        ]);
        $categoriaId = $this->crearCategoria('Rollback de imagen');
        $marcaId = $this->crearMarca('Marca rollback');

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_catalogo() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.accion = 'CREAR_PRODUCTO_VARIANTE' THEN
                    RAISE EXCEPTION 'Fallo simulado de auditoría de catálogo';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER test_fallar_auditoria_catalogo
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_catalogo();
            SQL);

        $response = $this->actingAs($vendedor)
            ->post(route('vendedor.catalogo.store'), [
                'producto' => [
                    'nombre' => 'Producto rollback',
                    'id_categoria_producto' => $categoriaId,
                ],
                'nombre' => 'Variante rollback',
                'codigo' => 'ROLLBACK-IMAGE-001',
                'precio' => '10.00',
                'id_marca' => $marcaId,
                'imagenes' => [
                    UploadedFile::fake()->createWithContent(
                        'rollback.png',
                        base64_decode(
                            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/cWQAAAAASUVORK5CYII=',
                        ),
                    ),
                ],
            ]);

        $response->assertServerError();
        $this->assertDatabaseMissing('producto', [
            'nombre' => 'Producto rollback',
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles('catalogo/variantes'));
    }

    public function test_visitante_cliente_y_cuenta_inactiva_no_pueden_consultar_catalogo(): void
    {
        $this->get(route('vendedor.catalogo.index'))
            ->assertRedirect(route('sesion.create'));

        $cliente = Usuario::factory()->create([
            'rol' => 'CLIENTE',
            'estado' => 1,
        ]);

        $this->actingAs($cliente)
            ->get(route('vendedor.catalogo.index'))
            ->assertForbidden();

        $inactivo = Usuario::factory()->create([
            'rol' => 'VENDEDOR',
            'estado' => 0,
        ]);

        $this->actingAs($inactivo)
            ->get(route('vendedor.catalogo.index'))
            ->assertRedirect(route('sesion.create'))
            ->assertSessionHasErrors('cuenta');
    }

    private function crearEquipo(int $marcaId, string $nombre): int
    {
        return (int) DB::table('equipo')->insertGetId([
            'nombre' => $nombre,
            'id_marca' => $marcaId,
        ]);
    }

    private function crearProducto(
        int $categoriaId,
        string $nombre,
        ?string $modelo = null,
        ?string $descripcion = null,
    ): int {
        return (int) DB::table('producto')->insertGetId([
            'nombre' => $nombre,
            'modelo' => $modelo,
            'descripcion' => $descripcion,
            'id_categoria_producto' => $categoriaId,
        ]);
    }

    private function crearVariante(
        int $productoId,
        int $marcaId,
        string $codigo,
        string $nombre = 'Variante de prueba',
    ): int {
        return (int) DB::table('variante_producto')->insertGetId([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'precio' => 10,
            'id_producto' => $productoId,
            'id_marca' => $marcaId,
        ]);
    }

    private function fakePng(string $nombre, int $padding = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nombre,
            $this->pngBytes().str_repeat('x', $padding),
        );
    }

    private function pngBytes(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/cWQAAAAASUVORK5CYII=',
        );
    }

    private function fakeJpeg(string $nombre): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nombre,
            base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q=='),
        );
    }

    private function archivoTemporalNoImagen(): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'electrofix-no-image-');
        file_put_contents($ruta, 'no es una imagen');

        return new UploadedFile(
            $ruta,
            'falsa.png',
            'image/png',
            null,
            true,
        );
    }

    private function fakeWebp(string $nombre): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nombre,
            base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAgA0JaQAA3AA/vuUAAA='),
        );
    }

    private function subidaConAlmacenamientoControlado(
        string $nombre,
        bool $fallar,
        string $rutaDestino,
    ): UploadedFile {
        $rutaTemporal = tempnam(sys_get_temp_dir(), 'electrofix-image-upload-');
        file_put_contents($rutaTemporal, $this->pngBytes());

        return new class($rutaTemporal, $nombre, $fallar, $rutaDestino) extends UploadedFile
        {
            public function __construct(
                string $rutaTemporal,
                string $nombre,
                private readonly bool $fallar,
                private readonly string $rutaDestino,
            ) {
                parent::__construct($rutaTemporal, $nombre, 'image/png', null, true);
            }

            public function store($path = '', $options = [])
            {
                if ($this->fallar) {
                    throw new RuntimeException('Fallo de almacenamiento simulado.');
                }

                Storage::disk('public')->put($this->rutaDestino, $this->get());

                return $this->rutaDestino;
            }
        };
    }

    private function crearCategoria(string $nombre): int
    {
        return (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => $nombre,
        ]);
    }

    private function crearMarca(string $nombre): int
    {
        return (int) DB::table('marca')->insertGetId([
            'nombre' => $nombre,
        ]);
    }
}
