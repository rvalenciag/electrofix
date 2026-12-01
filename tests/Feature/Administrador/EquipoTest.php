<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use App\Services\Administrador\EquipoService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EquipoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_administrador_consulta_equipos_con_filtros_y_vista_vacia_real(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Marca real');
        $this->crearEquipo($marca, 'Equipo de muestra', 'Modelo-X');

        $response = $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'buscar' => 'modelo-x',
                'marca' => $marca,
            ]));

        $response->assertOk();
        $response->assertSee('Equipo de muestra');
        $response->assertSee('Modelo-X');
        $response->assertDontSee('Galaxy A14');

        $this->get(route('admin.equipos-marcas.index', [
            'buscar' => 'no existe',
        ]))
            ->assertOk()
            ->assertSee('No se encontraron equipos.');
    }

    public function test_busqueda_ajax_de_equipos_conserva_filtros_y_paginacion(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Marca Ajax');

        for ($numero = 1; $numero <= 12; $numero++) {
            $etiqueta = str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
            $this->crearEquipo($marca, 'Equipo Ajax '.$etiqueta, 'Modelo '.$etiqueta);
        }

        $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'tab' => 'equipos',
                'buscar' => 'Equipo Ajax',
                'marca' => $marca,
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'text/html',
            ])
            ->assertOk()
            ->assertSee('method="GET"', false)
            ->assertSee('data-admin-search-form="equipos"', false)
            ->assertSee('data-admin-search-input', false)
            ->assertSee('data-admin-search-results="equipos"', false)
            ->assertSee('data-result-count="12"', false)
            ->assertSee('data-admin-search-filter', false)
            ->assertSee('Equipo Ajax 01')
            ->assertDontSee('Equipo Ajax 11');

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'equipos',
            'buscar' => 'Equipo Ajax',
            'marca' => $marca,
            'page' => 2,
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'text/html',
        ])
            ->assertOk()
            ->assertSee('Equipo Ajax 11')
            ->assertSee('buscar=Equipo%20Ajax')
            ->assertSee('marca='.$marca);
    }

    public function test_busqueda_ajax_de_marcas_conserva_filtro_de_uso_y_paginacion(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');

        for ($numero = 1; $numero <= 12; $numero++) {
            $etiqueta = str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
            $marca = $this->crearMarca('Marca Ajax '.$etiqueta);
            $this->crearEquipo($marca, 'Equipo Ajax '.$etiqueta);
        }

        $this->crearMarca('Marca Ajax sin equipo');

        $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'tab' => 'marcas',
                'buscar' => 'Marca Ajax',
                'uso' => 'con_equipos',
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'text/html',
            ])
            ->assertOk()
            ->assertSee('method="GET"', false)
            ->assertSee('data-admin-search-form="marcas"', false)
            ->assertSee('data-admin-search-input', false)
            ->assertSee('data-admin-search-results="marcas"', false)
            ->assertSee('data-result-count="12"', false)
            ->assertSee('data-admin-search-filter', false)
            ->assertSee('Marca Ajax 01')
            ->assertDontSee('Marca Ajax 11');

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'buscar' => 'Marca Ajax',
            'uso' => 'con_equipos',
            'page' => 2,
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'text/html',
        ])
            ->assertOk()
            ->assertSee('Marca Ajax 11')
            ->assertSee('buscar=Marca%20Ajax')
            ->assertSee('uso=con_equipos');
    }

    public function test_rechaza_parametros_invalidos_de_busqueda_y_filtro(): void
    {
        $this->actingAs($this->crearUsuario('ADMINISTRADOR'));

        $this->getJson(route('admin.equipos-marcas.index', [
            'buscar' => ['consulta inválida'],
        ]))->assertUnprocessable();

        $this->getJson(route('admin.equipos-marcas.index', [
            'marca' => 'no-es-un-id',
        ]))->assertUnprocessable();

        $this->getJson(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'uso' => 'desconocido',
        ]))->assertUnprocessable();

        $this->getJson(route('admin.equipos-marcas.index', [
            'por_pagina' => 11,
        ]))->assertUnprocessable();

        $this->getJson(route('admin.equipos-marcas.index', [
            'por_pagina' => 'veinte',
        ]))->assertUnprocessable();
    }

    public function test_equipos_admiten_cantidades_por_pagina_permitidas_y_preservan_filtros(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Marca por página');

        for ($numero = 1; $numero <= 22; $numero++) {
            $etiqueta = str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
            $this->crearEquipo($marca, 'Equipo por página '.$etiqueta);
        }

        $default = $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'buscar' => 'Equipo por página',
                'marca' => $marca,
            ]));

        $default->assertOk()
            ->assertSeeText('Mostrando 1–10 de 22 equipos')
            ->assertSee('name="por_pagina"', false)
            ->assertSee('form="buscar-equipos-form"', false)
            ->assertSee('value="10"', false)
            ->assertSee('value="15"', false)
            ->assertSee('value="20"', false);

        $quince = $this->get(route('admin.equipos-marcas.index', [
            'buscar' => 'Equipo por página',
            'marca' => $marca,
            'por_pagina' => 15,
        ]));

        $quince->assertOk()
            ->assertSeeText('Mostrando 1–15 de 22 equipos')
            ->assertSee('value="15"', false)
            ->assertSee('buscar=Equipo%20por%20p%C3%A1gina')
            ->assertSee('por_pagina=15');

        $this->get(route('admin.equipos-marcas.index', [
            'buscar' => 'Equipo por página',
            'marca' => $marca,
            'por_pagina' => 15,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSeeText('Mostrando 16–22 de 22 equipos')
            ->assertSee('value="15"', false)
            ->assertSee('Equipo por página 22');

        $this->get(route('admin.equipos-marcas.index', [
            'buscar' => 'Equipo por página',
            'marca' => $marca,
            'por_pagina' => 20,
        ]))
            ->assertOk()
            ->assertSeeText('Mostrando 1–20 de 22 equipos')
            ->assertSee('value="20"', false);
    }

    public function test_marcas_admiten_cantidades_por_pagina_y_preservan_uso_en_paginacion(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');

        for ($numero = 1; $numero <= 22; $numero++) {
            $etiqueta = str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
            $marca = $this->crearMarca('Marca por página '.$etiqueta);
            $this->crearEquipo($marca, 'Equipo por página '.$etiqueta);
        }

        $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'tab' => 'marcas',
                'buscar' => 'Marca por página',
                'uso' => 'con_equipos',
            ]))
            ->assertOk()
            ->assertSeeText('Mostrando 1–10 de 22 marcas')
            ->assertSee('value="10"', false);

        $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'tab' => 'marcas',
                'buscar' => 'Marca por página',
                'uso' => 'con_equipos',
                'por_pagina' => 15,
            ]))
            ->assertOk()
            ->assertSeeText('Mostrando 1–15 de 22 marcas')
            ->assertSee('form="buscar-marcas-form"', false)
            ->assertSee('value="15"', false)
            ->assertSee('buscar=Marca%20por%20p%C3%A1gina')
            ->assertSee('uso=con_equipos')
            ->assertSee('por_pagina=15');

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'buscar' => 'Marca por página',
            'uso' => 'con_equipos',
            'por_pagina' => 20,
        ]))
            ->assertOk()
            ->assertSeeText('Mostrando 1–20 de 22 marcas')
            ->assertSee('value="20"', false);

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'buscar' => 'Marca por página',
            'uso' => 'con_equipos',
            'por_pagina' => 15,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSeeText('Mostrando 16–22 de 22 marcas')
            ->assertSee('value="15"', false)
            ->assertSee('Marca por página 22');
    }

    public function test_administrador_crea_y_actualiza_equipo_con_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $this->actingAs($administrador);

        $this->get(route('admin.equipos-marcas.index', ['nuevo_equipo' => 1]))
            ->assertOk()
            ->assertSee('Equipo *')
            ->assertSee('id="crear-equipo"', false)
            ->assertSee('form="crear-equipo"', false)
            ->assertSee('name="_token"', false);

        $this->post(route('admin.equipos.store'), [
            'nombre' => '  Galaxy S25  ',
            'modelo' => '  SM-S931  ',
            'id_marca' => $marca,
            'rol' => 'ADMINISTRADOR',
        ])
            ->assertRedirect(route('admin.equipos-marcas.index', ['tab' => 'equipos']))
            ->assertSessionHas('status');

        $equipoId = (int) DB::table('equipo')->where('nombre', 'Galaxy S25')->value('id');
        $this->assertDatabaseHas('equipo', [
            'id' => $equipoId,
            'nombre' => 'Galaxy S25',
            'modelo' => 'SM-S931',
            'id_marca' => $marca,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Equipos y marcas',
            'accion' => 'CREAR_EQUIPO',
            'id_usuario' => $administrador->id,
        ]);

        $this->get(route('admin.equipos-marcas.index', [
            'editar_equipo' => $equipoId,
        ]))
            ->assertOk()
            ->assertSee('form="editar-equipo-'.$equipoId.'"', false)
            ->assertSee('Actualizar');

        $this->put(route('admin.equipos.update', $equipoId), [
            'nombre' => 'Galaxy S25 Ultra',
            'modelo' => '',
            'id_marca' => $marca,
        ])
            ->assertRedirect(route('admin.equipos-marcas.index', ['tab' => 'equipos']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('equipo', [
            'id' => $equipoId,
            'nombre' => 'Galaxy S25 Ultra',
            'modelo' => null,
            'id_marca' => $marca,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTUALIZAR_EQUIPO',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_rechaza_datos_invalidos_marca_inexistente_y_longitudes_fuera_de_limite(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $this->actingAs($administrador);

        $this->from(route('admin.equipos-marcas.index', ['nuevo_equipo' => 1]))
            ->post(route('admin.equipos.store'), [
                'nombre' => '   ',
                'modelo' => str_repeat('m', 121),
                'id_marca' => 999999,
            ])
            ->assertSessionHasErrors(['nombre', 'modelo', 'id_marca']);

        $this->post(route('admin.equipos.store'), [
            'nombre' => str_repeat('n', 121),
            'modelo' => 'Modelo',
            'id_marca' => $marca,
        ])->assertSessionHasErrors([
            'nombre' => 'El nombre del equipo no puede superar 120 caracteres.',
        ]);

        $this->post(route('admin.equipos.store'), [
            'nombre' => 'Equipo',
            'modelo' => null,
        ])->assertSessionHasErrors('id_marca');

        $this->assertDatabaseCount('equipo', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_rechaza_equipo_duplicado_sin_distinguir_mayusculas_y_permite_otra_combinacion(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $otraMarca = $this->crearMarca('Xiaomi');
        $equipo = $this->crearEquipo($marca, 'Galaxy', 'SM-A');
        $this->actingAs($administrador);

        $this->post(route('admin.equipos.store'), [
            'nombre' => 'gALAXY',
            'modelo' => 'sm-a',
            'id_marca' => $marca,
        ])->assertSessionHasErrors([
            'nombre' => 'Ya existe un equipo con esa marca, nombre y modelo.',
        ]);

        $this->post(route('admin.equipos.store'), [
            'nombre' => 'GALAXY',
            'modelo' => 'SM-B',
            'id_marca' => $marca,
        ])->assertRedirect();

        $this->post(route('admin.equipos.store'), [
            'nombre' => 'Galaxy',
            'modelo' => 'SM-A',
            'id_marca' => $otraMarca,
        ])->assertRedirect();

        $this->put(route('admin.equipos.update', $equipo), [
            'nombre' => 'GALAXY',
            'modelo' => 'sm-a',
            'id_marca' => $marca,
        ])->assertRedirect();

        $this->assertDatabaseCount('equipo', 3);
        $this->assertDatabaseHas('equipo', [
            'id' => $equipo,
            'nombre' => 'GALAXY',
            'modelo' => 'sm-a',
            'id_marca' => $marca,
        ]);
    }

    public function test_cancelar_alta_edicion_y_eliminacion_de_equipo_no_modifica_datos(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $equipo = $this->crearEquipo($marca, 'Galaxy', 'SM-A');
        $this->actingAs($administrador);

        $this->get(route('admin.equipos-marcas.index', ['nuevo_equipo' => 1]))
            ->assertOk()
            ->assertSee('Cancelar');
        $this->get(route('admin.equipos-marcas.index', ['editar_equipo' => $equipo]))
            ->assertOk()
            ->assertSee('Actualizar');
        $this->get(route('admin.equipos-marcas.index'))
            ->assertOk()
            ->assertSee('Eliminar')
            ->assertSee('bg-red-50', false);
        $this->get(route('admin.equipos-marcas.index', ['confirmar_equipo' => $equipo]))
            ->assertOk()
            ->assertSee('Eliminar equipo');

        $this->assertDatabaseCount('equipo', 1);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_no_elimina_equipo_con_compatibilidades_y_elimina_equipo_libre(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $conCompatibilidad = $this->crearEquipo($marca, 'Galaxy A');
        $libre = $this->crearEquipo($marca, 'Galaxy B');
        $producto = $this->crearProducto();
        DB::table('compatibilidad')->insert([
            'id_producto' => $producto,
            'id_equipo' => $conCompatibilidad,
            'observacion' => null,
        ]);
        $this->actingAs($administrador);

        $this->from(route('admin.equipos-marcas.index', [
            'confirmar_equipo' => $conCompatibilidad,
        ]))
            ->followingRedirects()
            ->delete(route('admin.equipos.destroy', $conCompatibilidad))
            ->assertOk()
            ->assertSee('No se puede eliminar este equipo')
            ->assertSee('1 producto asociado');

        $this->delete(route('admin.equipos.destroy', $libre))
            ->assertRedirect(route('admin.equipos-marcas.index', ['tab' => 'equipos']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('equipo', ['id' => $conCompatibilidad]);
        $this->assertDatabaseHas('compatibilidad', [
            'id_producto' => $producto,
            'id_equipo' => $conCompatibilidad,
        ]);
        $this->assertDatabaseMissing('equipo', ['id' => $libre]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ELIMINAR_EQUIPO',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_maneja_colision_de_indice_del_equipo_y_revierte_si_falla_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $this->actingAs($administrador);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_forzar_conflicto_equipo() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF pg_trigger_depth() = 1 AND NEW.nombre = 'RACE_EQUIPO' THEN
                    INSERT INTO equipo (nombre, modelo, id_marca)
                    VALUES (NEW.nombre, NEW.modelo, NEW.id_marca);
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_forzar_conflicto_equipo
            BEFORE INSERT ON equipo
            FOR EACH ROW EXECUTE FUNCTION test_forzar_conflicto_equipo();
            SQL);

        $this->post(route('admin.equipos.store'), [
            'nombre' => 'RACE_EQUIPO',
            'modelo' => 'RACE',
            'id_marca' => $marca,
        ])->assertSessionHasErrors([
            'nombre' => 'Ya existe un equipo con esa marca, nombre y modelo.',
        ]);

        $this->assertDatabaseMissing('equipo', ['nombre' => 'RACE_EQUIPO']);
        $this->assertDatabaseCount('bitacora', 0);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_equipo() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.accion = 'CREAR_EQUIPO' THEN
                    RAISE EXCEPTION 'Error simulado de auditoría';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_fallar_auditoria_equipo
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_equipo();
            SQL);

        try {
            app(EquipoService::class)->crear([
                'nombre' => 'Equipo sin auditoría',
                'modelo' => null,
                'id_marca' => $marca,
            ]);

            self::fail('La operación debía propagar el error de auditoría.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('equipo', ['nombre' => 'Equipo sin auditoría']);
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

    private function crearMarca(string $nombre): int
    {
        return (int) DB::table('marca')->insertGetId(['nombre' => $nombre]);
    }

    private function crearEquipo(int $marcaId, string $nombre, ?string $modelo = null): int
    {
        return (int) DB::table('equipo')->insertGetId([
            'nombre' => $nombre,
            'modelo' => $modelo,
            'id_marca' => $marcaId,
        ]);
    }

    private function crearProducto(): int
    {
        $categoria = (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => 'Categoría '.str()->uuid(),
        ]);

        return (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto '.str()->uuid(),
            'id_categoria_producto' => $categoria,
        ]);
    }
}
