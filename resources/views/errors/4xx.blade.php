@extends('layouts.aulafix')

@php
    $titulo = match ($exception->getStatusCode()) {
        404 => 'Páxina non atopada',
        405 => 'Acción non permitida',
        429 => 'Demasiadas solicitudes',
        default => 'Non se puido completar a solicitude',
    };
@endphp

@section('titulo', $titulo)

@section('contido')
    <section class="tarxeta">
        <h1>{{ $titulo }}</h1>
        <p><a href="{{ url('/') }}">Volver ao inicio</a></p>
    </section>
@endsection
