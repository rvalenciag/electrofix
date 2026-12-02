<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use App\Services\Auth\RegistroService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use DatabaseTransactions;

    public function test_un_visitante_puede_ver_el_formulario_de_registro(): void
    {
        $response = $this->get(route('registro.create'));

        $response->assertOk();
        $response->assertSee('Crear una cuenta');
        $response->assertSee('Cancelar y volver al inicio');
    }

    public function test_cancelar_vuelve_al_inicio_sin_crear_una_cuenta(): void
    {
        $formulario = $this->get(route('registro.create'));

        $formulario->assertSee('href="/"', false);
        $this->get('/')->assertRedirect(route('tienda.catalogo.index'));

        $this->assertGuest();
    }

    public function test_registra_un_cliente_activo_con_contrasena_hasheada_y_codigo_de_postgresql(): void
    {
        $datos = $this->datosValidos();

        $response = $this->post(route('registro.store'), [
            ...$datos,
            'rol' => 'ADMINISTRADOR',
            'estado' => 0,
            'codigo_usuario' => 'PER-999999',
            'id' => 1,
        ]);

        $response->assertRedirect('/iniciar-sesion');
        $response->assertSessionHas('status');
        $this->assertGuest();

        $usuario = Usuario::query()
            ->where('correo', $datos['correo'])
            ->firstOrFail();

        $this->assertSame('CLIENTE', $usuario->rol);
        $this->assertSame(1, $usuario->estado);
        $this->assertSame('CLI-'.($usuario->id + 350999), $usuario->codigo_usuario);
        $this->assertTrue(Hash::check($datos['contrasena'], $usuario->contrasena));
        $this->assertSame(
            1,
            Usuario::query()->where('correo', $datos['correo'])->count(),
        );
    }

    public function test_una_peticion_vacia_muestra_errores_y_no_crea_una_cuenta(): void
    {
        $response = $this->from(route('registro.create'))
            ->post(route('registro.store'), []);

        $response->assertRedirect(route('registro.create'));
        $response->assertSessionHasErrors([
            'nombres',
            'apellidos',
            'correo',
            'telefono',
            'contrasena',
        ]);
        $response->assertSessionMissing('_old_input.contrasena');
        $response->assertSessionMissing('_old_input.contrasena_confirmation');
    }

    public function test_el_correo_existente_se_rechaza_sin_distinguir_mayusculas(): void
    {
        $datos = $this->datosValidos();
        app(RegistroService::class)->registrar($datos);
        $datos['correo'] = mb_strtoupper($datos['correo']);

        $response = $this->from(route('registro.create'))
            ->post(route('registro.store'), [
                ...$datos,
                'contrasena_confirmation' => $datos['contrasena'],
            ]);

        $response->assertRedirect(route('registro.create'));
        $response->assertSessionHasErrors([
            'correo' => 'Este correo electrónico ya está registrado.',
        ]);
        $this->assertSame(
            1,
            Usuario::query()->whereRaw('lower(correo) = lower(?)', [$datos['correo']])->count(),
        );
    }

    #[DataProvider('datosInvalidosDeRegistro')]
    public function test_rechaza_datos_invalidos_sin_persistir(
        array $cambios,
        string $campo,
        string $mensaje,
    ): void {
        $datos = array_replace($this->datosValidos(), $cambios);

        $response = $this->from(route('registro.create'))
            ->post(route('registro.store'), $datos);

        $response->assertRedirect(route('registro.create'));
        $response->assertSessionHasErrors([
            $campo => $mensaje,
        ]);
        $response->assertSessionMissing('_old_input.contrasena');
        $response->assertSessionMissing('_old_input.contrasena_confirmation');
        $this->assertSame(
            0,
            Usuario::query()->where('correo', $datos['correo'])->count(),
        );
    }

    public static function datosInvalidosDeRegistro(): array
    {
        return [
            'correo inválido' => [
                ['correo' => 'no-es-correo'],
                'correo',
                'Ingresa un correo electrónico válido.',
            ],
            'contraseña corta' => [
                ['contrasena' => 'corta'],
                'contrasena',
                'La contraseña debe tener al menos 8 caracteres.',
            ],
            'confirmación distinta' => [
                ['contrasena_confirmation' => 'otra-clave'],
                'contrasena',
                'La confirmación de contraseña no coincide.',
            ],
        ];
    }

    public function test_solo_la_colision_del_indice_de_correo_se_convierte_en_error_de_validacion(): void
    {
        $datos = $this->datosValidos();
        app(RegistroService::class)->registrar($datos);
        $datos['correo'] = mb_strtoupper($datos['correo']);

        try {
            app(RegistroService::class)->registrar($datos);
            $this->fail('Se esperaba un error de validación por correo duplicado.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Este correo electrónico ya está registrado.'],
                $exception->errors()['correo'],
            );
        }
    }

    public function test_otros_errores_de_base_de_datos_se_propagan(): void
    {
        $datos = $this->datosValidos();
        $datos['nombres'] = str_repeat('a', 101);

        $this->expectException(QueryException::class);

        app(RegistroService::class)->registrar($datos);
    }

    private function datosValidos(): array
    {
        return [
            'nombres' => 'Cliente de prueba',
            'apellidos' => 'ElectroFix',
            'correo' => 'registro-'.str()->uuid().'@example.test',
            'telefono' => '70000000',
            'contrasena' => 'clave-segura-123',
            'contrasena_confirmation' => 'clave-segura-123',
        ];
    }
}
