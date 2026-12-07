<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        Rol::firstOrCreate(
            ['nombre' => 'Cirujano dentista'],
            ['descripcion' => 'Usuario principal: acceso completo al sistema']
        );

        Rol::firstOrCreate(
            ['nombre' => 'Asistente'],
            ['descripcion' => 'Uso futuro: solo consulta, sin modificar fichas']
        );
    }
}
