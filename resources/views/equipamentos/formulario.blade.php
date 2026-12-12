@extends('layouts.aulafix')

@php
    $titulo = $equipamento->exists ? 'Editar equipamento' : 'Novo equipamento';
    $valor = fn ($campo) => is_string($texto = old($campo, $equipamento->$campo)) ? $texto : '';
@endphp

@section('titulo', $titulo)

@section('contido')
    <section class="contedor-formulario">
        <div class="cabeceira-paxina">
            <div>
                <h1>{{ $titulo }}</h1>
                <p class="subtitulo">Datos e localización do equipamento</p>
            </div>
        </div>

        @include('catalogo.avisos')

        @if ($aulas->isEmpty())
            <p class="tarxeta">Para gardar un equipamento, primeiro tes que <a href="{{ route('aulas.create') }}">crear unha aula</a>.</p>
        @else
            <form class="tarxeta formulario campos" method="post" action="{{ $equipamento->exists ? route('equipamentos.update', $equipamento) : route('equipamentos.store') }}">
                @csrf
                @if ($equipamento->exists)
                    @method('PUT')
                @endif

                <div>
                    <label for="codigo_inventario">Código de inventario</label>
                    <input id="codigo_inventario" name="codigo_inventario" value="{{ $valor('codigo_inventario') }}" maxlength="40" required>
                </div>

                <div>
                    <label for="tipo">Tipo</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">Selecciona un tipo</option>
                        @foreach ($tipos as $tipo => $nome)
                            <option value="{{ $tipo }}" @selected(old('tipo', $equipamento->tipo) === $tipo)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="marca">Marca (opcional)</label>
                    <input id="marca" name="marca" value="{{ $valor('marca') }}" maxlength="80">
                </div>

                <div>
                    <label for="modelo">Modelo (opcional)</label>
                    <input id="modelo" name="modelo" value="{{ $valor('modelo') }}" maxlength="100">
                </div>

                <div>
                    <label for="numero_serie">Número de serie (opcional)</label>
                    <input id="numero_serie" name="numero_serie" value="{{ $valor('numero_serie') }}" maxlength="100">
                </div>

                <div>
                    <label for="id_aula">Aula</label>
                    <select id="id_aula" name="id_aula" required>
                        <option value="">Selecciona unha aula</option>
                        @foreach ($aulas as $aula)
                            <option value="{{ $aula->id_aula }}" @selected(old('id_aula', $equipamento->id_aula) == $aula->id_aula)>
                                {{ $aula->codigo }} · {{ $aula->nome }}{{ $aula->activo ? '' : ' (desactivada)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado" required>
                        <option value="">Selecciona un estado</option>
                        @foreach ($estados as $estado => $nome)
                            <option value="{{ $estado }}" @selected(old('estado', $equipamento->estado) === $estado)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <p class="label">Situación</p>
                    <span class="etiqueta {{ (! $equipamento->exists || $equipamento->activo) ? 'positivo' : 'neutro' }}">
                        {{ (! $equipamento->exists || $equipamento->activo) ? 'Activo' : 'Desactivado' }}
                    </span>
                </div>

                <div class="accions formulario-accions campo-completo">
                    <a class="boton secundario" href="{{ route('equipamentos.index') }}">Cancelar</a>
                    <button type="submit">Gardar equipamento</button>
                </div>
            </form>
        @endif
    </section>
@endsection
