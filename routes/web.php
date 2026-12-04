<?php

use App\Http\Controllers\Administrador\BitacoraController;
use App\Http\Controllers\Administrador\CampoCategoriaController;
use App\Http\Controllers\Administrador\CategoriaController;
use App\Http\Controllers\Administrador\ConfiguracionController;
use App\Http\Controllers\Administrador\EquipoController;
use App\Http\Controllers\Administrador\MarcaController;
use App\Http\Controllers\Administrador\PersonalController;
use App\Http\Controllers\Administrador\ReportesController;
use App\Http\Controllers\Auth\PerfilController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\Tienda\CarritoController;
use App\Http\Controllers\Tienda\CatalogoController as TiendaCatalogoController;
use App\Http\Controllers\Tienda\CheckoutController;
use App\Http\Controllers\Tienda\MisPedidosController;
use App\Http\Controllers\Vendedor\CambiosController;
use App\Http\Controllers\Vendedor\CatalogoController;
use App\Http\Controllers\Vendedor\InventarioController;
use App\Http\Controllers\Vendedor\PedidosController;
use App\Http\Controllers\Vendedor\PosController;
use App\Http\Controllers\Vendedor\ResumenDiarioController;
use App\Http\Controllers\Vendedor\VarianteProductoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Catálogo público.
Route::get('/', [TiendaCatalogoController::class, 'index'])
    ->name('tienda.catalogo.index');
Route::get('/catalogo', function (Request $request) {
    return redirect()->route('tienda.catalogo.index', $request->query());
});
Route::get('/catalogo/{producto}', [TiendaCatalogoController::class, 'show'])
    ->whereNumber('producto')
    ->name('tienda.catalogo.show');

// Carrito, checkout y pagos del cliente.
Route::prefix('carrito')
    ->name('tienda.carrito.')
    ->middleware(['auth', 'cuenta.activa', 'rol:CLIENTE'])
    ->group(function (): void {
        Route::get('/', [CarritoController::class, 'index'])
            ->name('index');
        Route::post('/', [CarritoController::class, 'store'])
            ->name('store')
            ->block(30, 10);
        Route::put('/{variante}', [CarritoController::class, 'update'])
            ->whereNumber('variante')
            ->name('update')
            ->block(30, 10);
        Route::delete('/{variante}', [CarritoController::class, 'destroy'])
            ->whereNumber('variante')
            ->name('destroy')
            ->block(30, 10);

        Route::get('/checkout', [CheckoutController::class, 'show'])
            ->name('checkout.show');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->name('checkout.store')
            ->block(30, 10);
        Route::get('/pedidos/{compra}/pago', [CheckoutController::class, 'pago'])
            ->whereNumber('compra')
            ->name('pagos.show');
        Route::get('/pedidos/{compra}/estado', [CheckoutController::class, 'estado'])
            ->whereNumber('compra')
            ->name('pagos.estado');
        Route::post('/pedidos/{compra}/confirmar-simulacion', [CheckoutController::class, 'confirmar'])
            ->whereNumber('compra')
            ->name('pagos.confirmar')
            ->block(30, 10);
        Route::post('/pedidos/{compra}/cancelar', [CheckoutController::class, 'cancelar'])
            ->whereNumber('compra')
            ->name('pagos.cancelar')
            ->block(30, 10);
    });

Route::prefix('mis-pedidos')
    ->name('tienda.pedidos.')
    ->middleware(['auth', 'cuenta.activa', 'rol:CLIENTE'])
    ->group(function (): void {
        Route::get('/', [MisPedidosController::class, 'index'])
            ->name('index');
        Route::get('/{compra}', [MisPedidosController::class, 'show'])
            ->whereNumber('compra')
            ->name('show');
        Route::post('/{compra}/envio', [MisPedidosController::class, 'solicitarEnvio'])
            ->whereNumber('compra')
            ->name('envio.store')
            ->block(30, 10);
        Route::post('/{compra}/confirmar-recepcion', [MisPedidosController::class, 'confirmarRecepcion'])
            ->whereNumber('compra')
            ->name('recepcion.confirmar')
            ->block(30, 10);
        Route::post('/{compra}/pago-saldo', [MisPedidosController::class, 'iniciarPagoSaldo'])
            ->whereNumber('compra')
            ->name('pago-saldo.store')
            ->block(30, 10);
        Route::get('/{compra}/pago-saldo', [MisPedidosController::class, 'pagoSaldo'])
            ->whereNumber('compra')
            ->name('pago-saldo.show');
        Route::post('/{compra}/pago-saldo/confirmar', [MisPedidosController::class, 'confirmarPagoSaldo'])
            ->whereNumber('compra')
            ->name('pago-saldo.confirmar')
            ->block(30, 10);
    });

