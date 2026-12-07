<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respaldos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->string('estado', 20);
            $table->string('ruta_archivo', 255);
            $table->dateTime('fecha_hora');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respaldos');
    }
};
