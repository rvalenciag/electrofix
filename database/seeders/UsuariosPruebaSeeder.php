<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuariosPruebaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $usuarios = [
            ['nombres' => 'Administrador', 'correo' => 'admin@electrofix.test', 'rol' => 'ADMINISTRADOR'],
            ['nombres' => 'Vendedor', 'correo' => 'vendedor@electrofix.test', 'rol' => 'VENDEDOR'],
            ['nombres' => 'Cliente', 'correo' => 'cliente@electrofix.test', 'rol' => 'CLIENTE'],
        ];

        foreach ($usuarios as $usuario) {
            Usuario::query()->firstOrCreate(
                ['correo' => $usuario['correo']],
                [
                    'nombres' => $usuario['nombres'],
                    'apellidos' => 'Pruebas',
                    'contrasena' => 'test123',
                    'estado' => 1,
                    'rol' => $usuario['rol'],
                    'telefono' => null,
                ],
            );
        }
    }
}
