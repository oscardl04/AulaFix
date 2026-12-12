<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_incidencia', function (Blueprint $table) {
            $table->id('id_evento');
            $table->foreignId('id_incidencia')->constrained('incidencias', 'id_incidencia')->restrictOnDelete();
            $table->foreignId('id_autor')->constrained('usuarios', 'id_usuario')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->text('descripcion');
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_novo', 20)->nullable();
            $table->dateTime('data_evento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_incidencia');
    }
};
