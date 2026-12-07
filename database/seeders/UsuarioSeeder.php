<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // Los datos de la cuenta se leen del archivo .env para no dejar
        // contraseñas escritas dentro del código.
        $correo = env('CIRUJANO_EMAIL');
        $clave = env('CIRUJANO_PASSWORD');

        if (empty($correo) || empty($clave)) {
            $this->command->error('Faltan CIRUJANO_EMAIL o CIRUJANO_PASSWORD en el archivo .env.');
            return;
        }

        $rol = Rol::where('nombre', 'Cirujano dentista')->firstOrFail();

        User::query()->firstOrNew(['email' => $correo])->forceFill([
            'name' => env('CIRUJANO_NOMBRE', 'Cirujano dentista'),
            'password' => Hash::make($clave),
            'email_verified_at' => now(),
            'rol_id' => $rol->id,
            'activo' => true,
        ])->save();
    }
}
