<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odontograma_piezas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atencion_id')->constrained('atenciones')->restrictOnDelete();
            $table->unsignedTinyInteger('numero_pieza');
            $table->string('estado', 20);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odontograma_piezas');
    }
};
