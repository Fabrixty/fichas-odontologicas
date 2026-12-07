<?php

namespace Database\Seeders;

use App\Models\TipoAtencion;
use Illuminate\Database\Seeder;

class TipoAtencionSeeder extends Seeder
{
    public function run(): void
    {
        // Atenciones frecuentes mencionadas por el cirujano dentista en la encuesta.
        foreach (['Limpieza', 'Blanqueamiento', 'Tapadura', 'Carillas', 'Extracción', 'Control'] as $nombre) {
            TipoAtencion::firstOrCreate(['nombre' => $nombre], ['activo' => true]);
        }
    }
}
