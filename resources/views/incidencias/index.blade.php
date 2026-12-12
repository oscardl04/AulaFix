@extends('layouts.aulafix')
@use('App\Models\Incidencia')

@section('titulo', 'Incidencias')

@section('contido')
    <section>
        <div class="cabeceira-paxina">
            <div>
                <h1>Incidencias</h1>
                <p class="subtitulo">Consulta e filtrado de incidencias</p>
            </div>
            @if (auth()->user()->rol === 'SOLICITANTE')
                <a class="boton" href="{{ route('incidencias.create') }}">Nova incidencia</a>
            @endif
        </div>

        @include('catalogo.avisos')

        <form class="filtros filtros-incidencias" method="get" action="{{ route('incidencias.index') }}">
            <div>
                <label for="titulo">Título</label>
                <input id="titulo" name="titulo" type="search" value="{{ $filtros['titulo'] ?? '' }}" maxlength="150">
            </div>
            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos os estados</option>
                    @foreach (Incidencia::ESTADOS as $valor => $nome)
                        <option value="{{ $valor }}" @selected(($filtros['estado'] ?? null) === $valor)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="prioridade">Prioridade</label>
                <select id="prioridade" name="prioridade">
                    <option value="">Todas as prioridades</option>
                    @foreach (Incidencia::PRIORIDADES as $valor => $nome)
                        <option value="{{ $valor }}" @selected(($filtros['prioridade'] ?? null) === $valor)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="id_equipo">Equipamento</label>
                <select id="id_equipo" name="id_equipo">
                    <option value="">Todos os equipamentos</option>
                    @foreach ($equipamentos as $equipo)
                        <option value="{{ $equipo->id_equipo }}" @selected(($filtros['id_equipo'] ?? null) == $equipo->id_equipo)>
                            {{ $equipo->codigo_inventario }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="data_desde">Data de creación desde</label>
                <input id="data_desde" name="data_desde" type="date" value="{{ $filtros['data_desde'] ?? '' }}">
            </div>
            <div>
                <label for="data_ata">Data de creación ata</label>
                <input id="data_ata" name="data_ata" type="date" value="{{ $filtros['data_ata'] ?? '' }}">
            </div>
            <div class="accions">
                <button type="submit">Filtrar</button>
                <a class="boton secundario" href="{{ route('incidencias.index') }}">Limpar</a>
            </div>
        </form>

        @if ($incidencias->isEmpty())
            @php($conFiltros = array_filter($filtros, fn ($valor) => $valor !== null))
            @include('catalogo.baleiro', [
                'tituloBaleiro' => $conFiltros ? 'Non hai incidencias que coincidan coa busca.' : 'Non hai incidencias para amosar.',
                'axudaBaleiro' => $conFiltros ? 'Cambia a busca ou limpa os filtros para ver máis resultados.' : 'As incidencias que podes consultar aparecerán aquí.',
                'rutaLimpar' => $conFiltros ? 'incidencias.index' : null,
            ])
        @else
            <div class="tabela" tabindex="0" role="region" aria-label="Táboa de incidencias">
                <table aria-label="Incidencias">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Título</th>
                            <th scope="col">Equipamento</th>
                            <th scope="col">Prioridade</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Data de creación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($incidencias as $incidencia)
                            <tr>
                                <td class="codigo">INC-{{ str_pad($incidencia->id_incidencia, 3, '0', STR_PAD_LEFT) }}</td>
                                <th scope="row" class="cela-texto"><a href="{{ route('incidencias.show', $incidencia) }}">{{ $incidencia->titulo }}</a></th>
                                <td>{{ $incidencia->equipo->codigo_inventario }}</td>
                                <td>
                                    <span class="etiqueta prioridade-{{ strtolower($incidencia->prioridade) }}">
                                        {{ Incidencia::PRIORIDADES[$incidencia->prioridade] ?? $incidencia->prioridade }}
                                    </span>
                                </td>
                                <td>
                                    <span class="etiqueta estado-{{ strtolower($incidencia->estado) }}">
                                        {{ Incidencia::ESTADOS[$incidencia->estado] ?? $incidencia->estado }}
                                    </span>
                                </td>
                                <td><time datetime="{{ $incidencia->data_creacion->toAtomString() }}">{{ $incidencia->data_creacion->format('d/m/Y H:i') }}</time></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
