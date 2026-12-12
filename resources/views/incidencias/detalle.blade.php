@extends('layouts.aulafix')
@use('App\Models\EventoIncidencia')
@use('App\Models\Incidencia')

@php($codigo = 'INC-'.str_pad($incidencia->id_incidencia, 3, '0', STR_PAD_LEFT))
@section('titulo', 'Incidencia '.$codigo)
@section('seccion', 'Detalle de incidencia')

@section('contido')
    <article>
        <div class="cabeceira-paxina">
            <div>
                <h1>{{ $codigo }} · {{ $incidencia->titulo }}</h1>
                <p class="subtitulo">
                    Equipo {{ $incidencia->equipo->codigo_inventario }}{{ $incidencia->equipo->activo ? '' : ' (desactivado)' }} ·
                    Aula {{ $incidencia->equipo->aula->codigo }} · {{ $incidencia->equipo->aula->nome }}{{ $incidencia->equipo->aula->activo ? '' : ' (desactivada)' }}
                </p>
            </div>
            <a href="{{ route('incidencias.index') }}">Volver ás incidencias</a>
        </div>

        @include('catalogo.avisos')

        <div class="detalle-columnas">
            <section class="tarxeta">
                <h2>Información xeral</h2>
                <dl class="datos-incidencia">
                    <div>
                        <dt>Estado</dt>
                        <dd>
                            <span class="etiqueta estado-{{ strtolower($incidencia->estado) }}">
                                {{ Incidencia::ESTADOS[$incidencia->estado] ?? $incidencia->estado }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>Prioridade</dt>
                        <dd>
                            <span class="etiqueta prioridade-{{ strtolower($incidencia->prioridade) }}">
                                {{ Incidencia::PRIORIDADES[$incidencia->prioridade] ?? $incidencia->prioridade }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>Persoa solicitante</dt>
                        <dd>{{ $incidencia->creador->nome }} {{ $incidencia->creador->apelidos }}</dd>
                    </div>
                    @foreach ([
                        'Creación' => $incidencia->data_creacion,
                        'Última actualización' => $incidencia->data_actualizacion,
                        'Resolución' => $incidencia->data_resolucion,
                    ] as $nome => $data)
                        @if ($data)
                            <div>
                                <dt>{{ $nome }}</dt>
                                <dd><time datetime="{{ $data->toAtomString() }}">{{ $data->format('d/m/Y H:i') }}</time></dd>
                            </div>
                        @endif
                    @endforeach
                </dl>

                <h3>Descrición</h3>
                <p class="texto-incidencia">{{ $incidencia->descripcion }}</p>

                @if (in_array(auth()->user()->rol, ['ADMIN', 'TECNICO'], true))
                    <form class="accions cambiar-estado" method="post" action="{{ route('incidencias.estado', $incidencia) }}">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="estado">Novo estado</label>
                            <select id="estado" name="estado" required>
                                @foreach (Incidencia::ESTADOS as $valor => $nome)
                                    <option value="{{ $valor }}" @selected(old('estado', $incidencia->estado) === $valor)>{{ $nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="secundario" type="submit">Gardar estado</button>
                    </form>
                @endif

                <div class="detalle-tecnicos">
                    <div class="cabeceira-paxina">
                        <h3>Técnicos asignados</h3>
                        @if (auth()->user()->rol === 'ADMIN' && $tecnicosDisponibles->isNotEmpty())
                            <button id="abrir-asignacion" type="button" aria-haspopup="dialog"
                                aria-controls="dialogo-asignacion" hidden>Asignar técnicos</button>
                        @endif
                    </div>

                    @if ($incidencia->tecnicosAsignados->isEmpty())
                        <p>Non hai técnicos asignados.</p>
                    @else
                        <ul class="lista-tecnicos">
                            @foreach ($incidencia->tecnicosAsignados->unique('id_usuario') as $tecnico)
                                <li class="accions">
                                    <span>{{ $tecnico->usuario->nome }} {{ $tecnico->usuario->apelidos }}</span>
                                    @if (auth()->user()->rol === 'ADMIN')
                                        <form method="post" action="{{ route('incidencias.retirar', [$incidencia, $tecnico]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="perigo" type="submit"
                                                aria-label="Retirar a asignación de {{ $tecnico->usuario->nome }} {{ $tecnico->usuario->apelidos }}">
                                                Retirar
                                            </button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if (auth()->user()->rol === 'ADMIN')
                        @if ($tecnicosDisponibles->isEmpty())
                            <p class="axuda">Non hai técnicos dispoñibles para engadir.</p>
                        @else
                            @include('incidencias.asignacion')
                        @endif
                    @endif
                </div>
            </section>

            <div class="detalle-lateral">
                <section class="tarxeta">
                    <h2>Historial de eventos</h2>
                    @if ($incidencia->eventos->isEmpty())
                        <p>Non hai eventos rexistrados.</p>
                    @else
                        <ol class="historial">
                            @foreach ($incidencia->eventos as $evento)
                                <li>
                                    <p class="historial-tipo">
                                        <time datetime="{{ $evento->data_evento->toAtomString() }}">{{ $evento->data_evento->format('d/m/Y H:i') }}</time>
                                        · {{ EventoIncidencia::TIPOS[$evento->tipo] ?? $evento->tipo }}
                                    </p>
                                    <p class="axuda">{{ $evento->autor->nome }} {{ $evento->autor->apelidos }}</p>
                                    <p class="texto-incidencia">{{ $evento->descripcion }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>

                <section class="tarxeta">
                    <h2>Nova observación</h2>
                    <form class="formulario" method="post" action="{{ route('incidencias.observar', $incidencia) }}">
                        @csrf
                        <label for="observacion">Observación</label>
                        <textarea id="observacion" name="observacion" rows="4" maxlength="65535"
                            required>{{ is_string(old('observacion')) ? old('observacion') : '' }}</textarea>
                        <div class="accions formulario-accions">
                            <button type="submit">Engadir observación</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </article>
@endsection
