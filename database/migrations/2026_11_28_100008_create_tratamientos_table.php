<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atencion_id')->constrained('atenciones')->restrictOnDelete();
            $table->foreignId('diagnostico_id')->constrained('diagnosticos')->restrictOnDelete();
            $table->text('descripcion');            // campo cifrado
            $table->string('pieza_dental', 10);
            $table->string('estado', 20);
            $table->date('fecha_inicio');
            $table->date('fecha_termino')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tratamientos');
    }
};
