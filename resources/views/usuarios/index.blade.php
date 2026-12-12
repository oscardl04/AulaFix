@extends('layouts.aulafix')

@section('titulo', 'Usuarios')

@section('contido')
    <section>
        <div class="cabeceira-paxina">
            <div>
                <h1>Usuarios</h1>
                <p class="subtitulo">Contas e permisos de acceso</p>
            </div>
            <a class="boton" href="{{ route('usuarios.create') }}">Nova conta</a>
        </div>

        @include('catalogo.avisos')

        <form class="filtros filtros-usuarios" method="get" action="{{ route('usuarios.index') }}">
            <div>
                <label for="busca">Nome, apelidos ou correo</label>
                <input id="busca" name="busca" type="search" value="{{ $filtros['busca'] ?? '' }}" maxlength="190">
            </div>
            <div>
                <label for="rol">Rol</label>
                <select id="rol" name="rol">
                    <option value="">Todos os roles</option>
                    @foreach ($roles as $rol => $nome)
                        <option value="{{ $rol }}" @selected(($filtros['rol'] ?? null) === $rol)>{{ $nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="activo">Situación da conta</label>
                <select id="activo" name="activo">
                    <option value="">Todas as contas</option>
                    <option value="1" @selected(($filtros['activo'] ?? null) === '1')>Activas</option>
                    <option value="0" @selected(($filtros['activo'] ?? null) === '0')>Desactivadas</option>
                </select>
            </div>
            <div class="accions">
                <button type="submit">Filtrar</button>
                <a class="boton secundario" href="{{ route('usuarios.index') }}">Limpar</a>
            </div>
        </form>

        @if ($usuarios->isEmpty())
            @php($conFiltros = array_filter($filtros, fn ($valor) => $valor !== null))
            @include('catalogo.baleiro', [
                'tituloBaleiro' => $conFiltros ? 'Non hai contas que coincidan coa busca.' : 'Non hai contas para amosar.',
                'axudaBaleiro' => $conFiltros ? 'Cambia a busca ou limpa os filtros para ver máis resultados.' : 'As contas rexistradas aparecerán aquí.',
                'rutaLimpar' => $conFiltros ? 'usuarios.index' : null,
            ])
        @else
            <div class="tabela tabela-usuarios" tabindex="0" role="region" aria-label="Táboa de usuarios">
                <table aria-label="Usuarios">
                    <thead>
                        <tr>
                            <th scope="col">Nome</th>
                            <th scope="col">Apelidos</th>
                            <th scope="col">Enderezo electrónico</th>
                            <th scope="col">Rol</th>
                            <th scope="col">Situación</th>
                            <th scope="col">Accións</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <th scope="row">{{ $usuario->nome }}</th>
                                <td>{{ $usuario->apelidos }}</td>
                                <td class="cela-texto">{{ $usuario->email }}</td>
                                <td>{{ $roles[$usuario->rol] ?? $usuario->rol }}</td>
                                <td><span class="etiqueta {{ $usuario->activo ? 'positivo' : 'neutro' }}">{{ $usuario->activo ? 'Activa' : 'Desactivada' }}</span></td>
                                <td>
                                    <div class="accions">
                                        <a href="{{ route('usuarios.edit', $usuario) }}">Editar</a>
                                        @unless ($usuario->is(auth()->user()))
                                            <form method="post" action="{{ route('usuarios.activo', $usuario) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="activo" value="{{ $usuario->activo ? '0' : '1' }}">
                                                <button type="submit">{{ $usuario->activo ? 'Desactivar' : 'Activar' }}</button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
