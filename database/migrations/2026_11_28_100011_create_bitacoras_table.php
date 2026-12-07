<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacoras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('accion', 20);
            $table->string('tabla_afectada', 50);
            $table->unsignedBigInteger('registro_id');
            $table->text('detalle')->nullable();
            $table->dateTime('fecha_hora');

            $table->index(['tabla_afectada', 'registro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacoras');
    }
};
