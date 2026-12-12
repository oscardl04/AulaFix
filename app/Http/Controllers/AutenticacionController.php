<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AutenticacionController extends Controller
{
    public function rexistrar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nome' => ['required', 'string', 'max:80'],
            'apelidos' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:usuarios,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ]);

        try {
            Usuario::create([
                'nome' => $datos['nome'],
                'apelidos' => $datos['apelidos'],
                'email' => $datos['email'],
                'contrasinal_hash' => Hash::make($datos['password']),
                'rol' => 'SOLICITANTE',
                'activo' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => __('validation.custom.email.unique'),
            ]);
        }

        return redirect()->route('login')->with('estado', 'A conta foi creada. Xa podes iniciar sesión.');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['bail', 'required', 'string', 'regex:/\A[^\x00]{1,72}\z/'],
        ]);

        $chave = 'acceso:'.Str::lower($datos['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($chave, 5)) {
            $segundos = RateLimiter::availableIn($chave);

            throw ValidationException::withMessages([
                'email' => "Fixeches demasiados intentos. Agarda {$segundos} s e téntao de novo.",
            ]);
        }

        if (! Auth::attempt([...$datos, 'activo' => true])) {
            RateLimiter::hit($chave, 60);

            throw ValidationException::withMessages([
                'email' => 'Non se puido iniciar sesión. Revisa o correo e o contrasinal ou comproba que a conta está activa.',
            ]);
        }

        RateLimiter::clear($chave);
        $request->session()->regenerate();

        return redirect()->route('panel');
    }

    public function sair(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
