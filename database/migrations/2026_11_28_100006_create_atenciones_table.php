<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atenciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('tipo_atencion_id')->constrained('tipos_atencion')->restrictOnDelete();
            $table->dateTime('fecha_atencion');
            $table->string('motivo', 150);
            $table->text('dolor_actual')->nullable();   // campo cifrado
            $table->date('fecha_ultima_atencion_previa')->nullable();
            $table->date('proximo_control')->nullable();
            $table->text('observaciones')->nullable();  // campo cifrado

            // Apoya el listado de controles pendientes (RF-15).
            $table->index('proximo_control');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atenciones');
    }
};
