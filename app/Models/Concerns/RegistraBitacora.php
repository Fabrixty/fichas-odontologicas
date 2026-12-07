<?php

namespace App\Models\Concerns;

use App\Models\Bitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

// Registra en la bitácora quién crea, modifica o desactiva un registro,
// qué campos cambian y cuándo (RF-11 y RF-12).
// Por seguridad solo se anotan los NOMBRES de los campos, nunca sus valores,
// para que los datos cifrados no queden escritos en claro en la bitácora.
trait RegistraBitacora
{
    public static function bootRegistraBitacora(): void
    {
        static::created(function (Model $modelo) {
            static::anotarEnBitacora($modelo, 'CREAR', 'Registro creado');
        });

        static::updated(function (Model $modelo) {
            $campos = array_values(array_diff(
                array_keys($modelo->getChanges()),
                ['actualizado_en', 'updated_at']
            ));

            if (empty($campos)) {
                return;
            }

            $accion = 'MODIFICAR';
            if ($campos === ['activo']) {
                $accion = $modelo->activo ? 'ACTIVAR' : 'DESACTIVAR';
            }

            static::anotarEnBitacora($modelo, $accion, 'Campos modificados: ' . implode(', ', $campos));
        });

        static::deleted(function (Model $modelo) {
            static::anotarEnBitacora($modelo, 'ELIMINAR', 'Registro eliminado');
        });
    }

    protected static function anotarEnBitacora(Model $modelo, string $accion, string $detalle): void
    {
        $usuarioId = Auth::id();

        // Sin persona autenticada (datos de prueba o consola) no se registra.
        if ($usuarioId === null) {
            return;
        }

        Bitacora::create([
            'user_id' => $usuarioId,
            'accion' => $accion,
            'tabla_afectada' => $modelo->getTable(),
            'registro_id' => $modelo->getKey(),
            'detalle' => $detalle,
            'fecha_hora' => now(),
        ]);
    }
}
