@extends('layouts.aulafix')

@section('titulo', 'Crear unha conta')

@section('contexto-acceso')
    <p>Rexistro de solicitantes</p>
    <p class="axuda">As contas de técnicos e administradores son creadas pola administración.</p>
@endsection

@section('contido')
    <section class="tarxeta tarxeta-acceso tarxeta-rexistro">
        <h1>Crear unha conta</h1>
        <p class="subtitulo">O rol asignado será Solicitante.</p>

        <form class="formulario" method="post" action="{{ route('rexistro.gardar') }}">
            @csrf

            <div class="campos">
                <div>
                    <label for="nome">Nome</label>
                    <input id="nome" name="nome" type="text" autocomplete="given-name" maxlength="80"
                        value="{{ is_string(old('nome')) ? old('nome') : '' }}" required
                        @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
                    @error('nome')
                        <p id="erro-nome" class="erro" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="apelidos">Apelidos</label>
                    <input id="apelidos" name="apelidos" type="text" autocomplete="family-name" maxlength="120"
                        value="{{ is_string(old('apelidos')) ? old('apelidos') : '' }}" required
                        @error('apelidos') aria-invalid="true" aria-describedby="erro-apelidos" @enderror>
                    @error('apelidos')
                        <p id="erro-apelidos" class="erro" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="username" maxlength="190"
                value="{{ is_string(old('email')) ? old('email') : '' }}" required
                @error('email') aria-invalid="true" aria-describedby="erro-email" @enderror>
            @error('email')
                <p id="erro-email" class="erro" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">Contrasinal</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required
                aria-describedby="axuda-password @error('password') erro-password @enderror"
                @error('password') aria-invalid="true" @enderror>
            <p id="axuda-password" class="axuda">Polo menos 8 caracteres.</p>
            @error('password')
                <p id="erro-password" class="erro" role="alert">{{ $message }}</p>
            @enderror

            <label for="password_confirmation">Repite o contrasinal</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                autocomplete="new-password" required>

            <button type="submit">Crear conta</button>
        </form>

        <p class="ligazon">Xa tes conta? <a href="{{ route('login') }}">Inicia sesión</a>.</p>
    </section>
@endsection
