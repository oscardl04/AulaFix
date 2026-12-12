<?php

namespace App\Http\Controllers;

use App\Models\Equipamento;
use App\Models\Incidencia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        $incidencias = Incidencia::visiblesPara($usuario);
        $incidenciasPorEstado = $this->contarPorEstado(clone $incidencias);

        $datos = [
            'totalIncidencias' => $incidenciasPorEstado->sum(),
            'incidenciasPorEstado' => $incidenciasPorEstado,
            'ultimasIncidencias' => (clone $incidencias)
                ->orderByDesc('data_creacion')->orderByDesc('id_incidencia')->limit(5)
                ->get(['id_incidencia', 'titulo', 'estado', 'prioridade', 'data_creacion']),
        ];

        return view('panel', $datos);
    }

    public function estatisticas(): View
    {
        $incidenciasPorEstado = $this->contarPorEstado(Incidencia::query());

        return view('panel.estatisticas-admin', [
            'totalIncidencias' => $incidenciasPorEstado->sum(),
            'incidenciasPorEstado' => $incidenciasPorEstado,
            'incidenciasPorPrioridade' => Incidencia::selectRaw('prioridade, COUNT(*) AS total')
                ->groupBy('prioridade')->pluck('total', 'prioridade'),
            'equipamentosPorEstado' => $this->contarPorEstado(Equipamento::query()),
            'equipamentosPorActividade' => Equipamento::selectRaw('activo, COUNT(*) AS total')
                ->groupBy('activo')->pluck('total', 'activo'),
        ]);
    }

    private function contarPorEstado(Builder $consulta): Collection
    {
        return $consulta->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado');
    }
}
