<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CrearAdmin extends Command
{
    protected $signature = 'aulafix:crear-admin';

    protected $description = 'Crea unha conta de administrador para AulaFix';

    public function handle(): int
    {
        $datos = [
            'nome' => trim((string) $this->ask('Nome')),
            'apelidos' => trim((string) $this->ask('Apelidos')),
            'email' => trim((string) $this->ask('Enderezo electrónico')),
            'password' => $this->secret('Contrasinal', false),
            'password_confirmation' => $this->secret('Repite o contrasinal', false),
        ];

        $validador = Validator::make($datos, [
            'nome' => ['required', 'string', 'max:80'],
            'apelidos' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:usuarios,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $erro) {
                $this->error($erro);
            }

            return self::FAILURE;
        }

        try {
            Usuario::create([
                'nome' => $datos['nome'],
                'apelidos' => $datos['apelidos'],
                'email' => $datos['email'],
                'contrasinal_hash' => Hash::make($datos['password']),
                'rol' => 'ADMIN',
                'activo' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->error(__('validation.custom.email.unique'));

            return self::FAILURE;
        }

        $this->info('A conta de administrador foi creada.');

        return self::SUCCESS;
    }
}
