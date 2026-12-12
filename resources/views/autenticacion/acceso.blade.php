@extends('layouts.aulafix')

@section('titulo', 'Iniciar sesión')

@section('contexto-acceso')
    <p>Incidencias e equipamentos nun único lugar.</p>
@endsection

@section('contido')
    <section class="tarxeta tarxeta-acceso">
        <h1>Iniciar sesión</h1>
        <p class="subtitulo">Accede coa túa conta.</p>

        @if (session('estado'))
            <p class="aviso" role="status">{{ session('estado') }}</p>
        @endif

        <form class="formulario" method="post" action="{{ route('acceso.entrar') }}">
            @csrf

            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="username" maxlength="190"
                value="{{ is_string(old('email')) ? old('email') : '' }}" required
                @error('email') aria-invalid="true" aria-describedby="erro-email" @enderror>
            @error('email')
                <p id="erro-email" class="erro" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">Contrasinal</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="erro-password" @enderror>
            @error('password')
                <p id="erro-password" class="erro" role="alert">{{ $message }}</p>
            @enderror

            <button type="submit">Entrar</button>
        </form>

        <p class="ligazon">Non tes conta? <a href="{{ route('rexistro') }}">Rexístrate</a>.</p>
    </section>
@endsection
