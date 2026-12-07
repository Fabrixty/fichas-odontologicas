<?php

namespace App\Policies;

use App\Models\Paciente;
use App\Models\Rol;
use App\Models\User;

// Control de acceso por roles:
// - Cirujano dentista: puede ver, crear y modificar fichas.
// - Asistente: solo puede consultar.
// - Usuarios inactivos o sin rol: sin acceso.
class PacientePolicy
{
    private function nombreDelRol(User $usuario): ?string
    {
        if (! $usuario->activo) {
            return null;
        }

        return Rol::whereKey($usuario->rol_id)->value('nombre');
    }

    public function viewAny(User $usuario): bool
    {
        return $this->nombreDelRol($usuario) !== null;
    }

    public function view(User $usuario, Paciente $paciente): bool
    {
        return $this->nombreDelRol($usuario) !== null;
    }

    public function create(User $usuario): bool
    {
        return $this->nombreDelRol($usuario) === 'Cirujano dentista';
    }

    public function update(User $usuario, Paciente $paciente): bool
    {
        return $this->nombreDelRol($usuario) === 'Cirujano dentista';
    }
}
