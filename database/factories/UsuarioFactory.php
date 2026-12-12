<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Usuario> */
class UsuarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->firstName(),
            'apelidos' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'contrasinal_hash' => Str::random(32),
        ];
    }
}
