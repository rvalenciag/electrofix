<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use App\Services\Administrador\CategoriaService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoriaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_el_administrador_activo_puede_consultar_y_operar_categorias(): void
    {
        $this->get(route('admin.categorias.index'))
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE', 'VENDEDOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);

            $this->actingAs($usuario)
                ->get(route('admin.categorias.index'))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->post(route('admin.categorias.store'), ['nombre' => 'No autorizada'])
                ->assertForbidden();
        }

        $administrador = $this->crearUsuario('ADMINISTRADOR', 0);

        $this->actingAs($administrador)
            ->get(route('admin.categorias.index'))
            ->assertRedirect(route('sesion.create'));

        $this->assertDatabaseMissing('categoria_producto', ['nombre' => 'No autorizada']);

        $administradorActivo = $this->crearUsuario('ADMINISTRADOR');

        $this->actingAs($administradorActivo)
            ->get(route('admin.categorias.index'))
            ->assertOk()
            ->assertSee('Categorías y campos')
            ->assertSee('Panel interno / Categorías y campos')
            ->assertSee('Aún no hay categorías.');
    }

    public function test_administrador_crea_y_actualiza_categoria_con_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $padre = $this->crearCategoria('Audio');

        $this->actingAs($administrador)
            ->post(route('admin.categorias.store'), [
                'nombre' => '  Parlantes  ',
                'id_categoria_padre' => $padre,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $categoriaId = (int) DB::table('categoria_producto')
            ->where('nombre', 'Parlantes')
            ->value('id');

        $this->assertDatabaseHas('categoria_producto', [
            'id' => $categoriaId,
            'nombre' => 'Parlantes',
            'id_categoria_padre' => $padre,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Categorías y campos',
            'accion' => 'CREAR_CATEGORIA',
            'id_usuario' => $administrador->id,
        ]);

        $this->put(route('admin.categorias.update', $categoriaId), [
            'nombre' => 'Parlantes Bluetooth',
            'id_categoria_padre' => '',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('categoria_producto', [
            'id' => $categoriaId,
            'nombre' => 'Parlantes Bluetooth',
            'id_categoria_padre' => null,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTUALIZAR_CATEGORIA',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_categoria_duplicada_y_datos_invalidos_no_se_guardan(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');

        $this->actingAs($administrador)
            ->from(route('admin.categorias.index'))
            ->post(route('admin.categorias.store'), ['nombre' => ' audio '])
            ->assertSessionHasErrors('nombre');

        $this->post(route('admin.categorias.store'), [
            'nombre' => str_repeat('a', 101),
        ])->assertSessionHasErrors('nombre');

        $this->post(route('admin.categorias.store'), [
            'nombre' => 'Altavoces',
            'id_categoria_padre' => 32000,
        ])->assertSessionHasErrors('id_categoria_padre');

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => '',
            'tipo_dato' => 'TEXTO',
            'obligatorio' => '0',
            'orden' => '0',
        ])->assertSessionHasErrors(['nombre', 'orden']);

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => str_repeat('a', 101),
            'tipo_dato' => 'TEXTO',
            'unidad' => str_repeat('a', 41),
            'obligatorio' => 'invalido',
            'orden' => '1',
        ])->assertSessionHasErrors(['nombre', 'unidad', 'obligatorio']);

        $this->assertDatabaseCount('categoria_producto', 1);
        $this->assertDatabaseCount('campo_categoria', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_restricciones_de_indices_manejan_conflictos_que_aparecen_al_insertar(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_forzar_conflicto_categoria() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF pg_trigger_depth() = 1 AND NEW.nombre = 'RACE_CATEGORIA' THEN
                    INSERT INTO categoria_producto (nombre, id_categoria_padre)
                    VALUES (NEW.nombre, NEW.id_categoria_padre);
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_forzar_conflicto_categoria
            BEFORE INSERT ON categoria_producto
            FOR EACH ROW EXECUTE FUNCTION test_forzar_conflicto_categoria();

            CREATE FUNCTION test_forzar_conflicto_campo() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF pg_trigger_depth() = 1 AND NEW.nombre = 'RACE_NOMBRE' THEN
                    INSERT INTO campo_categoria (
                        nombre, tipo_dato, obligatorio, orden, id_categoria_producto
                    ) VALUES (
                        NEW.nombre, NEW.tipo_dato, NEW.obligatorio,
                        NEW.orden + 1, NEW.id_categoria_producto
                    );
                ELSIF pg_trigger_depth() = 1 AND NEW.nombre = 'RACE_ORDEN' THEN
                    INSERT INTO campo_categoria (
                        nombre, tipo_dato, obligatorio, orden, id_categoria_producto
                    ) VALUES (
                        'RACE_ORDEN_CONCURRENTE', NEW.tipo_dato, NEW.obligatorio,
                        NEW.orden, NEW.id_categoria_producto
                    );
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_forzar_conflicto_campo
            BEFORE INSERT ON campo_categoria
            FOR EACH ROW EXECUTE FUNCTION test_forzar_conflicto_campo();
            SQL);

        $this->actingAs($administrador)
            ->post(route('admin.categorias.store'), ['nombre' => 'RACE_CATEGORIA'])
            ->assertSessionHasErrors('nombre');

        $categoria = $this->crearCategoria('Audio');

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => 'RACE_NOMBRE',
            'tipo_dato' => 'TEXTO',
            'obligatorio' => '0',
            'orden' => '1',
        ])->assertSessionHasErrors('nombre');

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => 'RACE_ORDEN',
            'tipo_dato' => 'TEXTO',
            'obligatorio' => '0',
            'orden' => '1',
        ])->assertSessionHasErrors('orden');

        $this->assertDatabaseCount('campo_categoria', 0);
        $this->assertDatabaseCount('bitacora', 0);
        $this->assertDatabaseMissing('categoria_producto', ['nombre' => 'RACE_CATEGORIA']);
    }

    public function test_categoria_rechaza_ciclos_directos_y_transitivos(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $abuela = $this->crearCategoria('Audio');
        $madre = $this->crearCategoria('Altavoces', $abuela);
        $hija = $this->crearCategoria('Bluetooth', $madre);

        $this->actingAs($administrador)
            ->put(route('admin.categorias.update', $abuela), [
                'nombre' => 'Audio',
                'id_categoria_padre' => $abuela,
            ])
            ->assertSessionHasErrors('id_categoria_padre');

        $this->put(route('admin.categorias.update', $abuela), [
            'nombre' => 'Audio',
            'id_categoria_padre' => $hija,
        ])->assertSessionHasErrors('id_categoria_padre');

        $this->assertDatabaseHas('categoria_producto', [
            'id' => $abuela,
            'id_categoria_padre' => null,
        ]);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_no_elimina_categoria_con_hijos_campos_o_productos_y_si_elimina_una_libre(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $padre = $this->crearCategoria('Audio');
        $hija = $this->crearCategoria('Parlantes', $padre);
        $conCampo = $this->crearCategoria('Video');
        $this->crearCampo($conCampo, 'Resolución');
        $conProducto = $this->crearCategoria('Accesorios');
        $this->crearProducto($conProducto);

        $this->actingAs($administrador)
            ->from(route('admin.categorias.index', [
                'categoria' => $padre,
                'confirmar_categoria' => $padre,
            ]))
            ->delete(route('admin.categorias.destroy', $padre))
            ->assertRedirect();

        $this->get(route('admin.categorias.index', [
            'categoria' => $padre,
            'confirmar_categoria' => $padre,
        ]))
            ->assertOk()
            ->assertSee('data-open-on-load="true"', false)
            ->assertSee('No se puede eliminar esta categoría');

        $this->delete(route('admin.categorias.destroy', $conCampo))
            ->assertSessionHasErrors('categoria');

        $this->delete(route('admin.categorias.destroy', $conProducto))
            ->assertSessionHasErrors('categoria');

        $libre = $this->crearCategoria('Limpieza');
        $this->delete(route('admin.categorias.destroy', $libre))
            ->assertRedirect(route('admin.categorias.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('categoria_producto', ['id' => $hija]);
        $this->assertDatabaseMissing('categoria_producto', ['id' => $libre]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ELIMINAR_CATEGORIA',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_gestiona_campos_orden_unico_cancelacion_y_errores(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');
        $this->actingAs($administrador);

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'nuevo_campo' => 1,
        ]))
            ->assertOk()
            ->assertSee('Nuevo campo para Audio')
            ->assertSee('name="_token"', false);

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => '  Potencia  ',
            'tipo_dato' => 'ENTERO',
            'unidad' => ' W ',
            'obligatorio' => '1',
            'orden' => '1',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $campoId = (int) DB::table('campo_categoria')
            ->where('nombre', 'Potencia')
            ->value('id');
        $this->assertDatabaseHas('campo_categoria', [
            'id' => $campoId,
            'nombre' => 'Potencia',
            'unidad' => 'W',
            'obligatorio' => true,
            'orden' => 1,
            'id_categoria_producto' => $categoria,
        ]);

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => ' potencia ',
            'tipo_dato' => 'ENTERO',
            'obligatorio' => '0',
            'orden' => '2',
        ])->assertSessionHasErrors('nombre');

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => 'Impedancia',
            'tipo_dato' => 'NO_VALIDO',
            'obligatorio' => '0',
            'orden' => '2',
        ])->assertSessionHasErrors('tipo_dato');

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => 'Impedancia',
            'tipo_dato' => 'ENTERO',
            'obligatorio' => '0',
            'orden' => '1',
        ])->assertSessionHasErrors('orden');

        $this->assertDatabaseCount('campo_categoria', 1);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'CREAR_CAMPO',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_panel_muestra_edicion_confirmacion_y_cancelacion_sin_escrituras(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');
        $campo = $this->crearCampo($categoria, 'Potencia');
        $this->actingAs($administrador);

        $this->get(route('admin.categorias.index', ['nueva_categoria' => 1]))
            ->assertOk()
            ->assertSee('Nueva categoría')
            ->assertSee('Cancelar');

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'editar_categoria' => $categoria,
        ]))
            ->assertOk()
            ->assertSee('Actualizar');

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'confirmar_categoria' => $categoria,
        ]))
            ->assertOk()
            ->assertSee('data-open-on-load="true"', false)
            ->assertSee('¿Eliminar esta categoría?');

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'nuevo_campo' => 1,
        ]))
            ->assertOk()
            ->assertSee('Cancelar');

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'editar_campo' => $campo,
        ]))
            ->assertOk()
            ->assertSee('Actualizar');

        $this->get(route('admin.categorias.index', ['categoria' => $categoria]))
            ->assertOk()
            ->assertSee('Editar campo')
            ->assertSee('Eliminar campo');

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'confirmar_campo' => $campo,
        ]))
            ->assertOk()
            ->assertSee('data-open-on-load="true"', false)
            ->assertSee('¿Eliminar este campo?');

        $this->assertDatabaseCount('categoria_producto', 1);
        $this->assertDatabaseCount('campo_categoria', 1);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_busqueda_de_categorias_y_campos_filtra_resultados_en_el_servidor(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoriaCoincidente = $this->crearCategoria('Audio');
        $this->crearCategoria('Video');
        $this->crearCampo($categoriaCoincidente, 'Potencia');
        $this->crearCampo($categoriaCoincidente, 'Impedancia', 'ENTERO', 2);
        $this->actingAs($administrador);

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoriaCoincidente,
            'buscar' => 'Audio',
            'buscar_campo' => 'potencia',
        ]))
            ->assertOk()
            ->assertSee('data-admin-search-results="categorias"', false)
            ->assertSee('data-admin-search-results="campos"', false)
            ->assertSee('data-result-count="1"', false)
            ->assertSee('value="Audio"', false)
            ->assertSee('value="potencia"', false)
            ->assertSee('Potencia');

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoriaCoincidente,
            'buscar_campo' => 'sin coincidencias',
        ]))
            ->assertOk()
            ->assertSee('No se encontraron campos.');
    }

    public function test_actualiza_y_elimina_campo_sin_valores_y_rechaza_orden_ocupado(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');
        $campo = $this->crearCampo($categoria, 'Potencia', 'ENTERO', 1);
        $otroCampo = $this->crearCampo($categoria, 'Impedancia', 'ENTERO', 2);
        $this->actingAs($administrador);

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'editar_campo' => $campo,
        ]))
            ->assertOk()
            ->assertSee('Editando campo')
            ->assertSee('Actualizar');

        $this->put(route('admin.campos.update', [$categoria, $campo]), [
            'nombre' => 'Potencia RMS',
            'tipo_dato' => 'DECIMAL',
            'unidad' => 'W',
            'obligatorio' => '0',
            'orden' => '2',
        ])->assertSessionHasErrors('orden');

        $this->assertDatabaseHas('campo_categoria', [
            'id' => $campo,
            'nombre' => 'Potencia',
            'tipo_dato' => 'ENTERO',
            'orden' => 1,
        ]);

        $this->put(route('admin.campos.update', [$categoria, $campo]), [
            'nombre' => 'Potencia RMS',
            'tipo_dato' => 'DECIMAL',
            'unidad' => 'W',
            'obligatorio' => '0',
            'orden' => '3',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('campo_categoria', [
            'id' => $campo,
            'nombre' => 'Potencia RMS',
            'tipo_dato' => 'DECIMAL',
            'unidad' => 'W',
            'orden' => 3,
        ]);

        $this->delete(route('admin.campos.destroy', [$categoria, $otroCampo]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('campo_categoria', ['id' => $otroCampo]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTUALIZAR_CAMPO',
            'id_usuario' => $administrador->id,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ELIMINAR_CAMPO',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_campo_con_valores_no_se_elimina_ni_cambia_de_tipo_pero_admite_otros_cambios(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');
        $campo = $this->crearCampo($categoria, 'Potencia', 'ENTERO', 1);
        $variante = $this->crearProductoYVariante($categoria);
        DB::table('valor_especificacion')->insert([
            'id_variante_producto' => $variante,
            'id_campo_categoria' => $campo,
            'valor' => '10',
        ]);
        $this->actingAs($administrador);

        $this->from(route('admin.categorias.index', [
            'categoria' => $categoria,
            'confirmar_campo' => $campo,
        ]))
            ->delete(route('admin.campos.destroy', [$categoria, $campo]))
            ->assertRedirect();

        $this->get(route('admin.categorias.index', [
            'categoria' => $categoria,
            'confirmar_campo' => $campo,
        ]))
            ->assertOk()
            ->assertSee('data-open-on-load="true"', false)
            ->assertSee('No se puede eliminar este campo');

        $this->put(route('admin.campos.update', [$categoria, $campo]), [
            'nombre' => 'Potencia RMS',
            'tipo_dato' => 'DECIMAL',
            'unidad' => 'W',
            'obligatorio' => '0',
            'orden' => '1',
        ])->assertSessionHasErrors('tipo_dato');

        $this->put(route('admin.campos.update', [$categoria, $campo]), [
            'nombre' => 'Potencia RMS',
            'tipo_dato' => 'ENTERO',
            'unidad' => 'W',
            'obligatorio' => '0',
            'orden' => '2',
        ])->assertRedirect();

        $this->assertDatabaseHas('campo_categoria', [
            'id' => $campo,
            'nombre' => 'Potencia RMS',
            'unidad' => 'W',
            'orden' => 2,
        ]);
        $this->assertDatabaseHas('valor_especificacion', [
            'id_variante_producto' => $variante,
            'id_campo_categoria' => $campo,
            'valor' => '10',
        ]);
    }

    public function test_cambia_a_obligatorio_aunque_haya_variantes_sin_valor_y_no_inventa_valores(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');
        $campo = $this->crearCampo($categoria, 'Potencia', 'ENTERO', 1, false);
        $this->crearProductoYVariante($categoria);
        $this->actingAs($administrador)
            ->put(route('admin.campos.update', [$categoria, $campo]), [
                'nombre' => 'Potencia',
                'tipo_dato' => 'ENTERO',
                'obligatorio' => '1',
                'orden' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('campo_categoria', [
            'id' => $campo,
            'obligatorio' => true,
        ]);
        $this->assertDatabaseCount('valor_especificacion', 0);

        $this->post(route('admin.campos.store', $categoria), [
            'nombre' => 'Impedancia',
            'tipo_dato' => 'ENTERO',
            'obligatorio' => '1',
            'orden' => '2',
        ])->assertRedirect();

        $this->assertDatabaseHas('campo_categoria', [
            'nombre' => 'Impedancia',
            'obligatorio' => true,
            'id_categoria_producto' => $categoria,
        ]);
        $this->assertDatabaseCount('valor_especificacion', 0);
    }

    public function test_las_rutas_anidadas_no_admiten_un_campo_de_otra_categoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $categoria = $this->crearCategoria('Audio');
        $otraCategoria = $this->crearCategoria('Video');
        $campo = $this->crearCampo($otraCategoria, 'Resolución');

        $this->actingAs($administrador)
            ->put(route('admin.campos.update', [$categoria, $campo]), [
                'nombre' => 'Manipulado',
                'tipo_dato' => 'TEXTO',
                'obligatorio' => '0',
                'orden' => '1',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('campo_categoria', [
            'id' => $campo,
            'nombre' => 'Resolución',
        ]);
    }

    public function test_falla_de_auditoria_revierte_la_categoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_categoria() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.accion = 'CREAR_CATEGORIA' THEN
                    RAISE EXCEPTION 'Error simulado de auditoría';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_fallar_auditoria_categoria
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_categoria();
            SQL);

        try {
            app(CategoriaService::class)
                ->crear(['nombre' => 'Categoría sin auditoría']);

            self::fail('La falla de auditoría debía revertir la operación.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('categoria_producto', [
                'nombre' => 'Categoría sin auditoría',
            ]);
            $this->assertDatabaseCount('bitacora', 0);
        }
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::factory()->create([
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'rol' => $rol,
            'estado' => $estado,
        ]);
    }

    private function crearCategoria(string $nombre, ?int $padreId = null): int
    {
        return (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => $nombre,
            'id_categoria_padre' => $padreId,
        ]);
    }

    private function crearCampo(
        int $categoriaId,
        string $nombre,
        string $tipoDato = 'TEXTO',
        int $orden = 1,
        bool $obligatorio = false,
    ): int {
        return (int) DB::table('campo_categoria')->insertGetId([
            'nombre' => $nombre,
            'tipo_dato' => $tipoDato,
            'obligatorio' => $obligatorio,
            'orden' => $orden,
            'id_categoria_producto' => $categoriaId,
        ]);
    }

    private function crearProducto(int $categoriaId): int
    {
        return (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto de prueba',
            'id_categoria_producto' => $categoriaId,
        ]);
    }

    private function crearProductoYVariante(int $categoriaId): int
    {
        $producto = $this->crearProducto($categoriaId);
        $marca = (int) DB::table('marca')->insertGetId(['nombre' => 'Marca de prueba']);

        return (int) DB::table('variante_producto')->insertGetId([
            'codigo' => 'COD-'.str()->uuid(),
            'nombre' => 'Variante de prueba',
            'precio' => 12.50,
            'id_producto' => $producto,
            'id_marca' => $marca,
        ]);
    }
}
