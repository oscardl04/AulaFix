<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencia_tecnico', function (Blueprint $table) {
            $table->id('id_asignacion');
            $table->foreignId('id_incidencia')->constrained('incidencias', 'id_incidencia')->restrictOnDelete();
            $table->foreignId('id_tecnico')->constrained('tecnicos', 'id_usuario')->restrictOnDelete();
            $table->foreignId('id_asignador')->constrained('usuarios', 'id_usuario')->restrictOnDelete();
            $table->dateTime('data_asignacion');
            $table->dateTime('data_fin')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencia_tecnico');
    }
};
