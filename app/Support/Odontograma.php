<?php

namespace App\Support;

// Odontograma simplificado: 32 piezas permanentes con numeración FDI
// (dos dígitos: cuadrante 1 a 4 y número de pieza 1 a 8).
class Odontograma
{
    // El orden define cómo cambia el estado de una pieza cada vez que se toca.
    public const ESTADOS = ['Sano', 'Caries', 'Obturado', 'Endodoncia', 'Corona', 'Ausente'];

    /** Todas las piezas válidas. */
    public static function piezas(): array
    {
        return array_merge(
            [18, 17, 16, 15, 14, 13, 12, 11],
            [21, 22, 23, 24, 25, 26, 27, 28],
            [48, 47, 46, 45, 44, 43, 42, 41],
            [31, 32, 33, 34, 35, 36, 37, 38],
        );
    }

    /** Estado que sigue al actual al tocar una pieza (vuelve a «Sano» tras el último). */
    public static function siguiente(string $estado): string
    {
        $i = array_search($estado, self::ESTADOS, true);

        if ($i === false) {
            return self::ESTADOS[0];
        }

        return self::ESTADOS[($i + 1) % count(self::ESTADOS)];
    }
}
