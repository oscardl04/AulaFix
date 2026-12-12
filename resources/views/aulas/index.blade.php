@extends('layouts.aulafix')

@section('titulo', 'Aulas')

@section('contido')
    <section>
        <div class="cabeceira-paxina">
            <div>
                <h1>Aulas</h1>
                <p class="subtitulo">Localización dos equipamentos</p>
            </div>
            @if ($podeXestionar)
                <a class="boton" href="{{ route('aulas.create') }}">Nova aula</a>
            @endif
        </div>

        @include('catalogo.avisos')

        <form class="filtros filtros-aulas" method="get" action="{{ route('aulas.index') }}">
            <div>
                <label for="busca">Buscar por código ou nome</label>
                <input id="busca" name="busca" type="search" value="{{ $busca }}" maxlength="100">
            </div>
            <div class="accions">
                <button type="submit">Buscar</button>
                <a class="boton secundario" href="{{ route('aulas.index') }}">Limpar</a>
            </div>
        </form>

        @if ($aulas->isEmpty())
            @php($conFiltros = $busca !== null)
            @include('catalogo.baleiro', [
                'tituloBaleiro' => $conFiltros ? 'Non hai aulas que coincidan coa busca.' : 'Non hai aulas para amosar.',
                'axudaBaleiro' => $conFiltros ? 'Cambia a busca ou limpa os filtros para ver máis resultados.' : 'As aulas dispoñibles para a túa conta aparecerán aquí.',
                'rutaLimpar' => $conFiltros ? 'aulas.index' : null,
            ])
        @else
            <div class="tabela" tabindex="0" role="region" aria-label="Táboa de aulas">
                <table aria-label="Aulas">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Nome</th>
                            <th scope="col">Localización</th>
                            @if ($podeXestionar)
                                <th scope="col">Situación</th>
                                <th scope="col">Accións</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($aulas as $aula)
                            <tr>
                                <th scope="row" class="codigo">{{ $aula->codigo }}</th>
                                <td class="cela-texto">{{ $aula->nome }}</td>
                                <td>{{ $aula->localizacion ?? '—' }}</td>
                                @if ($podeXestionar)
                                    <td><span class="etiqueta {{ $aula->activo ? 'positivo' : 'neutro' }}">{{ $aula->activo ? 'Activa' : 'Desactivada' }}</span></td>
                                    <td>
                                        <div class="accions">
                                            <a href="{{ route('aulas.edit', $aula) }}">Editar</a>
                                            <form method="post" action="{{ route('aulas.activo', $aula) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="activo" value="{{ $aula->activo ? '0' : '1' }}">
                                                <button type="submit">{{ $aula->activo ? 'Desactivar' : 'Activar' }}</button>
                                            </form>
                                            <form method="post" action="{{ route('aulas.destroy', $aula) }}"
                                                onsubmit="return confirm('Queres eliminar esta aula?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="perigo" type="submit">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
