<?php

namespace App\Console\Commands;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CrearUsuario extends Command
{
    protected $signature = 'usuario:crear {correo : Correo de la cuenta} {nombre : Nombre completo, entre comillas si tiene espacios} {rol=Asistente : "Cirujano dentista" o "Asistente"}';

    protected $description = 'Crea una cuenta de usuario con un rol. La contraseña se pide por pantalla y no queda escrita en ningún archivo.';

    public function handle(): int
    {
        $rol = Rol::where('nombre', $this->argument('rol'))->first();

        if (! $rol) {
            $this->error('El rol no existe. Usa "Cirujano dentista" o "Asistente".');
            return self::FAILURE;
        }

        $validador = Validator::make(
            ['correo' => $this->argument('correo')],
            ['correo' => ['required', 'email', 'max:255', 'unique:users,email']]
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $mensaje) {
                $this->error($mensaje);
            }
            return self::FAILURE;
        }

        $clave = (string) $this->secret('Contraseña (mínimo 12 caracteres; no se ve mientras escribes)');
        $repetida = (string) $this->secret('Repite la contraseña');

        if ($clave !== $repetida) {
            $this->error('Las contraseñas no coinciden. No se creó el usuario.');
            return self::FAILURE;
        }

        if (mb_strlen($clave) < 12) {
            $this->error('La contraseña debe tener al menos 12 caracteres. No se creó el usuario.');
            return self::FAILURE;
        }

        (new User())->forceFill([
            'name' => $this->argument('nombre'),
            'email' => $this->argument('correo'),
            'password' => Hash::make($clave),
            'email_verified_at' => now(),
            'rol_id' => $rol->id,
            'activo' => true,
        ])->save();

        $this->info('Usuario creado: ' . $this->argument('correo') . ' (rol: ' . $rol->nombre . ').');

        return self::SUCCESS;
    }
}
