<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias', function (Blueprint $table) {
            $table->id('id_incidencia');
            $table->string('titulo', 150);
            $table->text('descripcion');
            $table->string('prioridade', 20);
            $table->string('estado', 20)->default('PENDENTE');
            $table->foreignId('id_creador')->constrained('usuarios', 'id_usuario')->restrictOnDelete();
            $table->foreignId('id_equipo')->constrained('equipamentos', 'id_equipo')->restrictOnDelete();
            $table->dateTime('data_creacion');
            $table->dateTime('data_actualizacion');
            $table->dateTime('data_resolucion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias');
    }
};
