<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use App\Services\Administrador\PersonalService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PersonalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_un_administrador_activo_accede_a_personal(): void
    {
        $this->get(route('admin.personal.index'))
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE', 'VENDEDOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);
            $this->actingAs($usuario)
                ->get(route('admin.personal.index'))
                ->assertForbidden();
            $this->post(route('admin.personal.store'), $this->datosPersonal())
                ->assertForbidden();
        }

        $inactivo = $this->crearUsuario('ADMINISTRADOR', estado: 0);
        $this->actingAs($inactivo)
            ->get(route('admin.personal.index'))
            ->assertRedirect(route('sesion.create'));

        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador)
            ->get(route('admin.personal.index'))
            ->assertOk()
            ->assertSee('Gestión de personal')
            ->assertSee('Personal registrado')
            ->assertSee('Resumen de cuentas de personal');
    }

    public function test_registra_personal_con_codigo_generado_hash_y_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $datos = $this->datosPersonal();

        $this->actingAs($administrador)
            ->post(route('admin.personal.store'), $datos)
            ->assertRedirect(route('admin.personal.index'))
            ->assertSessionHas('status');

        $usuario = Usuario::query()->where('correo', $datos['correo'])->firstOrFail();

        $this->assertSame('VENDEDOR', $usuario->rol);
        $this->assertSame(1, (int) $usuario->estado);
        $this->assertMatchesRegularExpression('/^PER-\d{6,}$/', $usuario->codigo_usuario);
        $this->assertTrue(Hash::check($datos['contrasena'], $usuario->contrasena));
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Gestión de personal',
            'accion' => 'REGISTRAR_PERSONAL',
            'id_usuario' => $administrador->id,
        ]);
        $this->assertDatabaseMissing('usuario', [
            'id' => $usuario->id,
            'contrasena' => $datos['contrasena'],
        ]);
    }

    public function test_validaciones_de_registro_y_correo_existente_no_escriben(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $otro = $this->crearUsuario('CLIENTE');
        $this->actingAs($administrador);

        $this->from(route('admin.personal.index', ['registrar' => 1]))
            ->post(route('admin.personal.store'), [
                ...$this->datosPersonal(),
                'nombres' => '',
                'telefono' => '',
                'rol' => 'CLIENTE',
                'contrasena' => 'corta',
            ])
            ->assertSessionHasErrors(['nombres', 'telefono', 'rol', 'contrasena']);

        $this->post(route('admin.personal.store'), [
            ...$this->datosPersonal(),
            'correo' => mb_strtoupper($otro->correo),
        ])->assertSessionHasErrors('correo');

        $this->assertDatabaseCount('bitacora', 0);
        $this->assertDatabaseMissing('usuario', [
            'correo' => $this->datosPersonal()['correo'],
        ]);
    }

    public function test_la_colision_concurrente_del_indice_de_correo_se_traduce_y_no_deja_escrituras(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $datos = $this->datosPersonal();

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_forzar_colision_correo_personal() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF pg_trigger_depth() = 1 AND NEW.correo = 'carrera-personal@example.test' THEN
                    INSERT INTO usuario (
                        nombres, apellidos, codigo_usuario, correo, contrasena,
                        estado, rol, telefono
                    ) VALUES (
                        'Concurrente', 'Prueba', 'PER-999998', 'carrera-personal@example.test',
                        'hash', 1, 'VENDEDOR', '70000000'
                    );
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_colision_correo_personal
            BEFORE INSERT ON usuario
            FOR EACH ROW EXECUTE FUNCTION test_forzar_colision_correo_personal();
            SQL);

        $datos['correo'] = 'carrera-personal@example.test';

        $this->actingAs($administrador)
            ->from(route('admin.personal.index', ['registrar' => 1]))
            ->post(route('admin.personal.store'), $datos)
            ->assertSessionHasErrors('correo');

        $this->assertDatabaseMissing('usuario', [
            'correo' => 'carrera-personal@example.test',
        ]);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_actualiza_otro_personal_y_contrasena_vacia_conserva_hash(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $personal = $this->crearUsuario('VENDEDOR');
        $hashAnterior = $personal->contrasena;

        $this->actingAs($administrador)
            ->put(route('admin.personal.update', $personal->id), [
                'nombres' => 'Nombre editado',
                'apellidos' => 'Apellido editado',
                'correo' => $personal->correo,
                'telefono' => '1234567890123456789012345',
                'contrasena' => '',
                'rol' => 'ADMINISTRADOR',
                'estado' => 0,
                'codigo_usuario' => 'PER-999999',
            ])
            ->assertRedirect(route('admin.personal.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('usuario', [
            'id' => $personal->id,
            'nombres' => 'Nombre editado',
            'apellidos' => 'Apellido editado',
            'rol' => 'ADMINISTRADOR',
            'estado' => 1,
            'codigo_usuario' => $personal->fresh()->codigo_usuario,
            'telefono' => '1234567890123456789012345',
        ]);
        $this->assertSame($hashAnterior, $personal->fresh()->contrasena);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTUALIZAR_PERSONAL',
            'id_usuario' => $administrador->id,
            'detalle' => "Cuenta {$personal->id}; rol ADMINISTRADOR; estado 1.",
        ]);
    }

    public function test_rechaza_datos_invalidos_correo_duplicado_y_cliente_como_destino(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $personal = $this->crearUsuario('VENDEDOR');
        $otro = $this->crearUsuario('VENDEDOR');
        $cliente = $this->crearUsuario('CLIENTE');
        $this->actingAs($administrador);

        $this->put(route('admin.personal.update', $personal->id), [
            'nombres' => str_repeat('a', 101),
            'apellidos' => '',
            'correo' => 'correo-invalido',
            'telefono' => str_repeat('1', 26),
            'contrasena' => 'corta',
            'rol' => 'CLIENTE',
        ])->assertSessionHasErrors([
            'nombres', 'apellidos', 'correo', 'telefono', 'contrasena', 'rol',
        ]);

        $this->put(route('admin.personal.update', $personal->id), [
            'nombres' => 'Nombre',
            'apellidos' => 'Apellido',
            'correo' => mb_strtoupper($otro->correo),
            'telefono' => '70000000',
            'rol' => 'VENDEDOR',
        ])->assertSessionHasErrors('correo');

        $this->put(route('admin.personal.update', $cliente->id), [
            'nombres' => 'Cliente',
            'apellidos' => 'Prueba',
            'correo' => $cliente->correo,
            'telefono' => '70000000',
            'rol' => 'ADMINISTRADOR',
        ])->assertSessionHasErrors('personal');

        $this->assertDatabaseHas('usuario', [
            'id' => $personal->id,
            'nombres' => $personal->nombres,
            'rol' => 'VENDEDOR',
        ]);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_no_permite_cambiar_rol_propio_ni_desactivar_la_cuenta_propia(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador);

        $this->put(route('admin.personal.update', $administrador->id), [
            'nombres' => $administrador->nombres,
            'apellidos' => $administrador->apellidos,
            'correo' => $administrador->correo,
            'telefono' => $administrador->telefono,
            'rol' => 'VENDEDOR',
        ])->assertSessionHasErrors('rol');

        $this->post(route('admin.personal.desactivar', $administrador->id))
            ->assertSessionHasErrors('personal');

        $this->assertDatabaseHas('usuario', [
            'id' => $administrador->id,
            'rol' => 'ADMINISTRADOR',
            'estado' => 1,
        ]);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_activa_y_desactiva_cuenta_con_confirmacion_y_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $personal = $this->crearUsuario('VENDEDOR', estado: 0);
        $this->actingAs($administrador);

        $this->get(route('admin.personal.index', ['confirmar_estado' => $personal->id]))
            ->assertOk()
            ->assertSee('Activar cuenta de personal')
            ->assertSee('Cancelar');

        $this->post(route('admin.personal.activar', $personal->id))
            ->assertRedirect(route('admin.personal.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('bitacora', [
            'accion' => 'ACTIVAR_PERSONAL',
            'id_usuario' => $administrador->id,
        ]);

        $this->get(route('admin.personal.index', ['confirmar_estado' => $personal->id]))
            ->assertOk()
            ->assertSee('Desactivar cuenta de personal')
            ->assertSee('Cancelar');

        $this->post(route('admin.personal.desactivar', $personal->id))
            ->assertRedirect(route('admin.personal.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('usuario', [
            'id' => $personal->id,
            'estado' => 0,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'DESACTIVAR_PERSONAL',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_estado_obsoleto_y_usuario_inexistente_se_rechazan_sin_auditoria(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $personal = $this->crearUsuario('VENDEDOR');
        $this->actingAs($administrador);

        $this->post(route('admin.personal.activar', $personal->id))
            ->assertSessionHasErrors('personal');

        $this->put(route('admin.personal.update', 999999), [
            'nombres' => 'Nombre',
            'apellidos' => 'Apellido',
            'correo' => 'ausente@example.test',
            'telefono' => '70000000',
            'rol' => 'VENDEDOR',
        ])->assertSessionHasErrors('personal');

        $this->post(route('admin.personal.desactivar', 999999))
            ->assertSessionHasErrors('personal');

        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_cancelar_modal_no_escribe_y_busqueda_filtros_paginacion_solo_muestran_personal(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $vendedor = $this->crearUsuario('VENDEDOR');
        $otroVendedor = $this->crearUsuario('VENDEDOR', estado: 0);
        $this->crearUsuario('CLIENTE');

        $response = $this->actingAs($administrador)
            ->get(route('admin.personal.index', [
                'buscar' => $vendedor->nombres,
                'rol' => 'VENDEDOR',
                'estado' => '1',
                'por_pagina' => 10,
            ]));

        $response->assertOk()
            ->assertSee($vendedor->correo)
            ->assertDontSee($otroVendedor->correo)
            ->assertDontSee('CLIENTE');

        $this->get(route('admin.personal.index', [
            'confirmar_estado' => $otroVendedor->id,
        ]))->assertOk()->assertSee('Cancelar');

        $this->assertDatabaseHas('usuario', [
            'id' => $otroVendedor->id,
            'estado' => 0,
        ]);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_falla_de_auditoria_revierte_el_registro(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $datos = $this->datosPersonal();
        $this->actingAs($administrador);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_personal() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Error simulado de auditoría';
            END;
            $$;

            CREATE TRIGGER tr_test_fallar_auditoria_personal
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_personal();
            SQL);

        try {
            app(PersonalService::class)->registrar($datos);
            self::fail('La falla de auditoría debía revertir el registro.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('usuario', ['correo' => $datos['correo']]);
            $this->assertDatabaseCount('bitacora', 0);
        }
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::factory()->create([
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'rol' => $rol,
            'estado' => $estado,
            'telefono' => '70000000',
        ]);
    }

    /**
     * @return array{nombres: string, apellidos: string, correo: string, telefono: string, contrasena: string, rol: string}
     */
    private function datosPersonal(): array
    {
        return [
            'nombres' => 'María',
            'apellidos' => 'Paz',
            'correo' => 'personal-'.str()->uuid().'@example.test',
            'telefono' => '70000000',
            'contrasena' => 'clave-segura-123',
            'rol' => 'VENDEDOR',
        ];
    }
}
