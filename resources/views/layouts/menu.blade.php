@php
    $seccions = [
        ['panel', 'panel.*', 'Inicio', 'house'],
        ['incidencias.index', 'incidencias.*', 'Incidencias', 'clipboard-list'],
        ['aulas.index', 'aulas.*', 'Aulas', 'door-open'],
        ['equipamentos.index', 'equipamentos.*', 'Equipamentos', 'laptop'],
    ];

    if (auth()->user()->rol === 'ADMIN') {
        $seccions[] = ['usuarios.index', 'usuarios.*', 'Usuarios', 'users'];
        $seccions[] = ['estatisticas', 'estatisticas', 'Estatísticas', 'chart-column'];
    }
@endphp

<aside class="lateral">
    <div class="lateral-cabeceira">
        @include('layouts.marca')
        <button id="alternar-menu" class="alternar-menu" type="button" aria-controls="menu-lateral"
            aria-expanded="false" hidden>
            <x-icona nome="menu" /> Menú
        </button>
    </div>
    <div class="lateral-contido" id="menu-lateral">
        <p class="lateral-contexto">Xestión de incidencias</p>
        <nav class="lateral-nav" aria-label="Navegación principal">
            @foreach ($seccions as [$ruta, $patron, $texto, $icona])
                <a href="{{ route($ruta) }}" @if (request()->routeIs($patron)) aria-current="page" @endif>
                    <x-icona :nome="$icona" /> {{ $texto }}
                </a>
            @endforeach
        </nav>
        <form class="lateral-saida" method="post" action="{{ route('sair') }}">
            @csrf
            <button type="submit"><x-icona nome="log-out" /> Pechar sesión</button>
        </form>
    </div>
</aside>
