<?php

use App\Http\Controllers\Administrador\CampoCategoriaController;
use App\Http\Controllers\Administrador\CategoriaController;
use App\Http\Controllers\Administrador\EquipoController;
use App\Http\Controllers\Administrador\MarcaController;
use App\Http\Controllers\Auth\PerfilController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\SesionController;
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
    });
