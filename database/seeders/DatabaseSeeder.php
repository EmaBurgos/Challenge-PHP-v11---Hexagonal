<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Usuarios de prueba. updateOrCreate hace que el seeder se pueda
     * correr varias veces sin duplicar registros.
     * La contraseña se hashea sola por el cast 'hashed' del modelo.
     */
    public function run(): void
    {
        // Usuario demo para probar la API (Postman / curl)
        User::query()->updateOrCreate(
            ['email' => 'demo@phptest.local'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        // Segundo usuario: permite probar que nadie puede guardar
        // favoritos a nombre de otro usuario (403)
        User::query()->updateOrCreate(
            ['email' => 'other@phptest.local'],
            ['name' => 'Other User', 'password' => 'password'],
        );
    }
}
