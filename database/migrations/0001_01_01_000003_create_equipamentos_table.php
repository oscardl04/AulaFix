<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipamentos', function (Blueprint $table) {
            $table->id('id_equipo');
            $table->string('codigo_inventario', 40)->unique();
            $table->string('tipo', 20);
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 100)->nullable();
            $table->string('numero_serie', 100)->nullable()->unique();
            $table->string('estado', 20);
            $table->foreignId('id_aula')->constrained('aulas', 'id_aula')->restrictOnDelete();
            $table->boolean('activo')->default(true);
            $table->dateTime('data_alta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipamentos');
    }
};
