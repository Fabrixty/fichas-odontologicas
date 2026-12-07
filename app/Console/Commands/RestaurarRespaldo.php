<?php

namespace App\Console\Commands;

use App\Services\RespaldoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RestaurarRespaldo extends Command
{
    protected $signature = 'respaldo:restaurar {archivo? : Nombre del archivo .sql de la carpeta de respaldos}';

    protected $description = 'Restaura la base de datos desde un respaldo (reemplaza los datos actuales)';

    public function handle(RespaldoService $servicio): int
    {
        $carpeta = $servicio->directorio();

        $archivos = collect(File::isDirectory($carpeta) ? File::files($carpeta) : [])
            ->filter(fn ($f) => $f->getExtension() === 'sql')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->map(fn ($f) => $f->getFilename())
            ->values();

        if ($archivos->isEmpty()) {
            $this->error('No hay respaldos en ' . $carpeta);
            return self::FAILURE;
        }

        $nombre = $this->argument('archivo')
            ?: $this->choice('¿Qué respaldo quieres restaurar?', $archivos->all(), 0);

        $ruta = $carpeta . DIRECTORY_SEPARATOR . basename($nombre);

        if (! is_file($ruta)) {
            $this->error('No existe el archivo: ' . $ruta);
            return self::FAILURE;
        }

        $this->warn('Esto REEMPLAZA todos los datos actuales por los del respaldo "' . basename($ruta) . '".');
        $this->warn('Se cerrarán las sesiones abiertas y tendrás que iniciar sesión de nuevo.');

        if (! $this->confirm('¿Quieres continuar?', false)) {
            $this->info('Restauración cancelada. No se cambió nada.');
            return self::SUCCESS;
        }

        // Copia de seguridad del estado actual, por si hubo un error al elegir el archivo.
        $previo = $carpeta . DIRECTORY_SEPARATOR . 'previo_restauracion_' . now()->format('Ymd_His') . '.sql';
        $this->info('Guardando una copia del estado actual en ' . basename($previo) . '...');

        if (! $servicio->volcar($previo)) {
            $this->error('No se pudo guardar la copia previa, por eso no se restauró nada.');
            return self::FAILURE;
        }

        $this->info('Restaurando...');

        if (! $servicio->restaurar($ruta)) {
            $this->error('La restauración falló. La copia previa quedó en ' . $previo);
            return self::FAILURE;
        }

        $this->info('Listo: la base de datos se restauró desde ' . basename($ruta) . '.');
        $this->line('Nota: la lista de respaldos y la bitácora vuelven a como estaban al crear ese respaldo; los archivos .sql no se borran.');

        return self::SUCCESS;
    }
}