// Acceso para visitantes y cierre de sesión.
Route::middleware('guest')->group(function (): void {
    Route::get('/iniciar-sesion', [SesionController::class, 'create'])
        ->name('sesion.create');
    Route::post('/iniciar-sesion', [SesionController::class, 'store'])
        ->name('sesion.store');
    Route::get('/registro', [RegistroController::class, 'create'])
        ->name('registro.create');
    Route::post('/registro', [RegistroController::class, 'store'])
        ->name('registro.store');
});

Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])
    ->middleware('auth')
    ->name('sesion.destroy');

// Perfil de usuarios activos.
Route::middleware(['auth', 'cuenta.activa'])->group(function (): void {
    Route::get('/mi-perfil', [PerfilController::class, 'show'])
        ->name('perfil.show');
    Route::put('/mi-perfil', [PerfilController::class, 'update'])
        ->name('perfil.update');
    Route::put('/mi-perfil/contrasena', [PerfilController::class, 'updateContrasena'])
        ->name('perfil.contrasena.update');
});

// Administración.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'cuenta.activa', 'rol:ADMINISTRADOR'])
    ->group(function (): void {
        Route::get('/bitacora', [BitacoraController::class, 'index'])
            ->name('bitacora.index');

        Route::get('/categorias', [CategoriaController::class, 'index'])
            ->name('categorias.index');
        Route::post('/categorias', [CategoriaController::class, 'store'])
            ->name('categorias.store');
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])
            ->whereNumber('categoria')
            ->name('categorias.update');
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])
            ->whereNumber('categoria')
            ->name('categorias.destroy');

        Route::post('/categorias/{categoria}/campos', [CampoCategoriaController::class, 'store'])
            ->whereNumber('categoria')
            ->name('campos.store');
        Route::put('/categorias/{categoria}/campos/{campo}', [CampoCategoriaController::class, 'update'])
            ->whereNumber(['categoria', 'campo'])
            ->name('campos.update');
        Route::delete('/categorias/{categoria}/campos/{campo}', [CampoCategoriaController::class, 'destroy'])
            ->whereNumber(['categoria', 'campo'])
            ->name('campos.destroy');

        Route::get('/equipos-marcas', [EquipoController::class, 'index'])
            ->name('equipos-marcas.index');

        Route::post('/marcas', [MarcaController::class, 'store'])
            ->name('marcas.store');
        Route::put('/marcas/{marca}', [MarcaController::class, 'update'])
            ->whereNumber('marca')
            ->name('marcas.update');
        Route::delete('/marcas/{marca}', [MarcaController::class, 'destroy'])
            ->whereNumber('marca')
            ->name('marcas.destroy');

        Route::post('/equipos', [EquipoController::class, 'store'])
            ->name('equipos.store');
        Route::put('/equipos/{equipo}', [EquipoController::class, 'update'])
            ->whereNumber('equipo')
            ->name('equipos.update');
        Route::delete('/equipos/{equipo}', [EquipoController::class, 'destroy'])
            ->whereNumber('equipo')
            ->name('equipos.destroy');

        Route::get('/personal', [PersonalController::class, 'index'])
            ->name('personal.index');
        Route::post('/personal', [PersonalController::class, 'store'])
            ->name('personal.store');
        Route::put('/personal/{usuario}', [PersonalController::class, 'update'])
            ->whereNumber('usuario')
            ->name('personal.update');
        Route::post('/personal/{usuario}/activar', [PersonalController::class, 'activar'])
            ->whereNumber('usuario')
            ->name('personal.activar');
        Route::post('/personal/{usuario}/desactivar', [PersonalController::class, 'desactivar'])
            ->whereNumber('usuario')
            ->name('personal.desactivar');

        Route::get('/configuracion', [ConfiguracionController::class, 'index'])
            ->name('configuracion.index');
        Route::get('/reportes', [ReportesController::class, 'index'])
            ->name('reportes.index');
        Route::get('/reportes/exportar', [ReportesController::class, 'exportar'])
            ->name('reportes.exportar');
        Route::put('/configuracion/plazo-reserva', [ConfiguracionController::class, 'actualizarPlazo'])
            ->name('configuracion.plazo.update');
        Route::put(
            '/configuracion/variantes/{variante}/stock-minimo',
            [ConfiguracionController::class, 'actualizarStockMinimo'],
        )
            ->whereNumber('variante')
            ->name('configuracion.stock-minimo.update');
    });

