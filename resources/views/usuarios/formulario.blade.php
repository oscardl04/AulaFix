@extends('layouts.aulafix')

@php
    $titulo = $usuario->exists ? 'Editar conta' : 'Nova conta';
    $contaPropia = $usuario->is(auth()->user());
    $valor = fn ($campo, $actual) => is_string($texto = old($campo, $actual)) ? $texto : '';
@endphp

@section('titulo', $titulo)

@section('contido')
    <section class="contedor-formulario">
        <div class="cabeceira-paxina">
            <div>
                <h1>{{ $titulo }}</h1>
                <p class="subtitulo">Datos da conta e permisos de acceso</p>
            </div>
        </div>

        @include('catalogo.avisos')

        <form class="tarxeta formulario campos" method="post" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}">
            @csrf
            @if ($usuario->exists)
                @method('PUT')
            @endif

            <div>
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="{{ $valor('nome', $usuario->nome) }}" maxlength="80" required>
            </div>

            <div>
                <label for="apelidos">Apelidos</label>
                <input id="apelidos" name="apelidos" value="{{ $valor('apelidos', $usuario->apelidos) }}" maxlength="120" required>
            </div>

            <div class="campo-completo">
                <label for="email">Enderezo electrónico</label>
                <input id="email" name="email" type="email" value="{{ $valor('email', $usuario->email) }}" maxlength="190" required>
            </div>

            <div>
                <label for="password">{{ $usuario->exists ? 'Novo contrasinal (opcional)' : 'Contrasinal' }}</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password"
                    aria-describedby="axuda-password" @required(! $usuario->exists)>
                <p id="axuda-password" class="axuda">
                    @if ($usuario->exists)
                        Déixao baleiro para conservar o contrasinal actual.
                    @else
                        Polo menos 8 caracteres.
                    @endif
                </p>
            </div>

            <div>
                <label for="rol">Rol</label>
                @if ($contaPropia)
                    <input type="hidden" name="rol" value="{{ $usuario->rol }}">
                @endif
                <select id="rol" name="rol" @disabled($contaPropia) required>
                    @foreach ($roles as $rol => $nome)
                        <option value="{{ $rol }}" @selected(($contaPropia ? $usuario->rol : old('rol', $usuario->rol ?? 'SOLICITANTE')) === $rol)>
                            {{ $nome }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="campo-especialidade">
                <label for="especialidade">Especialidade (opcional)</label>
                <input id="especialidade" name="especialidade" maxlength="100" aria-describedby="axuda-especialidade"
                    value="{{ $valor('especialidade', $usuario->tecnico?->especialidade) }}">
                <p id="axuda-especialidade" class="axuda">Só se garda para o rol Técnico.</p>
            </div>

            <div>
                <p class="label">Situación</p>
                <span class="etiqueta {{ (! $usuario->exists || $usuario->activo) ? 'positivo' : 'neutro' }}">
                    {{ (! $usuario->exists || $usuario->activo) ? 'Activa' : 'Desactivada' }}
                </span>
            </div>

            <div class="accions formulario-accions campo-completo">
                <a class="boton secundario" href="{{ route('usuarios.index') }}">Cancelar</a>
                <button type="submit">Gardar conta</button>
            </div>
        </form>
    </section>
@endsection
