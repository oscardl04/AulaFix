@extends('layouts.aulafix')

@section('titulo', 'Acceso denegado')

@section('contido')
    <section class="tarxeta">
        <h1>Acceso denegado</h1>
        @if (auth()->user()?->activo)
            <p>Non tes permiso para acceder a esta páxina.</p>
            <a href="{{ route('panel') }}">Volver ao teu panel</a>
        @else
            <p>A túa conta está desactivada.</p>
        @endif

    </section>
@endsection
