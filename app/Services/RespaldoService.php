<?php

namespace App\Services;

use App\Models\Respaldo;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

// Genera y restaura respaldos de la base de datos con mysqldump y mysql
// (herramientas que ya trae XAMPP). Los archivos quedan en
// storage\app\private\respaldos, una carpeta que NO es accesible desde internet.
class RespaldoService
{
    // Pasados estos días sin un respaldo exitoso, el sistema muestra la alerta (RF-14).
    public const DIAS_MAXIMOS = 7;

    public function directorio(): string
    {
        return storage_path('app' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'respaldos');
    }

    public function rutaCompleta(Respaldo $respaldo): string
    {
        // basename() evita que una ruta guardada apunte fuera de la carpeta de respaldos.
        return $this->directorio() . DIRECTORY_SEPARATOR . basename($respaldo->ruta_archivo);
    }

    public function generar(int $usuarioId, string $tipo = 'Manual'): Respaldo
    {
        File::ensureDirectoryExists($this->directorio());

        $nombre = 'respaldo_' . now()->format('Ymd_His') . '.sql';
        $ok = $this->volcar($this->directorio() . DIRECTORY_SEPARATOR . $nombre);

        return Respaldo::create([
            'user_id' => $usuarioId,
            'tipo' => $tipo,
            'estado' => $ok ? 'Completado' : 'Error',
            'ruta_archivo' => $ok ? $nombre : '',
            'fecha_hora' => now(),
        ]);
    }

    public function ultimoExitoso(): ?Respaldo
    {
        return Respaldo::where('estado', 'Completado')->orderByDesc('fecha_hora')->first();
    }

    public function pendiente(?Respaldo $ultimo): bool
    {
        return $ultimo === null
            || $ultimo->fecha_hora->lt(now()->subDays(self::DIAS_MAXIMOS));
    }

    /** Guarda una copia de la base de datos en el archivo indicado. */
    public function volcar(string $ruta): bool
    {
        $c = config('database.connections.mysql');

        $proceso = new Process([
            $this->ejecutable('mysqldump'),
            '--host=' . $c['host'],
            '--port=' . $c['port'],
            '--user=' . $c['username'],
            '--single-transaction',
            '--default-character-set=utf8mb4',
            '--result-file=' . $ruta,
            $c['database'],
        ], null, $this->entorno($c));

        $proceso->setTimeout(300);
        $proceso->run();

        $ok = $proceso->isSuccessful() && is_file($ruta) && filesize($ruta) > 0;

        if (! $ok) {
            Log::error('Falló el respaldo: ' . $proceso->getErrorOutput());
            if (is_file($ruta)) {
                @unlink($ruta);
            }
        }

        return $ok;
    }

    /** Reemplaza los datos actuales por los del archivo de respaldo. */
    public function restaurar(string $ruta): bool
    {
        $c = config('database.connections.mysql');

        $proceso = new Process([
            $this->ejecutable('mysql'),
            '--host=' . $c['host'],
            '--port=' . $c['port'],
            '--user=' . $c['username'],
            '--default-character-set=utf8mb4',
            $c['database'],
        ], null, $this->entorno($c));

        $proceso->setTimeout(600);

        $entrada = fopen($ruta, 'r');
        $proceso->setInput($entrada);
        $proceso->run();
        fclose($entrada);

        if (! $proceso->isSuccessful()) {
            Log::error('Falló la restauración: ' . $proceso->getErrorOutput());
        }

        return $proceso->isSuccessful();
    }

    // Busca primero las herramientas de XAMPP (carpeta mysql\bin junto a htdocs);
    // si no están ahí, usa las que haya disponibles en el PATH.
    private function ejecutable(string $nombre): string
    {
        $xampp = dirname(base_path(), 2)
            . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin'
            . DIRECTORY_SEPARATOR . $nombre . '.exe';

        return is_file($xampp) ? $xampp : $nombre;
    }

    // El programa recibe el entorno COMPLETO de PHP. En Windows, un entorno
    // recortado (sin SystemRoot) impide abrir conexiones de red (error 10106).
    // La contraseña, si existe, se agrega por variable de entorno y no en el
    // comando, para que no quede visible en la lista de procesos.
    private function entorno(array $c): array
    {
        $entorno = getenv();

        $tieneSystemRoot = false;
        foreach (array_keys($entorno) as $nombre) {
            if (strcasecmp((string) $nombre, 'SystemRoot') === 0) {
                $tieneSystemRoot = true;
            }
        }

        if (! $tieneSystemRoot) {
            $entorno['SystemRoot'] = 'C:\\Windows';
        }

        $clave = (string) ($c['password'] ?? '');
        if ($clave !== '') {
            $entorno['MYSQL_PWD'] = $clave;
        }

        return $entorno;
    }
}
