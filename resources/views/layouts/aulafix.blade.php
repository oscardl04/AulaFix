<!doctype html>
<html lang="gl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · AulaFix</title>
    <link rel="stylesheet" href="{{ asset('css/aulafix.css') }}">
    <script src="{{ asset('js/aulafix.js') }}" defer></script>
</head>
<body>
    @auth
        <a class="saltar-contido" href="#contido-principal">Saltar ao contido</a>
        <div class="aplicacion">
            @include('layouts.menu')
            <div class="zona-principal">
                <header class="cabeceira">
                    <span>
                        @hasSection('seccion')
                            @yield('seccion')
                        @else
                            @yield('titulo')
                        @endif
                    </span>
                    <span class="etiqueta rol">{{ \App\Models\Usuario::ROLES[auth()->user()->rol] ?? auth()->user()->rol }}</span>
                </header>
                <main class="contido" id="contido-principal">
                    @yield('contido')
                </main>
            </div>
        </div>
    @else
        <div @class(['acceso', 'acceso-contas' => $__env->hasSection('contexto-acceso')])>
            <aside class="acceso-marca">
                @include('layouts.marca')
                @yield('contexto-acceso')
            </aside>
            <main class="acceso-contido" id="contido-principal">
                @yield('contido')
            </main>
        </div>
    @endauth
</body>
</html>
