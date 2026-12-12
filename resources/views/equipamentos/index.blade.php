@extends('layouts.aulafix')

@section('titulo', 'Equipamentos')

@section('contido')
    <section>
        <div class="cabeceira-paxina">
            <div>
                <h1>Equipamentos</h1>
                <p class="subtitulo">Inventario do centro</p>
            </div>
            @if ($podeXestionar)
                <a class="boton" href="{{ route('equipamentos.create') }}">Novo equipamento</a>
            @endif
        </div>

        @include('catalogo.avisos')

        <form class="filtros filtros-equipamentos" method="get" action="{{ route('equipamentos.index') }}">
            <div>
                <label for="codigo_inventario">Código de inventario</label>
                <input id="codigo_inventario" name="codigo_inventario" maxlength="40"
                    value="{{ $filtros['codigo_inventario'] ?? '' }}">
            </div>
            <div>
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">
                    <option value="">Todos os tipos</option>
                    @foreach ($tipos as $valor => $nome)
                        <option value="{{ $valor }}" @selected(($filtros['tipo'] ?? null) === $valor)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="id_aula">Aula</label>
                <select id="id_aula" name="id_aula">
                    <option value="">Todas as aulas</option>
                    @foreach ($aulas as $aula)
                        <option value="{{ $aula->id_aula }}" @selected(($filtros['id_aula'] ?? null) == $aula->id_aula)>
                            {{ $aula->codigo }} · {{ $aula->nome }}{{ $aula->activo ? '' : ' (desactivada)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos os estados</option>
                    @foreach ($estados as $valor => $nome)
                        <option value="{{ $valor }}" @selected(($filtros['estado'] ?? null) === $valor)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="accions">
                <button type="submit">Filtrar</button>
                <a class="boton secundario" href="{{ route('equipamentos.index') }}">Limpar</a>
            </div>
        </form>

        @if ($equipamentos->isEmpty())
            @php($conFiltros = array_filter($filtros, fn ($valor) => $valor !== null))
            @include('catalogo.baleiro', [
                'tituloBaleiro' => $conFiltros ? 'Non hai equipamentos que coincidan coa busca.' : 'Non hai equipamentos para amosar.',
                'axudaBaleiro' => $conFiltros ? 'Cambia a busca ou limpa os filtros para ver máis resultados.' : 'Os equipamentos dispoñibles para a túa conta aparecerán aquí.',
                'rutaLimpar' => $conFiltros ? 'equipamentos.index' : null,
            ])
        @else
            <div class="tabela tabela-equipamentos" tabindex="0" role="region" aria-label="Táboa de equipamentos">
                <table aria-label="Equipamentos">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Marca e modelo</th>
                            <th scope="col">N.º de serie</th>
                            <th scope="col">Aula</th>
                            <th scope="col">Estado técnico</th>
                            @if ($podeXestionar)
                                <th scope="col">Situación</th>
                                <th scope="col">Accións</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($equipamentos as $equipamento)
                            @php($marcaModelo = trim($equipamento->marca.' '.$equipamento->modelo))
                            <tr>
                                <th scope="row" class="codigo">{{ $equipamento->codigo_inventario }}</th>
                                <td>{{ $tipos[$equipamento->tipo] ?? $equipamento->tipo }}</td>
                                <td class="cela-texto">{{ $marcaModelo !== '' ? $marcaModelo : '—' }}</td>
                                <td>{{ $equipamento->numero_serie ?? '—' }}</td>
                                <td class="cela-texto">
                                    {{ $equipamento->aula->codigo }} · {{ $equipamento->aula->nome }}
                                    @unless ($equipamento->aula->activo)
                                        <span class="axuda">(desactivada)</span>
                                    @endunless
                                </td>
                                <td>
                                    <span class="etiqueta tecnico-{{ strtolower($equipamento->estado) }}">
                                        {{ $estados[$equipamento->estado] ?? $equipamento->estado }}
                                    </span>
                                </td>
                                @if ($podeXestionar)
                                    <td><span class="etiqueta {{ $equipamento->activo ? 'positivo' : 'neutro' }}">{{ $equipamento->activo ? 'Activo' : 'Desactivado' }}</span></td>
                                    <td>
                                        <div class="accions">
                                            <a href="{{ route('equipamentos.edit', $equipamento) }}">Editar</a>
                                            <form method="post" action="{{ route('equipamentos.activo', $equipamento) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="activo" value="{{ $equipamento->activo ? '0' : '1' }}">
                                                <button type="submit">{{ $equipamento->activo ? 'Desactivar' : 'Activar' }}</button>
                                            </form>
                                            <form method="post" action="{{ route('equipamentos.destroy', $equipamento) }}"
                                                onsubmit="return confirm('Queres eliminar este equipamento?')">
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
