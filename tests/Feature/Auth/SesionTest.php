<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SesionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_un_visitante_puede_ver_el_formulario_de_inicio(): void
    {
        $response = $this->get(route('sesion.create'));

        $response->assertOk();
        $response->assertSee('Inicia sesión');
        $response->assertSee(route('registro.create'));
    }

    #[DataProvider('rolesActivos')]
    public function test_un_usuario_activo_puede_iniciar_sesion(
        string $rol,
    ): void {
        $usuario = $this->crearUsuario($rol);
        $this->get(route('sesion.create'));
        $idSesionAnterior = session()->getId();

        $response = $this->post(route('sesion.store'), [
            'correo' => mb_strtoupper($usuario->correo),
            'contrasena' => 'clave-segura-123',
        ]);

        $response->assertRedirect('/mi-perfil');
        $this->assertAuthenticatedAs($usuario, 'web');
        $this->assertNotSame($idSesionAnterior, session()->getId());
    }

    public static function rolesActivos(): array
    {
        return [
            'cliente' => ['CLIENTE'],
            'vendedor' => ['VENDEDOR'],
            'administrador' => ['ADMINISTRADOR'],
        ];
    }

    public function test_credenciales_incorrectas_no_inician_sesion(): void
    {
        $usuario = $this->crearUsuario('CLIENTE');

        $response = $this->from(route('sesion.create'))
            ->post(route('sesion.store'), [
                'correo' => $usuario->correo,
                'contrasena' => 'incorrecta',
            ]);

        $response->assertRedirect(route('sesion.create'));
        $response->assertSessionHasErrors([
            'credenciales' => 'El correo o la contraseña no son correctos.',
        ]);
        $response->assertSessionMissing('_old_input.contrasena');
        $this->assertGuest('web');
    }

    #[DataProvider('rolesActivos')]
    public function test_un_usuario_puede_cerrar_sesion_y_no_acceder_a_rutas_protegidas(
        string $rol,
    ): void {
        $usuario = $this->crearUsuario($rol);
        $this->actingAs($usuario, 'web');
        $this->registrarRutaProtegida('cuenta.activa');

        $response = $this->post(route('sesion.destroy'));

        $response->assertRedirect(route('sesion.create'));
        $response->assertSessionHas('status', 'Tu sesión se cerró correctamente.');
        $this->assertGuest('web');

        $this->get('/__prueba/cuenta-activa')
            ->assertRedirect(route('sesion.create'));
    }

    public function test_una_cuenta_inactiva_autenticada_puede_cerrar_sesion(): void
    {
        $usuario = $this->crearUsuario('CLIENTE', estado: 0);
        $this->actingAs($usuario, 'web');

        $this->post(route('sesion.destroy'))
            ->assertRedirect(route('sesion.create'))
            ->assertSessionHas('status', 'Tu sesión se cerró correctamente.');

        $this->assertGuest('web');
    }

    public function test_un_visitante_no_puede_invocar_el_cierre_de_sesion(): void
    {
        $this->post(route('sesion.destroy'))
            ->assertRedirect(route('sesion.create'));
    }

    public function test_una_cuenta_inactiva_se_identifica_solo_con_contrasena_correcta(): void
    {
        $usuario = $this->crearUsuario('CLIENTE', estado: 0);

        $respuestaIncorrecta = $this->from(route('sesion.create'))
            ->post(route('sesion.store'), [
                'correo' => $usuario->correo,
                'contrasena' => 'incorrecta',
            ]);

        $respuestaIncorrecta->assertSessionHasErrors([
            'credenciales' => 'El correo o la contraseña no son correctos.',
        ]);
        $this->assertGuest('web');

        $respuestaInactiva = $this->from(route('sesion.create'))
            ->post(route('sesion.store'), [
                'correo' => $usuario->correo,
                'contrasena' => 'clave-segura-123',
            ]);

        $respuestaInactiva->assertSessionHasErrors([
            'credenciales' => 'Tu cuenta no está habilitada.',
        ]);
        $this->assertGuest('web');
    }

    public function test_credenciales_vacias_muestran_validaciones_sin_conservar_contrasena(): void
    {
        $response = $this->from(route('sesion.create'))
            ->post(route('sesion.store'), [
                'correo' => '',
                'contrasena' => '',
            ]);

        $response->assertRedirect(route('sesion.create'));
        $response->assertSessionHasErrors(['correo', 'contrasena']);
        $response->assertSessionMissing('_old_input.contrasena');
        $this->assertGuest('web');
    }

    public function test_registro_redirige_al_inicio_de_sesion_y_el_catalogo_sigue_publico(): void
    {
        $this->post(route('registro.store'), [
            'nombres' => 'Cliente',
            'apellidos' => 'ElectroFix',
            'correo' => 'registro-'.str()->uuid().'@example.test',
            'telefono' => '70000000',
            'contrasena' => 'clave-segura-123',
            'contrasena_confirmation' => 'clave-segura-123',
        ])->assertRedirect(route('sesion.create'));

        $this->get('/')->assertRedirect(route('tienda.catalogo.index'));
    }

    public function test_cuenta_deshabilitada_pierde_la_sesion_en_la_siguiente_peticion_protegida(): void
    {
        $usuario = $this->crearUsuario('CLIENTE');
        $this->actingAs($usuario, 'web');
        $this->registrarRutaProtegida('cuenta.activa');

        $tokenAnterior = session()->token();
        DB::table('usuario')->where('id', $usuario->id)->update(['estado' => 0]);

        $response = $this->get('/__prueba/cuenta-activa');

        $response->assertRedirect(route('sesion.create'));
        $response->assertSessionHasErrors(['cuenta']);
        $this->assertGuest('web');
        $this->assertNotSame($tokenAnterior, session()->token());
    }

    public function test_middleware_de_rol_aplica_la_matriz_y_el_administrador_hereda_vendedor(): void
    {
        $this->registrarRutaProtegida('rol:VENDEDOR');

        $cliente = $this->crearUsuario('CLIENTE');
        $this->actingAs($cliente, 'web')
            ->get('/__prueba/cuenta-activa')
            ->assertForbidden();

        $vendedor = $this->crearUsuario('VENDEDOR');
        $this->actingAs($vendedor, 'web')
            ->get('/__prueba/cuenta-activa')
            ->assertOk();

        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador, 'web')
            ->get('/__prueba/cuenta-activa')
            ->assertOk();
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::query()->create([
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'correo' => 'sesion-'.str()->uuid().'@example.test',
            'contrasena' => Hash::make('clave-segura-123'),
            'estado' => $estado,
            'rol' => $rol,
            'telefono' => '70000000',
        ]);
    }

    private function registrarRutaProtegida(string $middleware): void
    {
        Route::get('/__prueba/cuenta-activa', fn (): string => 'permitido')
            ->middleware('web')
            ->middleware(['auth', 'cuenta.activa', $middleware]);
    }
}
