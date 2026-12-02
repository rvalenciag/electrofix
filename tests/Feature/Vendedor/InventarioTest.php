<?php

namespace Tests\Feature\Vendedor;

use App\Models\Usuario;
use App\Services\Inventario\InventarioService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventarioTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendedor_y_administrador_consultan_inventario_real_y_sus_filtros_get(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $administrador = $this->crearUsuario('ADMINISTRADOR');
        $variante = $this->crearVariante(stock: 8, stockMinimo: 3);

        foreach ([$vendedor, $administrador] as $usuario) {
            $this->actingAs($usuario)
                ->get(route('vendedor.inventario.index'))
                ->assertOk()
                ->assertSee('Artículos registrados')
                ->assertSee('Stock bajo')
                ->assertSee('Agotados')
                ->assertSee('Físico')
                ->assertSee('Reservado')
                ->assertSee('QR pend.')
                ->assertSee('Disponible')
                ->assertSee('name="buscar"', false)
                ->assertSee('method="GET"', false)
                ->assertSee('name="por_pagina"', false)
                ->assertSee('form="filtros-inventario-form"', false)
                ->assertSee('data-inventario-filtros', false)
                ->assertSee('data-inventario-listado', false)
                ->assertSee('data-inventario-paginacion', false)
                ->assertSee($variante['codigo']);
        }
    }

    public function test_consulta_calcula_reservas_qr_disponible_y_alertas_sin_duplicar_pagos(): void
    {
        $this->crearUsuario('VENDEDOR');
        $cliente = $this->crearUsuario('CLIENTE');
        $variante = $this->crearVariante(stock: 10, stockMinimo: 8);
        $reservaParcial = $this->crearCompraWeb(
            $cliente->id,
            $variante['id'],
            3,
            'PENDIENTE',
        );
        $this->crearPagoConfirmado($reservaParcial, 50, 'QR');
        $this->crearPagoConfirmado($reservaParcial, 10, 'EFECTIVO');
        $this->crearPagoConfirmado($reservaParcial, 5, 'EFECTIVO');

        $reservaPagada = $this->crearCompraWeb(
            $cliente->id,
            $variante['id'],
            4,
            'PENDIENTE',
        );
        $this->crearPagoConfirmado($reservaPagada, 50, 'QR');
        $this->crearPagoConfirmado($reservaPagada, 50, 'EFECTIVO');

        $compraPendiente = $this->crearCompraWeb(
            $cliente->id,
            $variante['id'],
            2,
            'PENDIENTE_PAGO',
        );
        $this->crearPagoPendiente($compraPendiente, now()->addMinutes(3));

        $datos = app(InventarioService::class)->datosPantalla([]);
        $articulo = $datos['variantes']->first();

        $this->assertSame(3, (int) $articulo->unidades_reservadas);
        $this->assertSame(2, (int) $articulo->qr_pendientes);
        $this->assertSame(8, (int) $articulo->unidades_disponibles);
        $this->assertSame(1, $datos['stockBajo']);
        $this->assertSame(0, $datos['agotados']);

        $sinMinimo = $this->crearVariante(
            codigo: 'INV-CERO-MINIMO',
            stock: 0,
            stockMinimo: 0,
        );
        $datos = app(InventarioService::class)->datosPantalla([]);

        $this->assertSame(1, $datos['agotados']);
        $this->assertSame(1, $datos['stockBajo']);
        $this->assertSame(0, (int) $datos['variantes']
            ->firstWhere('id', $sinMinimo['id'])
            ->stock_minimo);
    }

    public function test_inventario_compromete_qr_inicial_de_compra_directa(): void
    {
        $this->crearUsuario('VENDEDOR');
        $cliente = $this->crearUsuario('CLIENTE');
        $variante = $this->crearVariante(stock: 5, stockMinimo: 0);
        $compra = $this->crearCompraWeb(
            $cliente->id,
            $variante['id'],
            3,
            'PENDIENTE_PAGO',
            0,
        );
        $this->crearPagoPendiente($compra, now()->addMinutes(3), 100);

        $articulo = app(InventarioService::class)
            ->datosPantalla([])['variantes']
                ->firstWhere('id', $variante['id']);

        $this->assertSame(3, (int) $articulo->qr_pendientes);
        $this->assertSame(2, (int) $articulo->unidades_disponibles);
    }

    public function test_busqueda_filtros_orden_y_tamanos_de_pagina_conservan_consulta_get(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $categoria = $this->crearCategoria('Inventario filtrable');
        $producto = $this->crearProducto($categoria, 'Repuesto inventario');
        $marca = $this->crearMarca();

        for ($indice = 1; $indice <= 22; $indice++) {
            DB::table('variante_producto')->insert([
                'codigo' => sprintf('INV-PAG-%02d', $indice),
                'nombre' => sprintf('Repuesto inventario %02d', $indice),
                'precio' => 100,
                'stock' => $indice,
                'stock_minimo' => $indice === 1 ? 5 : 0,
                'id_producto' => $producto,
                'id_marca' => $marca,
            ]);
        }

        $this->actingAs($vendedor)
            ->get(route('vendedor.inventario.index', [
                'buscar' => 'Repuesto inventario',
                'categoria' => $categoria,
                'estado' => 'todos',
                'orden' => 'stock_menor',
            ]))
            ->assertOk()
            ->assertSee('INV-PAG-01')
            ->assertDontSee('INV-PAG-11')
            ->assertSee('value="10"', false);

        $this->get(route('vendedor.inventario.index', [
            'buscar' => 'Repuesto inventario',
            'categoria' => $categoria,
            'estado' => 'todos',
            'orden' => 'stock_menor',
            'por_pagina' => 15,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('INV-PAG-22')
            ->assertDontSee('INV-PAG-01')
            ->assertSee('por_pagina=15', false)
            ->assertSee('buscar=Repuesto%20inventario', false)
            ->assertSee('categoria='.$categoria, false)
            ->assertSee('orden=stock_menor', false);

        $this->get(route('vendedor.inventario.index', [
            'buscar' => 'Repuesto inventario',
            'categoria' => $categoria,
            'estado' => 'todos',
            'orden' => 'stock_mayor',
            'por_pagina' => 20,
        ]))
            ->assertOk()
            ->assertSee('INV-PAG-20')
            ->assertDontSee('INV-PAG-02')
            ->assertSee('value="20"', false);

        $this->assertDatabaseCount('variante_producto', 22);
    }

    public function test_entrada_y_ajuste_usan_el_trigger_una_vez_y_auditan_en_la_transaccion(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 5);
        $this->actingAs($vendedor);

        $this->get(route('vendedor.inventario.index', [
            'movimiento' => $variante['id'],
            'buscar' => 'Variante',
        ]))
            ->assertOk()
            ->assertSee('Registrar movimiento')
            ->assertSee('Stock actual: 5 unidades')
            ->assertSee('data-inventario-movimiento', false)
            ->assertSee('Recepción de mercancía')
            ->assertDontSee('name="stock_minimo"', false);

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 5,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'REPOSICION',
            'cantidad' => 4,
            'buscar' => 'Variante',
            'por_pagina' => 15,
        ])
            ->assertRedirect(route('vendedor.inventario.index', [
                'buscar' => 'Variante',
                'por_pagina' => 15,
            ]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 9,
        ]);
        $this->assertDatabaseHas('movimiento_stock', [
            'id_variante_producto' => $variante['id'],
            'cantidad' => 4,
            'motivo' => 'REPOSICION',
            'id_usuario_responsable' => $vendedor->id,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Inventario',
            'accion' => 'REPOSICION_INVENTARIO',
            'id_usuario' => $vendedor->id,
        ]);

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'AJUSTE',
            'cantidad' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 6,
        ]);
        $this->assertDatabaseHas('movimiento_stock', [
            'id_variante_producto' => $variante['id'],
            'cantidad' => -3,
            'motivo' => 'AJUSTE',
            'id_usuario_responsable' => $vendedor->id,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'modulo' => 'Inventario',
            'accion' => 'AJUSTE_NEGATIVO_INVENTARIO',
            'id_usuario' => $vendedor->id,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 2);
        $this->assertDatabaseCount('bitacora', 2);
    }

    public function test_cantidad_invalida_operacion_ausente_y_campos_manipulados_no_escriben(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 6);
        $this->actingAs($vendedor);

        foreach ([null, '', '0', '-1', '1.5', '2147483648'] as $cantidad) {
            $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
                'tipo' => 'REPOSICION',
                'cantidad' => $cantidad,
            ])->assertSessionHasErrors('unidades_recibidas');
        }

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'cantidad' => 2,
        ])->assertSessionHasErrors('unidades_recibidas');

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'DANO',
            'cantidad' => 1,
        ])->assertSessionHasErrors('tipo');

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'AJUSTE',
            'cantidad' => 1,
            'motivo' => 'texto manipulable',
        ])->assertSessionHasErrors('motivo');

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'REPOSICION',
            'cantidad' => 1,
            'stock_minimo' => 0,
        ])->assertSessionHasErrors('stock_minimo');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 6,
            'stock_minimo' => 0,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_variante_no_encontrada_no_abre_movimiento_ni_crea_registros(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $this->actingAs($vendedor);

        $this->get(route('vendedor.inventario.index', [
            'movimiento' => 2147483647,
        ]))->assertSessionHasErrors('movimiento');

        $this->post(route('vendedor.inventario.movimientos.store', 2147483647), [
            'tipo' => 'REPOSICION',
            'cantidad' => 1,
        ])->assertSessionHasErrors('variante');

        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_ajuste_no_supera_stock_disponible_con_qr_vigente(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $cliente = $this->crearUsuario('CLIENTE');
        $variante = $this->crearVariante(stock: 5);
        $compra = $this->crearCompraWeb(
            $cliente->id,
            $variante['id'],
            3,
            'PENDIENTE_PAGO',
        );
        $this->crearPagoPendiente($compra, now()->addMinutes(3));
        $this->actingAs($vendedor);

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'AJUSTE',
            'cantidad' => 3,
        ])->assertSessionHasErrors('merma_existente');

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'AJUSTE',
            'cantidad' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 3,
        ]);
        $this->assertDatabaseHas('movimiento_stock', [
            'id_variante_producto' => $variante['id'],
            'cantidad' => -2,
            'motivo' => 'AJUSTE',
        ]);
    }

    public function test_qr_inicial_vencido_sin_procesar_bloquea_ajuste_pero_admite_entrada(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $cliente = $this->crearUsuario('CLIENTE');
        $variante = $this->crearVariante(stock: 5);
        $compra = $this->crearCompraWeb(
            $cliente->id,
            $variante['id'],
            2,
            'PENDIENTE_PAGO',
        );
        $this->crearPagoPendiente($compra, now()->subDays(1));
        $this->actingAs($vendedor);

        $this->get(route('vendedor.inventario.index', [
            'movimiento' => $variante['id'],
        ]))
            ->assertOk()
            ->assertSee('pago QR inicial vencido')
            ->assertSee('requiere conciliación');

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'AJUSTE',
            'cantidad' => 1,
        ])->assertSessionHasErrors('merma_existente');

        $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
            'tipo' => 'REPOSICION',
            'cantidad' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 7,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 1);
        $this->assertDatabaseCount('pago', 1);
        $this->assertDatabaseHas('pago', [
            'id_compra' => $compra,
            'estado' => 'PENDIENTE',
        ]);
    }

    public function test_fallo_de_auditoria_revierte_el_movimiento_y_el_trigger(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 8);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION test_fallar_auditoria_inventario() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.modulo = 'Inventario' THEN
                    RAISE EXCEPTION 'Fallo de auditoría de inventario simulado';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER test_fallar_auditoria_inventario
            BEFORE INSERT ON bitacora
            FOR EACH ROW EXECUTE FUNCTION test_fallar_auditoria_inventario();
            SQL);

        $respuesta = $this->actingAs($vendedor)
            ->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
                'unidades_recibidas' => 4,
                'danadas_entrega' => 0,
                'ajuste' => 0,
                'merma_existente' => 1,
            ]);

        $respuesta->assertServerError();
        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 8,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);

        DB::unprepared(<<<'SQL'
            DROP TRIGGER test_fallar_auditoria_inventario ON bitacora;
            DROP FUNCTION test_fallar_auditoria_inventario();
            SQL);
    }

    public function test_dos_ajustes_concurrentes_no_descontaran_la_misma_disponibilidad(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('La extensión pcntl es necesaria para probar carreras reales.');
        }

        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 5);
        $conexion = DB::connection();

        // Los workers separados requieren ver los datos de prueba ya confirmados.
        $conexion->commit();
        DB::disconnect();

        $workers = [];
        $resultados = [];
        $stockFinal = null;
        $movimientosFinales = null;
        $auditoriasFinales = null;

        try {
            for ($indice = 0; $indice < 2; $indice++) {
                $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);

                if ($sockets === false) {
                    throw new \RuntimeException('No se pudieron crear los canales de sincronización.');
                }

                $pid = pcntl_fork();

                if ($pid === -1) {
                    throw new \RuntimeException('No se pudo iniciar un worker concurrente.');
                }

                if ($pid === 0) {
                    fclose($sockets[0]);
                    fwrite($sockets[1], "READY\n");
                    fgets($sockets[1]);

                    try {
                        DB::purge();
                        DB::reconnect();
                        app(InventarioService::class)->registrarMovimiento(
                            $variante['id'],
                            'AJUSTE',
                            4,
                            (int) $vendedor->id,
                        );
                        fwrite($sockets[1], "OK\n");
                    } catch (ValidationException) {
                        fwrite($sockets[1], "RECHAZADO\n");
                    } catch (\Throwable $error) {
                        fwrite($sockets[1], 'ERROR: '.$error->getMessage()."\n");
                    }

                    fclose($sockets[1]);
                    exit(0);
                }

                fclose($sockets[1]);
                $workers[] = [
                    'pid' => $pid,
                    'socket' => $sockets[0],
                ];
            }

            foreach ($workers as $worker) {
                $this->assertSame("READY\n", fgets($worker['socket']));
            }

            foreach ($workers as $worker) {
                fwrite($worker['socket'], "GO\n");
            }

            foreach ($workers as $worker) {
                $resultados[] = trim((string) fgets($worker['socket']));
                fclose($worker['socket']);
                pcntl_waitpid($worker['pid'], $estado);
            }

            $stockFinal = (int) DB::table('variante_producto')
                ->where('id', $variante['id'])
                ->value('stock');
            $movimientosFinales = DB::table('movimiento_stock')
                ->where('id_variante_producto', $variante['id'])
                ->count();
            $auditoriasFinales = DB::table('bitacora')
                ->where('id_usuario', $vendedor->id)
                ->count();
        } finally {
            foreach ($workers as $worker) {
                if (is_resource($worker['socket'])) {
                    fclose($worker['socket']);
                }

                if (pcntl_waitpid($worker['pid'], $estado, WNOHANG) === 0) {
                    posix_kill($worker['pid'], SIGTERM);
                    pcntl_waitpid($worker['pid'], $estado);
                }
            }

            DB::purge();
            DB::reconnect();
            $conexion = DB::connection();
            $conexion->beginTransaction();
            $movimientos = DB::table('movimiento_stock')
                ->where('id_variante_producto', $variante['id'])
                ->pluck('id');
            $relaciones = DB::table('variante_producto')
                ->join('producto', 'producto.id', '=', 'variante_producto.id_producto')
                ->where('variante_producto.id', $variante['id'])
                ->select([
                    'producto.id as producto_id',
                    'producto.id_categoria_producto as categoria_id',
                    'variante_producto.id_marca as marca_id',
                ])
                ->first();
            DB::statement('ALTER TABLE movimiento_stock DISABLE TRIGGER tr_movimiento_stock_inmutable');

            try {
                DB::table('bitacora')
                    ->whereIn('id_movimiento_stock', $movimientos)
                    ->delete();
                DB::table('movimiento_stock')
                    ->whereIn('id', $movimientos)
                    ->delete();
                DB::table('variante_producto')->where('id', $variante['id'])->delete();

                if ($relaciones !== null) {
                    DB::table('producto')->where('id', $relaciones->producto_id)->delete();
                    DB::table('categoria_producto')->where('id', $relaciones->categoria_id)->delete();
                    DB::table('marca')->where('id', $relaciones->marca_id)->delete();
                }

                DB::table('usuario')->where('id', $vendedor->id)->delete();
            } finally {
                DB::statement('ALTER TABLE movimiento_stock ENABLE TRIGGER tr_movimiento_stock_inmutable');
            }

            $conexion->commit();
            $conexion->beginTransaction();
        }

        sort($resultados);
        $this->assertSame(['OK', 'RECHAZADO'], $resultados);
        $this->assertSame(1, $stockFinal);
        $this->assertSame(1, $movimientosFinales);
        $this->assertSame(1, $auditoriasFinales);
    }

    public function test_registra_operacion_combinada_con_danos_independientes_y_bitacora_por_movimiento(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 8);

        $this->actingAs($vendedor)
            ->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
                'unidades_recibidas' => 10,
                'danadas_entrega' => 2,
                'ajuste' => -1,
                'merma_existente' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 14,
        ]);
        $this->assertSame(
            [
                ['cantidad' => 10, 'motivo' => 'REPOSICION'],
                ['cantidad' => -2, 'motivo' => 'DANO'],
                ['cantidad' => -1, 'motivo' => 'AJUSTE'],
                ['cantidad' => -1, 'motivo' => 'DANO'],
            ],
            DB::table('movimiento_stock')
                ->where('id_variante_producto', $variante['id'])
                ->orderBy('id')
                ->get(['cantidad', 'motivo'])
                ->map(fn ($movimiento) => [
                    'cantidad' => (int) $movimiento->cantidad,
                    'motivo' => $movimiento->motivo,
                ])
                ->all(),
        );
        $this->assertDatabaseCount('bitacora', 4);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'DANO_ENTREGA_INVENTARIO',
            'id_usuario' => $vendedor->id,
        ]);
        $this->assertDatabaseHas('bitacora', [
            'accion' => 'MERMA_EXISTENTE_INVENTARIO',
            'id_usuario' => $vendedor->id,
        ]);
    }

    public function test_recepcion_de_diez_con_dos_danadas_aumenta_stock_en_ocho(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 8);

        $this->actingAs($vendedor)
            ->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
                'unidades_recibidas' => 10,
                'danadas_entrega' => 2,
                'ajuste' => 0,
                'merma_existente' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 16,
        ]);
        $this->assertDatabaseHas('movimiento_stock', [
            'id_variante_producto' => $variante['id'],
            'cantidad' => 10,
            'motivo' => 'REPOSICION',
        ]);
        $this->assertDatabaseHas('movimiento_stock', [
            'id_variante_producto' => $variante['id'],
            'cantidad' => -2,
            'motivo' => 'DANO',
        ]);
    }

    public function test_rechaza_danos_invalidos_y_mermas_que_la_recepcion_no_debe_encubrir(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $variante = $this->crearVariante(stock: 3);
        $url = route('vendedor.inventario.movimientos.store', $variante['id']);

        $this->actingAs($vendedor)
            ->post($url, [
                'unidades_recibidas' => 0,
                'danadas_entrega' => 1,
                'ajuste' => 0,
                'merma_existente' => 0,
            ])
            ->assertSessionHasErrors('unidades_recibidas');

        $this->post($url, [
            'unidades_recibidas' => 0,
            'danadas_entrega' => 0,
            'ajuste' => 0,
            'merma_existente' => 0,
        ])->assertSessionHasErrors('unidades_recibidas');

        $this->post($url, [
            'unidades_recibidas' => 10,
            'danadas_entrega' => 0,
            'ajuste' => 0,
            'merma_existente' => 4,
        ])->assertSessionHasErrors('merma_existente');

        $this->post($url, [
            'unidades_recibidas' => 10,
            'danadas_entrega' => 0,
            'ajuste' => -2,
            'merma_existente' => 2,
        ])->assertSessionHasErrors('merma_existente');

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 3,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    public function test_roles_no_autorizados_cuenta_inactiva_y_csrf_quedan_protegidos(): void
    {
        $variante = $this->crearVariante(stock: 4);

        $this->get(route('vendedor.inventario.index'))
            ->assertRedirect(route('sesion.create'));

        foreach (['CLIENTE'] as $rol) {
            $usuario = $this->crearUsuario($rol);

            $this->actingAs($usuario)
                ->get(route('vendedor.inventario.index'))
                ->assertForbidden();
            $this->post(route('vendedor.inventario.movimientos.store', $variante['id']), [
                'tipo' => 'REPOSICION',
                'cantidad' => 1,
            ])->assertForbidden();
        }

        $inactivo = $this->crearUsuario('VENDEDOR', 0);
        $this->actingAs($inactivo)
            ->get(route('vendedor.inventario.index'))
            ->assertRedirect(route('sesion.create'));

        $this->comprobarCsrf();

        $this->assertDatabaseHas('variante_producto', [
            'id' => $variante['id'],
            'stock' => 4,
        ]);
        $this->assertDatabaseCount('movimiento_stock', 0);
    }

    public function test_catalogo_valida_filtros_y_rechaza_peticiones_con_cantidad_o_orden_invalidos(): void
    {
        $vendedor = $this->crearUsuario('VENDEDOR');
        $this->actingAs($vendedor);

        $this->get(route('vendedor.inventario.index', [
            'buscar' => str_repeat('a', 161),
        ]))->assertSessionHasErrors('buscar');

        $this->get(route('vendedor.inventario.index', [
            'estado' => 'desconocido',
        ]))->assertSessionHasErrors('estado');

        $this->get(route('vendedor.inventario.index', [
            'orden' => 'SQL',
        ]))->assertSessionHasErrors('orden');

        $this->get(route('vendedor.inventario.index', [
            'por_pagina' => 12,
        ]))->assertSessionHasErrors('por_pagina');

        $this->assertDatabaseCount('movimiento_stock', 0);
        $this->assertDatabaseCount('bitacora', 0);
    }

    private function comprobarCsrf(): void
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

        $sinToken = Request::create('/vendedor/inventario/1/movimientos', 'POST');
        $sinToken->setLaravelSession($sesion);

        try {
            $middleware->handle($sinToken, fn () => response('ok'));
            self::fail('El middleware debía rechazar la escritura sin token CSRF.');
        } catch (TokenMismatchException) {
            $this->assertTrue(true);
        }

        $conToken = Request::create('/vendedor/inventario/1/movimientos', 'POST', [
            '_token' => $sesion->token(),
        ]);
        $conToken->setLaravelSession($sesion);

        $this->assertSame(
            'ok',
            $middleware->handle($conToken, fn () => response('ok'))->getContent(),
        );
    }

    private function crearUsuario(string $rol, int $estado = 1): Usuario
    {
        return Usuario::factory()->create([
            'nombres' => 'Usuario',
            'apellidos' => 'Inventario',
            'rol' => $rol,
            'estado' => $estado,
        ]);
    }

    /**
     * @return array{id: int, codigo: string}
     */
    private function crearVariante(
        ?string $codigo = null,
        int $stock = 0,
        int $stockMinimo = 0,
    ): array {
        $codigo ??= 'INV-TEST-'.str()->uuid();
        $categoria = $this->crearCategoria('Categoría '.str()->uuid());
        $producto = $this->crearProducto($categoria, 'Producto '.str()->uuid());
        $marca = $this->crearMarca();
        $variante = (int) DB::table('variante_producto')->insertGetId([
            'codigo' => $codigo,
            'nombre' => 'Variante '.$codigo,
            'precio' => 100,
            'estado' => 'ACTIVO',
            'stock' => $stock,
            'stock_minimo' => $stockMinimo,
            'id_producto' => $producto,
            'id_marca' => $marca,
        ]);

        return [
            'id' => $variante,
            'codigo' => $codigo,
        ];
    }

    private function crearCategoria(string $nombre): int
    {
        return (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => $nombre,
        ]);
    }

    private function crearProducto(int $categoria, string $nombre): int
    {
        return (int) DB::table('producto')->insertGetId([
            'nombre' => $nombre,
            'estado' => 'ACTIVO',
            'id_categoria_producto' => $categoria,
        ]);
    }

    private function crearMarca(): int
    {
        return (int) DB::table('marca')->insertGetId([
            'nombre' => 'Marca '.str()->uuid(),
        ]);
    }

    private function crearCompraWeb(
        int $cliente,
        int $variante,
        int $cantidad,
        string $estado,
        int $anticipo = 50,
    ): int {
        $ahora = now();
        $compra = (int) DB::table('compra')->insertGetId([
            'anticipo' => $anticipo,
            'total' => 100,
            'estado' => $estado,
            'modalidad_entrega' => 'RETIRO',
            'fecha_hora' => $ahora,
            'fecha_hora_vencimiento' => $estado === 'PENDIENTE_PAGO'
                ? null
                : $ahora->copy()->addHours(72),
            'id_cliente' => $cliente,
        ]);

        DB::table('detalle_compra')->insert([
            'id_compra' => $compra,
            'id_detalle' => 1,
            'cantidad' => $cantidad,
            'precio_unitario' => 100,
            'id_variante_producto' => $variante,
        ]);

        return $compra;
    }

    private function crearPagoConfirmado(
        int $compra,
        int $monto,
        string $metodo,
    ): void {
        $ahora = now();
        $esPagoInicial = DB::table('pago')
            ->where('id_compra', $compra)
            ->where('estado', 'CONFIRMADO')
            ->doesntExist();

        DB::table('pago')->insert([
            'monto' => $monto,
            'metodo_pago' => $esPagoInicial ? 'QR' : $metodo,
            'estado' => 'CONFIRMADO',
            'fecha_hora' => $ahora,
            'fecha_vencimiento_qr' => $esPagoInicial
                ? $ahora->copy()->addMinutes(5)
                : null,
            'fecha_hora_confirmacion' => $ahora,
            'id_compra' => $compra,
        ]);
    }

    private function crearPagoPendiente(int $compra, Carbon $vencimiento, int $monto = 50): void
    {
        DB::table('pago')->insert([
            'monto' => $monto,
            'metodo_pago' => 'QR',
            'estado' => 'PENDIENTE',
            'fecha_hora' => $vencimiento->copy()->subMinutes(5),
            'fecha_vencimiento_qr' => $vencimiento,
            'id_compra' => $compra,
        ]);
    }
}
