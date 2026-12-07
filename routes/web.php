<?php

use App\Http\Controllers\ExportarFichaController;
use App\Models\ArchivoAdjunto;
use App\Models\Bitacora;
use App\Models\Respaldo;
use App\Services\RespaldoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    // RF-10: listado de pacientes con búsqueda por nombre.
    Route::livewire('pacientes', 'pages::pacientes.index')->name('pacientes.index');

    // RF-15 y RF-22: controles pendientes, con acceso directo a WhatsApp.
    Route::livewire('controles', 'pages::controles.index')->name('controles.index');

    // RF-20: radiografías y fotos. Los archivos están fuera de la carpeta pública y
    // solo se entregan a quien puede ver la ficha del paciente.
    Route::get('adjuntos/{archivo}', function (ArchivoAdjunto $archivo) {
        $paciente = $archivo->atencion->paciente;
        Gate::authorize('view', $paciente);

        $ruta = Storage::disk('local')->path('adjuntos/' . $paciente->id . '/' . basename($archivo->ruta));
        abort_unless(is_file($ruta), 404);

        return response()->file($ruta, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    })->name('adjuntos.ver');

    // RF-13: respaldos de la base de datos (solo el cirujano dentista).
    Route::livewire('respaldos', 'pages::respaldos.index')->name('respaldos.index');

    Route::get('respaldos/{respaldo}/descargar', function (Respaldo $respaldo) {
        Gate::authorize('view', $respaldo);

        $ruta = app(RespaldoService::class)->rutaCompleta($respaldo);
        abort_unless($respaldo->estado === 'Completado' && is_file($ruta), 404);

        // Descargar un respaldo es una acción sensible: queda anotada en la bitácora.
        Bitacora::create([
            'user_id' => Auth::id(),
            'accion' => 'DESCARGAR',
            'tabla_afectada' => 'respaldos',
            'registro_id' => $respaldo->id,
            'detalle' => 'Descarga del archivo de respaldo',
            'fecha_hora' => now(),
        ]);

        return response()->download($ruta);
    })->name('respaldos.descargar');

    // RF-03 y RF-17: registrar paciente. Debe ir antes de pacientes/{paciente}.
    Route::livewire('pacientes/nuevo', 'pages::pacientes.form')->name('pacientes.create');

    // RF-16: exportar la ficha a PDF o Excel.
    Route::get('pacientes/{paciente}/exportar/pdf', [ExportarFichaController::class, 'pdf'])->name('pacientes.exportar.pdf');
    Route::get('pacientes/{paciente}/exportar/excel', [ExportarFichaController::class, 'excel'])->name('pacientes.exportar.excel');

    // RF-09: ficha completa del paciente.
    Route::livewire('pacientes/{paciente}', 'pages::pacientes.show')->name('pacientes.show');

    // RF-06: registrar una atención del paciente.
    Route::livewire('pacientes/{paciente}/atenciones/nueva', 'pages::atenciones.form')->name('atenciones.create');

    // Editar una atención ya guardada.
    Route::livewire('pacientes/{paciente}/atenciones/{atencion}/editar', 'pages::atenciones.edit')->name('atenciones.edit');

    // RF-04: editar paciente.
    Route::livewire('pacientes/{paciente}/editar', 'pages::pacientes.form')->name('pacientes.edit');
});

require __DIR__.'/settings.php';
