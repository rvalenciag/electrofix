<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use DatabaseTransactions;

    public function test_un_visitante_es_redirigido_al_inicio_de_sesion(): void
    {
        $this->get(route('perfil.show'))
            ->assertRedirect(route('sesion.create'));
    }

    public function test_cada_rol_consulta_solo_su_perfil_y_se_muestran_codigo_y_rol(): void
    {
        foreach (['CLIENTE', 'VENDEDOR', 'ADMINISTRADOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);
            $usuario->refresh();
            $otroUsuario = $this->crearUsuario('CLIENTE');

            $this->actingAs($usuario)
                ->get(route('perfil.show'))
                ->assertOk()
                ->assertSee($usuario->codigo_usuario)
                ->assertSee($rol === 'CLIENTE' ? $rol : ucfirst(mb_strtolower($rol)))
                ->assertDontSee($otroUsuario->correo);
        }
    }

    public function test_los_perfiles_internos_comparten_panel_sin_enlaces_administrativos_para_vendedor(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $administrador = $this->crearUsuario('ADMINISTRADOR');

        $this->actingAs($vendedor)
            ->get(route('perfil.show'))
            ->assertOk()
            ->assertSee('Panel interno / ElectroFix')
            ->assertSee('Código de personal')
            ->assertDontSee('Categorías y campos')
            ->assertDontSee(route('admin.categorias.index'));

        $this->actingAs($administrador)
            ->get(route('perfil.show'))
            ->assertOk()
            ->assertSee('Panel interno / ElectroFix')
            ->assertSee('Categorías y campos')
            ->assertSee('Guardar cambios');
    }

    public function test_cliente_y_administrador_actualizan_sus_datos_personales(): void
    {
        foreach (['CLIENTE', 'ADMINISTRADOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);
            $usuario->refresh();
            $correo = 'actualizado-'.str()->uuid().'@example.test';

            $this->actingAs($usuario)
                ->put(route('perfil.update'), [
                    'nombres' => 'Nombre actualizado',
                    'apellidos' => 'Apellido actualizado',
                    'correo' => $correo,
                    'telefono' => '1234567890123456789012345',
                ])
                ->assertRedirect(route('perfil.show'))
                ->assertSessionHas('status');

            $this->assertDatabaseHas('usuario', [
                'id' => $usuario->id,
                'nombres' => 'Nombre actualizado',
                'apellidos' => 'Apellido actualizado',
                'correo' => $correo,
                'telefono' => '1234567890123456789012345',
                'rol' => $rol,
                'estado' => 1,
                'codigo_usuario' => $usuario->codigo_usuario,
            ]);
        }
    }

    public function test_vendedor_no_puede_editar_datos_personales_por_peticion_directa(): void
    {
        $usuario = $this->crearUsuario('VENDEDOR');

        $this->actingAs($usuario)
            ->put(route('perfil.update'), [
                'nombres' => 'Manipulado',
                'apellidos' => 'Manipulado',
                'correo' => 'manipulado@example.test',
                'telefono' => '123',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('usuario', [
            'id' => $usuario->id,
            'nombres' => 'Usuario',
        ]);
    }

    public function test_correo_propio_con_mayusculas_es_valido_y_duplicado_no(): void
    {
        $usuario = $this->crearUsuario('CLIENTE');
        $otroUsuario = $this->crearUsuario('CLIENTE');

        $this->actingAs($usuario)
            ->put(route('perfil.update'), [
                'nombres' => 'Usuario',
                'apellidos' => 'Prueba',
                'correo' => mb_strtoupper($usuario->correo),
                'telefono' => '70000000',
            ])
            ->assertRedirect(route('perfil.show'));

        $response = $this->put(route('perfil.update'), [
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'correo' => mb_strtoupper($otroUsuario->correo),
            'telefono' => '70000000',
        ]);

        $response->assertSessionHasErrors('correo');
        $this->assertDatabaseHas('usuario', [
            'id' => $usuario->id,
            'correo' => mb_strtoupper($usuario->correo),
        ]);
    }

    public function test_campos_obligatorios_limites_y_correo_invalido_se_validan(): void
    {
        $usuario = $this->crearUsuario('CLIENTE');

        $this->actingAs($usuario)
            ->put(route('perfil.update'), [
                'nombres' => str_repeat('a', 101),
                'apellidos' => '',
                'correo' => 'correo-invalido',
                'telefono' => '',
            ])
            ->assertSessionHasErrors(['nombres', 'apellidos', 'correo', 'telefono']);
    }

    public function test_campos_manipulados_no_cambian_rol_estado_codigo_ni_otro_usuario(): void
    {
        $usuario = $this->crearUsuario('CLIENTE');
        $usuario->refresh();
        $otroUsuario = $this->crearUsuario('ADMINISTRADOR');

        $this->actingAs($usuario)
            ->put(route('perfil.update'), [
                'nombres' => 'Actualizado',
                'apellidos' => 'Prueba',
                'correo' => $usuario->correo,
                'telefono' => '70000000',
                'id' => $otroUsuario->id,
                'rol' => 'ADMINISTRADOR',
                'estado' => 0,
                'codigo_usuario' => 'CLI-999999',
            ])
            ->assertRedirect(route('perfil.show'));

        $this->assertDatabaseHas('usuario', [
            'id' => $usuario->id,
            'rol' => 'CLIENTE',
            'estado' => 1,
            'codigo_usuario' => $usuario->codigo_usuario,
        ]);
        $this->assertDatabaseHas('usuario', [
            'id' => $otroUsuario->id,
            'rol' => 'ADMINISTRADOR',
        ]);
    }

    public function test_los_tres_roles_cambian_contrasena_con_actual_correcta(): void
    {
        foreach (['CLIENTE', 'VENDEDOR', 'ADMINISTRADOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);

            $this->actingAs($usuario)
                ->put(route('perfil.contrasena.update'), [
                    'contrasena_actual' => 'clave-segura-123',
                    'contrasena' => 'nueva-clave-segura',
                    'contrasena_confirmation' => 'nueva-clave-segura',
                ])
                ->assertRedirect(route('perfil.show'))
                ->assertSessionHas('status');

            $this->assertTrue(Hash::check(
                'nueva-clave-segura',
                $usuario->fresh()->contrasena,
            ));
        }
    }

    public function test_errores_de_contrasena_no_persisten_ninguna_contrasena(): void
    {
        $usuario = $this->crearUsuario('CLIENTE');
        $hashAnterior = $usuario->contrasena;

        $response = $this->followingRedirects()
            ->actingAs($usuario)
            ->from(route('perfil.show'))
            ->put(route('perfil.contrasena.update'), [
                'contrasena_actual' => 'incorrecta',
                'contrasena' => 'nueva-clave-segura',
                'contrasena_confirmation' => 'no-coincide',
            ]);

        $response->assertOk()
            ->assertSee('data-open-on-load="true"', false)
            ->assertSee('La contraseña actual no es correcta.')
            ->assertSee('The contrasena field confirmation does not match.');
        $response->assertSessionMissing('_old_input.contrasena_actual');
        $response->assertSessionMissing('_old_input.contrasena');
        $response->assertSessionMissing('_old_input.contrasena_confirmation');
        $this->assertSame($hashAnterior, $usuario->fresh()->contrasena);

        $this->put(route('perfil.contrasena.update'), [
            'contrasena_actual' => 'clave-segura-123',
            'contrasena' => 'corta',
            'contrasena_confirmation' => 'corta',
        ])->assertSessionHasErrors('contrasena');
        $this->assertSame($hashAnterior, $usuario->fresh()->contrasena);
    }

    public function test_cuenta_inactiva_no_accede_al_perfil(): void
    {
        $usuario = $this->crearUsuario('CLIENTE', estado: 0);

        $this->actingAs($usuario)
            ->get(route('perfil.show'))
            ->assertRedirect(route('sesion.create'))
            ->assertSessionHasErrors('cuenta');
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::query()->create([
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'correo' => 'perfil-'.str()->uuid().'@example.test',
            'contrasena' => Hash::make('clave-segura-123'),
            'estado' => $estado,
            'rol' => $rol,
            'telefono' => '70000000',
        ]);
    }
}
