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
