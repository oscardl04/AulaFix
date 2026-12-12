@extends('layouts.aulafix')

@php
    $titulo = $aula->exists ? 'Editar aula' : 'Nova aula';
    $valor = fn ($campo) => is_string($texto = old($campo, $aula->$campo)) ? $texto : '';
@endphp

@section('titulo', $titulo)

@section('contido')
    <section class="contedor-formulario">
        <div class="cabeceira-paxina">
            <div>
                <h1>{{ $titulo }}</h1>
                <p class="subtitulo">Datos básicos da aula</p>
            </div>
        </div>

        @include('catalogo.avisos')

        <form class="tarxeta formulario campos" method="post" action="{{ $aula->exists ? route('aulas.update', $aula) : route('aulas.store') }}">
            @csrf
            @if ($aula->exists)
                @method('PUT')
            @endif

            <div>
                <label for="codigo">Código</label>
                <input id="codigo" name="codigo" value="{{ $valor('codigo') }}" maxlength="30" required>
            </div>

            <div>
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="{{ $valor('nome') }}" maxlength="100" required>
            </div>

            <div class="campo-completo">
                <label for="localizacion">Localización (opcional)</label>
                <input id="localizacion" name="localizacion" value="{{ $valor('localizacion') }}" maxlength="150">
            </div>

            <div>
                <p class="label">Situación</p>
                <span class="etiqueta {{ (! $aula->exists || $aula->activo) ? 'positivo' : 'neutro' }}">
                    {{ (! $aula->exists || $aula->activo) ? 'Activa' : 'Desactivada' }}
                </span>
            </div>

            <div class="accions formulario-accions campo-completo">
                <a class="boton secundario" href="{{ route('aulas.index') }}">Cancelar</a>
                <button type="submit">Gardar aula</button>
            </div>
        </form>
    </section>
@endsection
