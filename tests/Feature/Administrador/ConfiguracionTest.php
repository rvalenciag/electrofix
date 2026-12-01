<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use App\Services\Administrador\ConfiguracionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_el_administrador_activo_accede_a_configuracion(): void
    {
        $this->get(route('admin.configuracion.index'))
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE', 'VENDEDOR'] as $rol) {
            $usuario = $this->crearUsuario($rol);

            $this->actingAs($usuario)
                ->get(route('admin.configuracion.index'))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->put(route('admin.configuracion.plazo.update'), [
                    'plazo_vigencia_reserva' => 96,
                ])
                ->assertForbidden();
        }

        $inactivo = $this->crearUsuario('ADMINISTRADOR', 0);

        $this->actingAs($inactivo)
            ->get(route('admin.configuracion.index'))
            ->assertRedirect(route('sesion.create'));

        $administrador = $this->crearUsuario('ADMINISTRADOR');

        $this->actingAs($administrador)
            ->get(route('admin.configuracion.index'))
            ->assertOk()
            ->assertSee('Configuración del sistema')
            ->assertSee('Gestión de stock mínimo')
            ->assertSee('php artisan configuracion:inicializar');
    }

    public function test_middleware_csrf_rechaza_escrituras_sin_token_y_acepta_token_de_sesion(): void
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

        foreach ([
            '/admin/configuracion/plazo-reserva',
            '/admin/configuracion/variantes/1/stock-minimo',
        ] as $ruta) {
            $solicitudSinToken = Request::create($ruta, 'PUT');
            $solicitudSinToken->setLaravelSession($sesion);

            try {
                $middleware->handle($solicitudSinToken, fn () => response('ok'));
                self::fail('El middleware debía rechazar la solicitud sin token CSRF.');
            } catch (TokenMismatchException) {
                $this->assertTrue(true);
            }

            $solicitudConToken = Request::create($ruta, 'PUT', [
                '_token' => $sesion->token(),
            ]);
            $solicitudConToken->setLaravelSession($sesion);

            $respuesta = $middleware->handle($solicitudConToken, fn () => response('ok'));

            $this->assertSame('ok', $respuesta->getContent());
        }
    }

    public function test_consultar_no_inicializa_ni_escribe_configuracion(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');

        $this->actingAs($administrador)
            ->get(route('admin.configuracion.index'))
            ->assertOk()
            ->assertSee('Configuración no inicializada.');

        $this->assertDatabaseCount('configuracion', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_comando_inicializa_72_horas_idempotentemente_y_conserva_48_existentes(): void
    {
        $this->assertSame(0, Artisan::call('configuracion:inicializar'));

        $this->assertDatabaseHas('configuracion', [
            'id' => 1,
            'plazo_vigencia_reserva' => 72,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Configuración',
            'accion' => 'INICIALIZAR_CONFIGURACION',
            'id_usuario' => null,
        ]);

        DB::table('configuracion')
            ->where('id', 1)
            ->update(['plazo_vigencia_reserva' => 48]);

        $this->assertSame(0, Artisan::call('configuracion:inicializar'));

        $this->assertDatabaseHas('configuracion', [
            'id' => 1,
            'plazo_vigencia_reserva' => 48,
        ]);
        $this->assertDatabaseCount('bitacora', 1);
    }

    public function test_administrador_actualiza_el_plazo_y_audita_en_la_misma_operacion(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        DB::table('configuracion')->insert([
            'id' => 1,
            'plazo_vigencia_reserva' => 48,
        ]);

        $this->actingAs($administrador)
            ->put(route('admin.configuracion.plazo.update'), [
                'plazo_vigencia_reserva' => 72,
            ])
            ->assertRedirect(route('admin.configuracion.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('configuracion', [
            'id' => 1,
            'plazo_vigencia_reserva' => 72,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Configuración',
            'accion' => 'CONFIGURAR_PLAZO_RESERVA',
            'detalle' => 'Plazo de vigencia de reserva: 48 a 72 horas.',
            'id_usuario' => $administrador->id,
        ]);
    }

    public function test_plazo_invalido_o_configuracion_ausente_no_escribe(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $this->actingAs($administrador);

        foreach ([null, '', '0', '-1', '1.5', '2147483648'] as $plazo) {
            $this->put(route('admin.configuracion.plazo.update'), [
                'plazo_vigencia_reserva' => $plazo,
            ])->assertSessionHasErrors('plazo_vigencia_reserva');
        }

        $this->assertDatabaseCount('configuracion', 0);
        $this->assertDatabaseCount('bitacora', 0);

        $this->put(route('admin.configuracion.plazo.update'), [
            'plazo_vigencia_reserva' => '24',
        ])
            ->assertSessionHasErrors('plazo_vigencia_reserva')
            ->assertSessionHasErrors([
                'plazo_vigencia_reserva' => 'La configuración del sistema no está inicializada.',
            ]);

        $this->assertDatabaseCount('configuracion', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_stock_minimo_acepta_cero_y_positivo_sin_alterar_stock_ni_movimientos(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $variante = $this->crearVariante(stock: 17, stockMinimo: 0);

        $this->actingAs($administrador)
            ->put(route('admin.configuracion.stock-minimo.update', $variante), [
                'stock_minimo' => 5,
            ])
            ->assertRedirect(route('admin.configuracion.index', [
                'estado' => 'sin_configurar',
                'por_pagina' => 10,
            ]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante,
            'stock' => 17,
            'stock_minimo' => 5,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Configuración',
            'accion' => 'CONFIGURAR_STOCK_MINIMO',
            'detalle' => "Stock mínimo de la variante {$variante}: 0 a 5.",
            'id_usuario' => $administrador->id,
        ]);

        $this->put(route('admin.configuracion.stock-minimo.update', $variante), [
            'stock_minimo' => 0,
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante,
            'stock' => 17,
            'stock_minimo' => 0,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 2);
    }

    public function test_stock_minimo_invalido_o_variante_ausente_no_escribe(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $variante = $this->crearVariante(stock: 9, stockMinimo: 2);
        $this->actingAs($administrador);

        foreach ([null, '', '-1', '1.5', '2147483648'] as $stockMinimo) {
            $this->put(route('admin.configuracion.stock-minimo.update', $variante), [
                'stock_minimo' => $stockMinimo,
            ])->assertSessionHasErrors('stock_minimo');
        }

        $varianteAusente = 2147483000;

        $this->put(route('admin.configuracion.stock-minimo.update', $varianteAusente), [
            'stock_minimo' => 4,
        ])
            ->assertSessionHasErrors('variante')
            ->assertSessionHasErrors([
                'variante' => 'La variante ya no está disponible. Actualiza el listado.',
            ]);

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante,
            'stock' => 9,
            'stock_minimo' => 2,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_fallo_de_auditoria_revierte_el_plazo_y_el_stock_minimo(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $variante = $this->crearVariante(stock: 6, stockMinimo: 2);
        DB::table('configuracion')->insert([
            'id' => 1,
            'plazo_vigencia_reserva' => 48,
        ]);
        $this->actingAs($administrador);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_configuracion() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.accion IN ('CONFIGURAR_PLAZO_RESERVA', 'CONFIGURAR_STOCK_MINIMO') THEN
                    RAISE EXCEPTION 'Error simulado de auditoría de configuración';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER tr_test_fallar_auditoria_configuracion
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_configuracion();
            SQL);

        try {
            app(ConfiguracionService::class)->actualizarPlazo(72);
            self::fail('La actualización debía propagar el error de auditoría.');
        } catch (QueryException) {
            $this->assertDatabaseHas('configuracion', [
                'id' => 1,
                'plazo_vigencia_reserva' => 48,
            ]);
        }

        try {
            app(ConfiguracionService::class)->actualizarStockMinimo($variante, 7);
            self::fail('La actualización debía propagar el error de auditoría.');
        } catch (QueryException) {
            $this->assertDatabaseHas('variante_producto', [
                'id' => $variante,
                'stock' => 6,
                'stock_minimo' => 2,
            ]);
        }

        $this->assertDatabaseCount('bitacora', 0);
        $this->assertDatabaseCount('movimiento_stock', 0);
    }

    public function test_listado_busca_filtra_pagina_y_muestra_estados_desde_datos_reales(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $producto = $this->crearProducto('Pantalla OLED Galaxy');

        for ($indice = 1; $indice <= 12; $indice++) {
            $this->crearVariante(
                producto: $producto,
                codigo: "EF-CONF-{$indice}",
                nombre: "Variante {$indice}",
                stock: $indice,
                stockMinimo: $indice % 2 === 0 ? 5 : 0,
            );
        }

        $this->actingAs($administrador)
            ->get(route('admin.configuracion.index'))
            ->assertOk()
            ->assertSee('Total de artículos')
            ->assertSee('Sin mínimo')
            ->assertSee('Configurados')
            ->assertSee('type="radio"', false)
            ->assertSee('value="sin_configurar"', false)
            ->assertSee('value="configurados"', false)
            ->assertSee('value="todos"', false)
            ->assertSee('data-confirm-change', false)
            ->assertSee('<noscript>', false)
            ->assertSee('Aplicar')
            ->assertSee('EF-CONF-1')
            ->assertDontSee('EF-CONF-2')
            ->assertSee('data-admin-search-results="configuracion"', false)
            ->assertSee('data-result-count="6"', false);

        $this->get(route('admin.configuracion.index', [
            'buscar' => 'EF-CONF-12',
            'estado' => 'configurados',
            'por_pagina' => 15,
        ]))
            ->assertOk()
            ->assertSee('EF-CONF-12')
            ->assertDontSee('EF-CONF-10')
            ->assertSee('value="EF-CONF-12"', false)
            ->assertSee('value="15"', false);

        $this->get(route('admin.configuracion.index', [
            'estado' => 'todos',
            'por_pagina' => 20,
        ]))
            ->assertOk()
            ->assertSee('EF-CONF-12')
            ->assertSee('value="20"', false)
            ->assertSee('Todos');
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::factory()->create([
            'nombres' => 'Usuario',
            'apellidos' => 'Configuración',
            'rol' => $rol,
            'estado' => $estado,
        ]);
    }

    private function crearVariante(
        ?int $producto = null,
        string $codigo = 'EF-CONF-01',
        string $nombre = 'Original',
        int $stock = 0,
        int $stockMinimo = 0,
    ): int {
        $producto ??= $this->crearProducto('Producto de configuración');

        $marca = (int) DB::table('marca')->insertGetId([
            'nombre' => 'Marca '.str()->uuid(),
        ]);

        return (int) DB::table('variante_producto')->insertGetId([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'precio' => 100,
            'estado' => 'ACTIVO',
            'stock' => $stock,
            'stock_minimo' => $stockMinimo,
            'id_producto' => $producto,
            'id_marca' => $marca,
        ]);
    }

    private function crearProducto(string $nombre): int
    {
        $categoria = (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => 'Categoría '.str()->uuid(),
        ]);

        return (int) DB::table('producto')->insertGetId([
            'nombre' => $nombre,
            'estado' => 'ACTIVO',
            'id_categoria_producto' => $categoria,
        ]);
    }
}
