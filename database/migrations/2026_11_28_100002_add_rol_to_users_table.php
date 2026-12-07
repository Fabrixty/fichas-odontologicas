<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// La tabla "usuario" del modelo entidad-relación se implementa con la
// tabla "users" de Laravel (que ya trae el inicio de sesión).
// Aquí solo se agregan el rol y el estado activo.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('rol_id')->nullable()->after('password')
                ->constrained('roles')->restrictOnDelete();
            $table->boolean('activo')->default(true)->after('rol_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rol_id');
            $table->dropColumn('activo');
        });
    }
};
