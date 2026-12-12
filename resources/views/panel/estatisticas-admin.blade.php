@extends('layouts.aulafix')
@use('App\Models\Equipamento')
@use('App\Models\Incidencia')

@section('titulo', 'Estatísticas')

@section('contido')
    <div class="cabeceira-paxina">
        <div>
            <h1>Estatísticas</h1>
            <p class="subtitulo">Resumo de todas as incidencias e dos equipamentos do centro.</p>
        </div>
    </div>
    <div class="estatisticas">
        <div class="tarxeta">
            <h2>Incidencias por estado</h2>
            @include('panel.barras', [
                'etiquetas' => Incidencia::ESTADOS,
                'valores' => $incidenciasPorEstado,
                'total' => $totalIncidencias,
            ])
        </div>

        <div class="tarxeta">
            <h2>Incidencias por prioridade</h2>
            @include('panel.barras', [
                'etiquetas' => array_reverse(Incidencia::PRIORIDADES, true),
                'valores' => $incidenciasPorPrioridade,
                'total' => $totalIncidencias,
            ])
        </div>

        <div class="tarxeta">
            <h2>Equipamentos por estado técnico</h2>
            @include('panel.barras', [
                'etiquetas' => Equipamento::ESTADOS,
                'valores' => $equipamentosPorEstado,
                'total' => $equipamentosPorEstado->sum(),
            ])
        </div>

        <div class="tarxeta">
            <h2>Equipamentos por actividade</h2>
            @include('panel.barras', [
                'etiquetas' => [1 => 'Activos', 0 => 'Desactivados'],
                'valores' => $equipamentosPorActividade,
                'total' => $equipamentosPorActividade->sum(),
            ])
        </div>
    </div>
@endsection
