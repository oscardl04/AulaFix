@extends('layouts.aulafix')
@use('App\Models\Incidencia')

@section('titulo', 'Nova incidencia')

@section('contido')
    <section class="contedor-formulario">
        <div class="cabeceira-paxina">
            <div>
                <h1>Nova incidencia</h1>
                <p class="subtitulo">Comunica un problema dun equipamento.</p>
            </div>
        </div>

        @include('catalogo.avisos')

        @if ($equipamentos->isEmpty())
            <p class="tarxeta">Non hai equipamentos dispoñibles para rexistrar unha incidencia.</p>
        @else
            <form class="tarxeta formulario campos" method="post" action="{{ route('incidencias.store') }}">
                @csrf

                <div class="campo-completo">
                    <label for="titulo">Título</label>
                    <input id="titulo" name="titulo" value="{{ is_string(old('titulo')) ? old('titulo') : '' }}" maxlength="150" required>
                </div>

                <div class="campo-completo">
                    <label for="descripcion">Descrición</label>
                    <textarea id="descripcion" name="descripcion" rows="6" maxlength="65535" required>{{ is_string(old('descripcion')) ? old('descripcion') : '' }}</textarea>
                </div>

                <div>
                    <label for="prioridade">Prioridade</label>
                    <select id="prioridade" name="prioridade" required>
                        <option value="">Selecciona unha prioridade</option>
                        @foreach (Incidencia::PRIORIDADES as $valor => $nome)
                            <option value="{{ $valor }}" @selected(old('prioridade') === $valor)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="id_equipo">Equipamento afectado</label>
                    <select id="id_equipo" name="id_equipo" required>
                        <option value="">Selecciona un equipamento</option>
                        @foreach ($equipamentos as $equipo)
                            <option value="{{ $equipo->id_equipo }}" @selected(old('id_equipo') == $equipo->id_equipo)>
                                {{ $equipo->codigo_inventario }} · {{ $equipo->aula->codigo }} · {{ $equipo->aula->nome }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="accions formulario-accions campo-completo">
                    <a class="boton secundario" href="{{ route('incidencias.index') }}">Cancelar</a>
                    <button type="submit">Rexistrar incidencia</button>
                </div>
            </form>
        @endif
    </section>
@endsection
