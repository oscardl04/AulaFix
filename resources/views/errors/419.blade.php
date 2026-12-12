@extends('layouts.aulafix')

@section('titulo', 'Formulario caducado')

@section('contido')
    <section class="tarxeta">
        <h1>Formulario caducado</h1>
        <p>Volve abrir o formulario e inténtao de novo.</p>
        <a href="{{ url('/') }}">Volver ao inicio</a>
    </section>
@endsection
