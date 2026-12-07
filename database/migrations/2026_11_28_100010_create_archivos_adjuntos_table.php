<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_adjuntos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atencion_id')->constrained('atenciones')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->string('nombre_archivo', 150);
            $table->string('ruta', 255);
            $table->dateTime('subido_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_adjuntos');
    }
};
