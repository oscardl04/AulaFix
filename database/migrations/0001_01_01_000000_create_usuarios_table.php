<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->string('nome', 80);
            $table->string('apelidos', 120);
            $table->string('email', 190)->unique();
            $table->string('contrasinal_hash', 255);
            $table->string('rol', 20)->default('SOLICITANTE');
            $table->boolean('activo')->default(true);
            $table->dateTime('data_alta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
