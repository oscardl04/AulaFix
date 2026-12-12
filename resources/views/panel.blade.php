@extends('layouts.aulafix')
@use('App\Models\Incidencia')

@section('titulo', 'Panel principal')
@section('seccion', 'Inicio')

@section('contido')
    <section>
        <div class="cabeceira-paxina">
            <div>
                <h1>{{ auth()->user()->rol === 'ADMIN' ? 'Panel de administración' : 'O meu panel' }}</h1>
                @switch(auth()->user()->rol)
                    @case('SOLICITANTE')
                        <p class="subtitulo">Resumo das incidencias que rexistraches</p>
                        @break
                    @case('TECNICO')
                        <p class="subtitulo">Incidencias coas túas asignacións activas</p>
                        @break
                    @case('ADMIN')
                        <p class="subtitulo">Resumo e accesos á xestión do centro</p>
                        @break
                @endswitch
                <p class="axuda">Ola, {{ auth()->user()->nome }} {{ auth()->user()->apelidos }}.</p>
            </div>
        </div>

        <dl class="resumo-panel">
            <div class="resumo-total">
                <dt><x-icona nome="clipboard-list" /> {{ auth()->user()->rol === 'TECNICO' ? 'Total de incidencias asignadas' : 'Incidencias totais' }}</dt>
                <dd>{{ $totalIncidencias }}</dd>
            </div>
            @foreach (Incidencia::ESTADOS as $estado => $nome)
                <div class="resumo-{{ strtolower($estado) }}">
                    <dt><x-icona nome="clipboard-list" /> {{ $nome }}</dt>
                    <dd>{{ $incidenciasPorEstado->get($estado, 0) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <nav class="accesos-panel seccion-panel" aria-label="Accesos rápidos">
        <a href="{{ route('incidencias.index') }}"><x-icona nome="clipboard-list" /> Consultar incidencias</a>
        <a href="{{ route('aulas.index') }}"><x-icona nome="door-open" /> {{ auth()->user()->rol === 'ADMIN' ? 'Xestionar aulas' : 'Consultar aulas' }}</a>
        <a href="{{ route('equipamentos.index') }}"><x-icona nome="laptop" /> {{ auth()->user()->rol === 'ADMIN' ? 'Xestionar equipamentos' : 'Consultar equipamentos' }}</a>
        @if (auth()->user()->rol === 'ADMIN')
            <a href="{{ route('usuarios.index') }}"><x-icona nome="users" /> Xestionar usuarios</a>
        @endif
    </nav>

    <section class="seccion-panel">
        <div class="cabeceira-paxina">
            <h2>{{ auth()->user()->rol === 'TECNICO' ? 'Traballo asignado' : 'Incidencias recentes' }}</h2>
            @if (auth()->user()->rol === 'SOLICITANTE')
                <a class="boton" href="{{ route('incidencias.create') }}">Nova incidencia</a>
            @endif
        </div>
        @if ($ultimasIncidencias->isEmpty())
            @include('catalogo.baleiro', [
                'tituloBaleiro' => 'Non hai incidencias para amosar.',
                'axudaBaleiro' => match (auth()->user()->rol) {
                    'SOLICITANTE' => 'As incidencias que rexistres aparecerán aquí.',
                    'TECNICO' => 'As incidencias aparecerán aquí cando teñas unha asignación activa.',
                    'ADMIN' => 'As primeiras incidencias aparecerán aquí cando se rexistren.',
                },
            ])
        @else
            <div class="tabela" tabindex="0" role="region" aria-label="Táboa de incidencias recentes">
                <table aria-label="Últimas cinco incidencias">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Incidencia</th>
                            <th scope="col">Prioridade</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Data de creación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ultimasIncidencias as $incidencia)
                            <tr>
                                <td class="codigo">INC-{{ str_pad($incidencia->id_incidencia, 3, '0', STR_PAD_LEFT) }}</td>
                                <th scope="row" class="cela-texto"><a href="{{ route('incidencias.show', $incidencia) }}">{{ $incidencia->titulo }}</a></th>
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
        <p class="ligazon">
            <a href="{{ route('incidencias.index') }}">{{ auth()->user()->rol === 'ADMIN' ? 'Consultar todas as incidencias' : 'Ver a listaxe de incidencias' }}</a>
        </p>
    </section>

@endsection