// Operaciones del vendedor y administrador.
Route::prefix('vendedor')
    ->name('vendedor.')
    ->middleware(['auth', 'cuenta.activa', 'rol:VENDEDOR'])
    ->group(function (): void {
        Route::get('/cambios', [CambiosController::class, 'index'])
            ->name('cambios.index');
        Route::get('/cambios/reemplazos', [CambiosController::class, 'buscarReemplazos'])
            ->name('cambios.reemplazos');
        Route::post('/cambios', [CambiosController::class, 'store'])
            ->name('cambios.store')
            ->block(30, 10);
        Route::get('/pedidos', [PedidosController::class, 'index'])
            ->name('pedidos.index');
        Route::get('/pedidos/{compra}', [PedidosController::class, 'show'])
            ->whereNumber('compra')
            ->name('pedidos.show');
        Route::post('/pedidos/{compra}/operacion', [PedidosController::class, 'operar'])
            ->whereNumber('compra')
            ->name('pedidos.operar')
            ->block(30, 10);
        Route::get('/pos', [PosController::class, 'index'])
            ->name('pos.index');
        Route::get('/pos/productos', [PosController::class, 'productos'])
            ->name('pos.productos');
        Route::get('/pos/cliente', [PosController::class, 'cliente'])
            ->name('pos.cliente');
        Route::post('/pos/ticket', [PosController::class, 'ticket'])
            ->name('pos.ticket');
        Route::post('/pos/ventas', [PosController::class, 'store'])
            ->name('pos.store')
            ->block(30, 10);
        Route::post('/pos/cancelar', [PosController::class, 'cancelar'])
            ->name('pos.cancelar');
        Route::post('/pos/nueva', [PosController::class, 'nuevaVenta'])
            ->name('pos.nueva');

        Route::get('/resumen-diario', [ResumenDiarioController::class, 'index'])
            ->name('resumen-diario.index');
        Route::get('/resumen-diario/ventas/{compra}', [ResumenDiarioController::class, 'detalle'])
            ->whereNumber('compra')
            ->name('resumen-diario.ventas.show');
        Route::get(
            '/resumen-diario/ventas/{compra}/comprobante',
            [ResumenDiarioController::class, 'comprobante'],
        )
            ->whereNumber('compra')
            ->name('resumen-diario.ventas.comprobante');

        Route::get('/catalogo', [CatalogoController::class, 'index'])
            ->name('catalogo.index');
        Route::get('/catalogo/crear', [CatalogoController::class, 'create'])
            ->name('catalogo.create');
        Route::get('/catalogo/sugerencias', [CatalogoController::class, 'sugerencias'])
            ->name('catalogo.sugerencias');
        Route::post('/catalogo', [CatalogoController::class, 'store'])
            ->name('catalogo.store');
        Route::get('/catalogo/{producto}/editar', [CatalogoController::class, 'edit'])
            ->whereNumber('producto')
            ->name('catalogo.edit');
        Route::put('/catalogo/{producto}', [CatalogoController::class, 'update'])
            ->whereNumber('producto')
            ->name('catalogo.update');
        Route::post('/catalogo/{producto}/variantes', [VarianteProductoController::class, 'store'])
            ->whereNumber('producto')
            ->name('variantes.store');
        Route::get(
            '/catalogo/{producto}/variantes/{variante}/editar',
            [VarianteProductoController::class, 'edit'],
        )
            ->whereNumber(['producto', 'variante'])
            ->name('variantes.edit');
        Route::put(
            '/catalogo/{producto}/variantes/{variante}',
            [VarianteProductoController::class, 'update'],
        )
            ->whereNumber(['producto', 'variante'])
            ->name('variantes.update');
        Route::post(
            '/catalogo/{producto}/variantes/{variante}/baja',
            [VarianteProductoController::class, 'baja'],
        )
            ->whereNumber(['producto', 'variante'])
            ->name('variantes.baja');
        Route::post(
            '/catalogo/{producto}/variantes/{variante}/reactivar',
            [VarianteProductoController::class, 'reactivar'],
        )
            ->whereNumber(['producto', 'variante'])
            ->name('variantes.reactivar');

        Route::get('/inventario', [InventarioController::class, 'index'])
            ->name('inventario.index');
        Route::post('/inventario/{variante}/movimientos', [InventarioController::class, 'store'])
            ->whereNumber('variante')
            ->name('inventario.movimientos.store');
    });
