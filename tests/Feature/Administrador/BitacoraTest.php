<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BitacoraTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_el_administrador_activo_puede_consultar_la_bitacora(): void
    {
        $this->get(route('admin.bitacora.index'))
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE', 'VENDEDOR'] as $rol) {
            $this->actingAs($this->crearUsuario($rol))
                ->get(route('admin.bitacora.index'))
                ->assertForbidden();
        }

        $this->actingAs($this->crearUsuario('ADMINISTRADOR', 0))
            ->get(route('admin.bitacora.index'))
            ->assertRedirect(route('sesion.create'));

        $this->actingAs($this->crearUsuario('ADMINISTRADOR'))
            ->get(route('admin.bitacora.index'))
            ->assertOk()
            ->assertSee('Registro de actividades')
            ->assertSee('No se encontraron registros');
    }

    public function test_lista_filtra_ordena_pagina_y_muestra_el_tipo_de_usuario(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $vendedor = $this->crearUsuario('VENDEDOR');

        foreach (range(1, 12) as $numero) {
            DB::table('bitacora')->insert([
                'fecha_hora' => $numero === 1 ? '2026-12-02 12:00:00+00' : '2026-12-01 12:00:00+00',
                'modulo' => 'INVENTARIO',
                'accion' => $numero % 2 === 0 ? 'AJUSTE_STOCK' : 'ACTUALIZAR_PERSONAL',
                'detalle' => "Evento {$numero}",
                'id_usuario' => $numero === 1 ? null : ($numero % 2 === 0 ? $vendedor->id : $administrador->id),
            ]);
        }

        $respuesta = $this->actingAs($administrador)
            ->get(route('admin.bitacora.index'))
            ->assertOk();

        $this->assertSame(10, $respuesta->viewData('registros')->count());
        $this->assertSame(12, $respuesta->viewData('registros')->total());
        $respuesta->assertSee('Evento 12')
            ->assertSee('No identificado');

        $this->get(route('admin.bitacora.index', [
            'modulo' => 'INVENTARIO',
            'accion' => 'AJUSTE_STOCK',
            'usuario' => (string) $vendedor->id,
        ]))
            ->assertOk()
            ->assertSee('Evento 12')
            ->assertDontSee('Evento 11');

        $segundaPagina = route('admin.bitacora.index', ['page' => 2, 'modulo' => 'INVENTARIO']);
        $this->get($segundaPagina)
            ->assertOk()
            ->assertSee('modulo=INVENTARIO', false);
    }

    public function test_rango_de_fechas_es_inclusivo_en_la_hora_local_y_rechaza_errores(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        DB::table('bitacora')->insert([
            [
                'fecha_hora' => '2026-12-01 03:59:59+00',
                'modulo' => 'INVENTARIO',
                'accion' => 'ANTES_DEL_DIA_LOCAL',
                'id_usuario' => $administrador->id,
            ],
            [
                'fecha_hora' => '2026-12-01 04:00:00+00',
                'modulo' => 'INVENTARIO',
                'accion' => 'INICIO_DEL_DIA_LOCAL',
                'id_usuario' => $administrador->id,
            ],
            [
                'fecha_hora' => '2026-12-02 03:59:59+00',
                'modulo' => 'INVENTARIO',
                'accion' => 'FIN_DEL_DIA_LOCAL',
                'id_usuario' => $administrador->id,
            ],
            [
                'fecha_hora' => '2026-12-02 04:00:00+00',
                'modulo' => 'INVENTARIO',
                'accion' => 'DESPUES_DEL_DIA_LOCAL',
                'id_usuario' => $administrador->id,
            ],
        ]);

        $this->actingAs($administrador)
            ->get(route('admin.bitacora.index', [
                'desde' => '2026-12-01',
                'hasta' => '2026-12-01',
            ]))
            ->assertOk()
            ->assertSee('Inicio del dia local')
            ->assertSee('Fin del dia local')
            ->assertSee('01/12/2026')
            ->assertDontSee('30/11/2026')
            ->assertDontSee('02/12/2026');

        $this->get(route('admin.bitacora.index', [
            'desde' => '2026-02-30',
            'hasta' => '2026-12-01',
        ]))
            ->assertRedirect(route('admin.bitacora.index'))
            ->assertSessionHasErrors('desde');

        $this->get(route('admin.bitacora.index', [
            'desde' => '2026-12-02',
            'hasta' => '2026-12-01',
        ]))
            ->assertRedirect(route('admin.bitacora.index'))
            ->assertSessionHasErrors('hasta');
    }

    public function test_avisa_cuando_el_registro_seleccionado_ya_no_esta_disponible(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');

        $this->actingAs($administrador)
            ->get(route('admin.bitacora.index', ['registro' => 999999]))
            ->assertOk()
            ->assertSee('El registro solicitado ya no está disponible.');

        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_reconoce_eventos_automaticos_por_accion_aunque_tengan_usuario_asociado(): void
    {
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        DB::table('bitacora')->insert([
            'fecha_hora' => '2026-12-01 12:00:00+00',
            'modulo' => 'PAGOS',
            'accion' => 'QR_SALDO_EXPIRADO',
            'detalle' => 'Vencimiento procesado automáticamente.',
            'id_usuario' => $administrador->id,
        ]);

        $respuesta = $this->actingAs($administrador)
            ->get(route('admin.bitacora.index', ['usuario' => 'sistema']))
            ->assertOk()
            ->assertSee('Sistema')
            ->assertSee('Vencimiento procesado automáticamente.');

        $this->assertMatchesRegularExpression(
            '/<td class="px-3 py-2">\s*<span[^>]*>\s*Sistema\s*<\/span>\s*<\/td>/',
            $respuesta->getContent(),
        );
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::factory()->create([
            'nombres' => 'Usuario',
            'apellidos' => $rol,
            'rol' => $rol,
            'estado' => $estado,
        ]);
    }
}
