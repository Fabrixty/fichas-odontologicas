<?php

namespace App\Policies;

use App\Models\Respaldo;
use App\Models\Rol;
use App\Models\User;

// Los respaldos contienen toda la base de datos, por eso solo el
// cirujano dentista (usuario activo) puede verlos, generarlos o descargarlos.
class RespaldoPolicy
{
    private function esCirujano(User $usuario): bool
    {
        return $usuario->activo
            && Rol::whereKey($usuario->rol_id)->value('nombre') === 'Cirujano dentista';
    }

    public function viewAny(User $usuario): bool
    {
        return $this->esCirujano($usuario);
    }

    public function view(User $usuario, Respaldo $respaldo): bool
    {
        return $this->esCirujano($usuario);
    }

    public function create(User $usuario): bool
    {
        return $this->esCirujano($usuario);
    }
}
