<?php

use App\Http\Controllers\Administrador\CampoCategoriaController;
use App\Http\Controllers\Administrador\CategoriaController;
use App\Http\Controllers\Administrador\ConfiguracionController;
use App\Http\Controllers\Administrador\EquipoController;
use App\Http\Controllers\Administrador\MarcaController;
use App\Http\Controllers\Administrador\PersonalController;
use App\Http\Controllers\Auth\PerfilController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\Vendedor\CatalogoController;
use App\Http\Controllers\Vendedor\InventarioController;
use App\Http\Controllers\Vendedor\VarianteProductoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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

Route::middleware(['auth', 'cuenta.activa'])->group(function (): void {
    Route::get('/mi-perfil', [PerfilController::class, 'show'])
        ->name('perfil.show');
    Route::put('/mi-perfil', [PerfilController::class, 'update'])
        ->name('perfil.update');
    Route::put('/mi-perfil/contrasena', [PerfilController::class, 'updateContrasena'])
        ->name('perfil.contrasena.update');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'cuenta.activa', 'rol:ADMINISTRADOR'])
    ->group(function (): void {
        Route::get('/categorias', [CategoriaController::class, 'index'])
            ->name('categorias.index');
        Route::post('/categorias', [CategoriaController::class, 'store'])
            ->name('categorias.store');
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])
            ->name('categorias.update');
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])
            ->name('categorias.destroy');

        Route::post('/categorias/{categoria}/campos', [CampoCategoriaController::class, 'store'])
            ->name('campos.store');
        Route::put('/categorias/{categoria}/campos/{campo}', [CampoCategoriaController::class, 'update'])
            ->name('campos.update');
        Route::delete('/categorias/{categoria}/campos/{campo}', [CampoCategoriaController::class, 'destroy'])
            ->name('campos.destroy');

        Route::get('/equipos-marcas', [EquipoController::class, 'index'])
            ->name('equipos-marcas.index');

        Route::post('/marcas', [MarcaController::class, 'store'])
            ->name('marcas.store');
        Route::put('/marcas/{marca}', [MarcaController::class, 'update'])
            ->name('marcas.update');
        Route::delete('/marcas/{marca}', [MarcaController::class, 'destroy'])
            ->name('marcas.destroy');

        Route::post('/equipos', [EquipoController::class, 'store'])
            ->name('equipos.store');
        Route::put('/equipos/{equipo}', [EquipoController::class, 'update'])
            ->name('equipos.update');
        Route::delete('/equipos/{equipo}', [EquipoController::class, 'destroy'])
            ->name('equipos.destroy');

        Route::get('/personal', [PersonalController::class, 'index'])
            ->name('personal.index');
        Route::post('/personal', [PersonalController::class, 'store'])
            ->name('personal.store');
        Route::put('/personal/{usuario}', [PersonalController::class, 'update'])
            ->name('personal.update');
        Route::post('/personal/{usuario}/activar', [PersonalController::class, 'activar'])
            ->name('personal.activar');
        Route::post('/personal/{usuario}/desactivar', [PersonalController::class, 'desactivar'])
            ->name('personal.desactivar');

        Route::get('/configuracion', [ConfiguracionController::class, 'index'])
            ->name('configuracion.index');
        Route::put('/configuracion/plazo-reserva', [ConfiguracionController::class, 'actualizarPlazo'])
            ->name('configuracion.plazo.update');
        Route::put(
            '/configuracion/variantes/{variante}/stock-minimo',
            [ConfiguracionController::class, 'actualizarStockMinimo'],
        )
            ->name('configuracion.stock-minimo.update');
    });

Route::prefix('vendedor')
    ->name('vendedor.')
    ->middleware(['auth', 'cuenta.activa', 'rol:VENDEDOR'])
    ->group(function (): void {
        Route::get('/catalogo', [CatalogoController::class, 'index'])
            ->name('catalogo.index');
        Route::get('/catalogo/crear', [CatalogoController::class, 'create'])
            ->name('catalogo.create');
        Route::get('/catalogo/sugerencias', [CatalogoController::class, 'sugerencias'])
            ->name('catalogo.sugerencias');
        Route::post('/catalogo', [CatalogoController::class, 'store'])
            ->name('catalogo.store');
        Route::get('/catalogo/{producto}/editar', [CatalogoController::class, 'edit'])
            ->name('catalogo.edit');
        Route::put('/catalogo/{producto}', [CatalogoController::class, 'update'])
            ->name('catalogo.update');
        Route::post('/catalogo/{producto}/variantes', [VarianteProductoController::class, 'store'])
            ->name('variantes.store');
        Route::get(
            '/catalogo/{producto}/variantes/{variante}/editar',
            [VarianteProductoController::class, 'edit'],
        )
            ->scopeBindings()
            ->name('variantes.edit');
        Route::put(
            '/catalogo/{producto}/variantes/{variante}',
            [VarianteProductoController::class, 'update'],
        )
            ->scopeBindings()
            ->name('variantes.update');
        Route::post(
            '/catalogo/{producto}/variantes/{variante}/baja',
            [VarianteProductoController::class, 'baja'],
        )
            ->scopeBindings()
            ->name('variantes.baja');
        Route::post(
            '/catalogo/{producto}/variantes/{variante}/reactivar',
            [VarianteProductoController::class, 'reactivar'],
        )
            ->scopeBindings()
            ->name('variantes.reactivar');

        Route::get('/inventario', [InventarioController::class, 'index'])
            ->name('inventario.index');
        Route::post('/inventario/{variante}/movimientos', [InventarioController::class, 'store'])
            ->whereNumber('variante')
            ->name('inventario.movimientos.store');
    });
