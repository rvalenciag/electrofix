<?php

namespace Tests\Feature\Vendedor;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PedidosTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendedor_y_administrador_consultan_el_listado_y_el_detalle(): void
    {
        $cliente = $this->usuario('CLIENTE');
        $pedido = $this->pedido($cliente->id);

        foreach (['VENDEDOR', 'ADMINISTRADOR'] as $rol) {
            $this->actingAs($this->usuario($rol))
                ->get(route('vendedor.pedidos.index'))
                ->assertOk()
                ->assertSee('Pedidos web')
                ->assertSee('PED-'.$pedido['id']);
        }

        $this->actingAs($this->usuario('VENDEDOR'))
            ->get(route('vendedor.pedidos.show', $pedido['id']))
            ->assertOk()
            ->assertSee('Detalle de pedido')
            ->assertSee('Producto de prueba')
            ->assertSee('Marcar en preparación')
            ->assertSee('Seguimiento del pedido');
    }

    public function test_filtros_rapidos_distinguen_compras_reservas_y_saldos(): void
    {
        $cliente = $this->usuario('CLIENTE');
        $compra = $this->pedido($cliente->id);
        $reserva = $this->pedido($cliente->id, anticipo: 50);
        $this->pagoConfirmado($compra['id'], 100);
        $this->pagoConfirmado($reserva['id'], 50);
        $this->actingAs($this->usuario('VENDEDOR'));

        $this->get(route('vendedor.pedidos.index', ['filtro' => 'compras']))
            ->assertOk()
            ->assertSee($compra['codigo'])
            ->assertDontSee($reserva['codigo']);
        $this->get(route('vendedor.pedidos.index', ['filtro' => 'reservas']))
            ->assertOk()
            ->assertSee($reserva['codigo'])
            ->assertDontSee($compra['codigo']);
        $this->get(route('vendedor.pedidos.index', ['filtro' => 'saldo']))
            ->assertOk()
            ->assertSee($reserva['codigo'])
            ->assertDontSee($compra['codigo']);
    }

    public function test_preparar_actualiza_estado_y_registra_bitacora(): void
    {
        $cliente = $this->usuario('CLIENTE');
        $vendedor = $this->usuario('VENDEDOR');
        $pedido = $this->pedido($cliente->id);
        $this->pagoConfirmado($pedido['id'], 100);

        $this->actingAs($vendedor)
            ->post(route('vendedor.pedidos.operar', $pedido['id']), [
                'operacion' => 'preparar',
            ])
            ->assertRedirect(route('vendedor.pedidos.show', $pedido['id']));

        $this->assertDatabaseHas('compra', ['id' => $pedido['id'], 'estado' => 'EN_PREPARACION']);
        $this->assertDatabaseHas('bitacora', [
            'id_compra' => $pedido['id'],
            'id_usuario' => $vendedor->id,
            'accion' => 'PEDIDO_EN_PREPARACION',
        ]);
    }

    public function test_pago_presencial_no_se_registra_si_hay_qr_de_saldo_pendiente(): void
    {
        $cliente = $this->usuario('CLIENTE');
        $vendedor = $this->usuario('VENDEDOR');
        $pedido = $this->pedido($cliente->id, anticipo: 50);
        $this->pagoConfirmado($pedido['id'], 50);
        DB::table('pago')->insert([
            'monto' => 50,
            'metodo_pago' => 'QR',
            'estado' => 'PENDIENTE',
            'fecha_hora' => now(),
            'fecha_vencimiento_qr' => now()->addMinutes(5),
            'id_compra' => $pedido['id'],
        ]);

        $this->actingAs($vendedor)
            ->get(route('vendedor.pedidos.show', $pedido['id']))
            ->assertOk()
            ->assertSee('Registrar pago de saldo')
            ->assertSee('QR presencial')
            ->assertSee('Seguimiento del pedido');

        $this->actingAs($vendedor)
            ->from(route('vendedor.pedidos.show', $pedido['id']))
            ->post(route('vendedor.pedidos.operar', $pedido['id']), [
                'operacion' => 'pago_saldo',
                'metodo_pago' => 'EFECTIVO',
            ])
            ->assertSessionHasErrors('operacion');

        $this->assertSame(2, DB::table('pago')->where('id_compra', $pedido['id'])->count());
    }

    public function test_reactivacion_con_stock_insuficiente_no_confirma_pago_ni_modifica_stock(): void
    {
        $cliente = $this->usuario('CLIENTE');
        $administrador = $this->usuario('ADMINISTRADOR');
        $pedido = $this->pedido($cliente->id, estado: 'CANCELADO', stock: 0);
        $fechaPago = now()->subMinutes(10);
        DB::table('pago')->insert([
            'monto' => 100,
            'metodo_pago' => 'QR',
            'estado' => 'EXPIRADO',
            'fecha_hora' => $fechaPago,
            'fecha_vencimiento_qr' => $fechaPago->copy()->addMinutes(5),
            'id_compra' => $pedido['id'],
        ]);
        DB::table('bitacora')->insert([
            'modulo' => 'PAGOS',
            'accion' => 'QR_INICIAL_EXPIRADO',
            'detalle' => 'Pedido cancelado por expiración del pago QR inicial.',
            'id_compra' => $pedido['id'],
            'id_usuario' => $cliente->id,
        ]);

        $this->actingAs($administrador)
            ->from(route('vendedor.pedidos.show', $pedido['id']))
            ->post(route('vendedor.pedidos.operar', $pedido['id']), [
                'operacion' => 'reactivar',
            ])
            ->assertSessionHasErrors('operacion');

        $this->assertDatabaseHas('compra', ['id' => $pedido['id'], 'estado' => 'CANCELADO']);
        $this->assertDatabaseHas('pago', ['id_compra' => $pedido['id'], 'estado' => 'EXPIRADO']);
        $this->assertSame(0, (int) DB::table('variante_producto')
            ->where('id', $pedido['variante'])
            ->value('stock'));
        $this->assertDatabaseMissing('movimiento_stock', ['id_compra' => $pedido['id']]);
    }

    private function usuario(string $rol): Usuario
    {
        return Usuario::factory()->create([
            'nombres' => 'Usuario',
            'apellidos' => 'Pedidos',
            'rol' => $rol,
            'estado' => 1,
        ]);
    }

    /**
     * @return array{id: int, codigo: string, variante: int}
     */
    private function pedido(
        int $clienteId,
        int $anticipo = 0,
        string $estado = 'PENDIENTE',
        int $stock = 5,
    ): array {
        $categoriaId = (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => 'Categoría '.str()->uuid(),
        ]);
        $marcaId = (int) DB::table('marca')->insertGetId([
            'nombre' => 'Marca '.str()->uuid(),
        ]);
        $productoId = (int) DB::table('producto')->insertGetId([
            'nombre' => 'Producto de prueba',
            'estado' => 'ACTIVO',
            'id_categoria_producto' => $categoriaId,
        ]);
        $varianteId = (int) DB::table('variante_producto')->insertGetId([
            'codigo' => 'PED-'.str()->upper(str()->random(10)),
            'nombre' => 'Variante de prueba',
            'precio' => 100,
            'estado' => 'ACTIVO',
            'stock' => $stock,
            'stock_minimo' => 0,
            'id_producto' => $productoId,
            'id_marca' => $marcaId,
        ]);
        $compraId = (int) DB::table('compra')->insertGetId([
            'anticipo' => $anticipo,
            'total' => 100,
            'estado' => $estado,
            'modalidad_entrega' => 'RETIRO',
            'fecha_hora' => now(),
            'fecha_hora_cancelacion' => $estado === 'CANCELADO' ? now() : null,
            'fecha_hora_vencimiento' => $anticipo > 0 && $estado !== 'CANCELADO'
                ? now()->addHours(24)
                : null,
            'id_cliente' => $clienteId,
        ]);
        DB::table('detalle_compra')->insert([
            'id_compra' => $compraId,
            'id_detalle' => 1,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'id_variante_producto' => $varianteId,
        ]);

        return [
            'id' => $compraId,
            'codigo' => 'PED-'.$compraId,
            'variante' => $varianteId,
        ];
    }

    private function pagoConfirmado(int $compraId, int $monto): void
    {
        $ahora = now();
        DB::table('pago')->insert([
            'monto' => $monto,
            'metodo_pago' => 'QR',
            'estado' => 'CONFIRMADO',
            'fecha_hora' => $ahora,
            'fecha_vencimiento_qr' => $ahora->copy()->addMinutes(5),
            'fecha_hora_confirmacion' => $ahora,
            'id_compra' => $compraId,
        ]);
    }
}
