<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use App\Services\Administrador\MarcaService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MarcaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_un_administrador_activo_puede_consultar_marcas(): void
    {
        $this->get(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE', 'VENDEDOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);

            $this->actingAs($usuario)
                ->get(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
                ->assertForbidden();
        }

        $inactivo = $this->crearUsuario('ADMINISTRADOR', 0);
        $this->actingAs($inactivo)
            ->get(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertRedirect(route('sesion.create'));

        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertOk()
            ->assertSee('Marcas registradas')
            ->assertSee('Aún no hay marcas registradas.');
    }

    public function test_solo_un_administrador_activo_puede_modificar_marcas(): void
    {
        $this->post(route('admin.marcas.store'), ['nombre' => 'Sin sesión'])
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE', 'VENDEDOR'] as $rol) {
            $this->actingAs($this->crearUsuario($rol))
                ->post(route('admin.marcas.store'), ['nombre' => 'No autorizado'])
                ->assertForbidden();
        }

        $this->actingAs($this->crearUsuario('ADMINISTRADOR', 0))
            ->post(route('admin.marcas.store'), ['nombre' => 'Administrador inactivo'])
            ->assertRedirect(route('sesion.create'));

        $this->assertDatabaseCount('marca', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_middleware_csrf_rechaza_escritura_sin_token_y_acepta_token_de_sesion(): void
    {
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

        $solicitudSinToken = Request::create('/admin/marcas', 'POST');
        $solicitudSinToken->setLaravelSession($sesion);

        try {
            $middleware->handle($solicitudSinToken, fn () => response('ok'));
            self::fail('El middleware debía rechazar la solicitud sin token CSRF.');
        } catch (TokenMismatchException) {
            $this->assertTrue(true);
        }

        $solicitudConToken = Request::create('/admin/marcas', 'POST', [
            '_token' => $sesion->token(),
        ]);
        $solicitudConToken->setLaravelSession($sesion);

        $respuesta = $middleware->handle($solicitudConToken, fn () => response('ok'));

        $this->assertSame('ok', $respuesta->getContent());
    }

    public function test_administrador_crea_y_actualiza_una_marca_con_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador);

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'nueva_marca' => 1,
        ]))
            ->assertOk()
            ->assertSee('Nombre de la marca');

        $this->post(route('admin.marcas.store'), ['nombre' => '  Samsung  '])
            ->assertRedirect(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertSessionHas('status');

        $marcaId = (int) DB::table('marca')->where('nombre', 'Samsung')->value('id');
        $this->assertDatabaseHas('marca', [
            'id' => $marcaId,
            'nombre' => 'Samsung',
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Equipos y marcas',
            'accion' => 'CREAR_MARCA',
            'id_usuario' => $administrador->id,
        ]);

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'editar_marca' => $marcaId,
        ]))
            ->assertOk()
            ->assertSee('Actualizar');

        $this->put(route('admin.marcas.update', $marcaId), ['nombre' => 'Samsung Mobile'])
            ->assertRedirect(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('marca', [
            'id' => $marcaId,
            'nombre' => 'Samsung Mobile',
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTUALIZAR_MARCA',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_rechaza_nombre_de_marca_incompleto_largo_o_duplicado_sin_distinguir_mayusculas(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $marca = $this->crearMarca('Samsung');
        $this->actingAs($administrador);

        $this->from(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->post(route('admin.marcas.store'), ['nombre' => '   '])
            ->assertSessionHasErrors([
                'nombre' => 'Ingresa el nombre de la marca.',
            ]);

        $this->post(route('admin.marcas.store'), ['nombre' => str_repeat('a', 101)])
            ->assertSessionHasErrors([
                'nombre' => 'El nombre de la marca no puede superar 100 caracteres.',
            ]);

        $this->post(route('admin.marcas.store'), ['nombre' => 'sAmSuNg'])
            ->assertSessionHasErrors([
                'nombre' => 'Ya existe una marca con ese nombre.',
            ]);

        $this->put(route('admin.marcas.update', $marca), ['nombre' => 'SAMSUNG'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('marca', 1);
        $this->assertDatabaseHas('marca', ['id' => $marca, 'nombre' => 'SAMSUNG']);
        $this->assertDatabaseCount('bitacora', 1);
    }

    public function test_cancelar_alta_edicion_y_eliminacion_de_marca_no_modifica_datos(): void
    {
        $marca = $this->crearMarca('Samsung');
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador);

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'nueva_marca' => 1,
        ]))
            ->assertOk()
            ->assertSee('id="crear-marca"', false)
            ->assertSee('form="crear-marca"', false)
            ->assertSee('Cancelar');

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'editar_marca' => $marca,
        ]))
            ->assertOk()
            ->assertSee('form="editar-marca-'.$marca.'"', false)
            ->assertSee('Actualizar');

        $this->get(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertOk()
            ->assertSee('Eliminar')
            ->assertSee('bg-red-50', false);

        $this->get(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'confirmar_marca' => $marca,
        ]))
            ->assertOk()
            ->assertSee('Eliminar marca');

        $this->assertDatabaseCount('marca', 1);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_no_elimina_marca_con_equipos_o_variantes_y_elimina_marca_libre(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $conEquipo = $this->crearMarca('Samsung');
        $conVariante = $this->crearMarca('Apple');
        $libre = $this->crearMarca('Nokia');
        $equipo = $this->crearEquipo($conEquipo, 'Galaxy');
        $this->crearVariante($conVariante);
        $this->actingAs($administrador);

        $this->from(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'confirmar_marca' => $conEquipo,
        ]))
            ->followingRedirects()
            ->delete(route('admin.marcas.destroy', $conEquipo))
            ->assertOk()
            ->assertSee('No se puede eliminar esta marca')
            ->assertSee('1 equipo asociado');

        $this->from(route('admin.equipos-marcas.index', [
            'tab' => 'marcas',
            'confirmar_marca' => $conVariante,
        ]))
            ->followingRedirects()
            ->delete(route('admin.marcas.destroy', $conVariante))
            ->assertOk()
            ->assertSee('No se puede eliminar esta marca')
            ->assertSee('1 variante asociada');

        $this->delete(route('admin.marcas.destroy', $libre))
            ->assertRedirect(route('admin.equipos-marcas.index', ['tab' => 'marcas']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('equipo', ['id' => $equipo]);
        $this->assertDatabaseHas('marca', ['id' => $conEquipo]);
        $this->assertDatabaseHas('marca', ['id' => $conVariante]);
        $this->assertDatabaseMissing('marca', ['id' => $libre]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ELIMINAR_MARCA',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_maneja_colision_de_indice_de_marca_y_propaga_otros_errores(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->crearMarca('Samsung');
        $this->actingAs($administrador);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_forzar_conflicto_marca() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF pg_trigger_depth() = 1 AND NEW.nombre = 'RACE_MARCA' THEN
                    INSERT INTO marca (nombre) VALUES (NEW.nombre);
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_forzar_conflicto_marca
            BEFORE INSERT ON marca
            FOR EACH ROW EXECUTE FUNCTION test_forzar_conflicto_marca();
            SQL);

        $this->post(route('admin.marcas.store'), ['nombre' => 'RACE_MARCA'])
            ->assertSessionHasErrors([
                'nombre' => 'Ya existe una marca con ese nombre.',
            ]);

        $this->assertDatabaseMissing('marca', ['nombre' => 'RACE_MARCA']);
        $this->assertDatabaseCount('bitacora', 0);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_marca() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.accion = 'CREAR_MARCA' THEN
                    RAISE EXCEPTION 'Error simulado de auditoría';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_fallar_auditoria_marca
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_marca();
            SQL);

        try {
            app(MarcaService::class)->crear([
                'nombre' => 'Marca sin auditoría',
            ]);

            self::fail('La operación debía propagar el error de auditoría.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('marca', ['nombre' => 'Marca sin auditoría']);
        }
    }

    public function test_filtro_de_marcas_usa_registros_reales_y_no_datos_de_ejemplo(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $conEquipo = $this->crearMarca('Marca con equipo');
        $sinEquipo = $this->crearMarca('Marca sin equipo');
        $this->crearEquipo($conEquipo, 'Modelo real');

        $response = $this->actingAs($administrador)
            ->get(route('admin.equipos-marcas.index', [
                'tab' => 'marcas',
                'uso' => 'con_equipos',
            ]));

        $response->assertOk();
        $response->assertSee('Marca con equipo');
        $response->assertDontSee('Marca sin equipo');
        $response->assertDontSee('Samsung');
        $this->assertDatabaseHas('marca', ['id' => $sinEquipo]);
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

    private function crearEquipo(int $marcaId, string $nombre): int
    {
        return (int) DB::table('equipo')->insertGetId([
            'nombre' => $nombre,
            'modelo' => null,
            'id_marca' => $marcaId,
        ]);
    }

    private function crearVariante(int $marcaId): int
    {
        $categoria = (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => 'Categoría '.str()->uuid(),
        ]);
        $producto = (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto '.str()->uuid(),
            'id_categoria_producto' => $categoria,
        ]);

        return (int) DB::table('variante_producto')->insertGetId([
            'codigo' => 'COD-'.str()->uuid(),
            'nombre' => 'Variante',
            'precio' => 12.50,
            'id_producto' => $producto,
            'id_marca' => $marcaId,
        ]);
    }
}
