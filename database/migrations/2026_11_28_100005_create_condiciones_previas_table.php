<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('condiciones_previas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->text('descripcion');            // campo cifrado
            $table->dateTime('registrada_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('condiciones_previas');
    }
};
