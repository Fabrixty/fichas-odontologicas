<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Paciente;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

// RF-16: exportar la ficha de un paciente en PDF o Excel.
// Sacar datos del sistema es una acción sensible: solo el cirujano dentista
// puede hacerlo y cada exportación queda anotada en la bitácora.
class ExportarFichaController
{
    public function pdf(Paciente $paciente)
    {
        $this->preparar($paciente, 'PDF');

        return Pdf::loadView('pdf.ficha', [
            'paciente' => $paciente,
            'odontograma' => $paciente->odontogramaActual(),
            'generadoPor' => Auth::user()->name,
        ])->setPaper('a4')->download($this->nombreArchivo($paciente, 'pdf'));
    }

    // Archivo CSV con separador «;» y codificación UTF-8 con marca BOM:
    // Excel en español lo abre en columnas y con las tildes bien.
    public function excel(Paciente $paciente): StreamedResponse
    {
        $this->preparar($paciente, 'Excel');

        return response()->streamDownload(function () use ($paciente) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");

            $fila = fn (array $celdas) => fputcsv($f, array_map([$this, 'celda'], $celdas), ';', '"', '');

            $fila(['Ficha del paciente']);
            $fila(['Nombre', $paciente->nombres . ' ' . $paciente->apellidos]);
            $fila(['RUT', $paciente->rut]);
            $fila(['Fecha de nacimiento', $paciente->fecha_nacimiento->format('d-m-Y')]);
            $fila(['Previsión', $paciente->prevision ?? '']);
            $fila(['Teléfono', $paciente->telefono ?? '']);
            $fila(['Correo', $paciente->correo ?? '']);
            $fila(['Estado', $paciente->activo ? 'Activo' : 'Inactivo']);

            $fila([]);
            $fila(['Antecedentes de salud']);
            $fila(['Tipo', 'Descripción']);
            foreach ($paciente->condicionesPrevias as $c) {
                $fila([$c->tipo, $c->descripcion]);
            }

            $fila([]);
            $fila(['Odontograma (piezas con cambios)']);
            $fila(['Pieza', 'Estado']);
            foreach ($paciente->odontogramaActual() as $pieza => $estado) {
                if ($estado !== 'Sano') {
                    $fila([$pieza, $estado]);
                }
            }

            $fila([]);
            $fila(['Atenciones']);
            $fila(['Fecha', 'Tipo', 'Motivo', 'Dolor actual', 'Observaciones', 'Próximo control', 'Diagnósticos', 'Tratamientos']);
            foreach ($paciente->atenciones as $a) {
                $fila([
                    $a->fecha_atencion->format('d-m-Y H:i'),
                    $a->tipoAtencion->nombre,
                    $a->motivo,
                    $a->dolor_actual ?? '',
                    $a->observaciones ?? '',
                    $a->proximo_control?->format('d-m-Y') ?? '',
                    $a->diagnosticos->pluck('descripcion')->implode(' | '),
                    $a->tratamientos
                        ->map(fn ($t) => "{$t->pieza_dental} {$t->descripcion} ({$t->estado})")
                        ->implode(' | '),
                ]);
            }

            fclose($f);
        }, $this->nombreArchivo($paciente, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function preparar(Paciente $paciente, string $formato): void
    {
        Gate::authorize('update', $paciente);

        $paciente->load([
            'condicionesPrevias',
            'atenciones' => fn ($q) => $q->orderByDesc('fecha_atencion'),
            'atenciones.tipoAtencion',
            'atenciones.diagnosticos',
            'atenciones.tratamientos',
            'archivosAdjuntos',
        ]);

        Bitacora::create([
            'user_id' => Auth::id(),
            'accion' => 'EXPORTAR',
            'tabla_afectada' => 'pacientes',
            'registro_id' => $paciente->id,
            'detalle' => 'Exportación de la ficha a ' . $formato,
            'fecha_hora' => now(),
        ]);
    }

    // El nombre del archivo no incluye datos personales del paciente.
    private function nombreArchivo(Paciente $paciente, string $extension): string
    {
        return 'ficha_paciente_' . $paciente->id . '_' . now()->format('Ymd') . '.' . $extension;
    }

    // Evita que Excel interprete un texto como fórmula (por ejemplo, si empieza con =).
    private function celda(mixed $valor): string
    {
        $texto = (string) $valor;

        return preg_match('/^[=+\-@\t\r]/', $texto) ? "'" . $texto : $texto;
    }
}
