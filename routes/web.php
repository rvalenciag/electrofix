<?php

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
