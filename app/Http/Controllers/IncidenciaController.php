<?php

namespace App\Http\Controllers;

use App\Models\Equipamento;
use App\Models\Incidencia;
use App\Models\Usuario;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IncidenciaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $validador = Validator::make($request->query(), [
            'titulo' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', Rule::in(array_keys(Incidencia::ESTADOS))],
            'prioridade' => ['nullable', Rule::in(array_keys(Incidencia::PRIORIDADES))],
            'id_equipo' => ['nullable', 'integer', 'min:1'],
            'data_desde' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'data_ata' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ]);
        $validador->after(function ($validacion) {
            $datos = $validacion->getData();

            if (! $validacion->errors()->hasAny(['data_desde', 'data_ata'])
                && isset($datos['data_desde'], $datos['data_ata'])
                && $datos['data_ata'] < $datos['data_desde']) {
                $validacion->errors()->add('data_ata', 'A data final debe ser igual ou posterior á data inicial.');
            }
        });

        if ($validador->fails()) {
            return redirect()->route('incidencias.index')->withErrors($validador);
        }

        $filtros = $validador->validated();
        $visibles = Incidencia::visiblesPara($request->user());
        $consulta = (clone $visibles)->with('equipo:id_equipo,codigo_inventario');

        if (isset($filtros['titulo'])) {
            $titulo = strtr($filtros['titulo'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $consulta->whereRaw("titulo LIKE ? ESCAPE '!'", ["%{$titulo}%"]);
        }

        foreach (['estado', 'prioridade', 'id_equipo'] as $campo) {
            if (isset($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }

        if (isset($filtros['data_desde'])) {
            $consulta->where('data_creacion', '>=', $filtros['data_desde'].' 00:00:00');
        }

        if (isset($filtros['data_ata'])) {
            $consulta->where('data_creacion', '<=', $filtros['data_ata'].' 23:59:59');
        }

        return view('incidencias.index', [
            'incidencias' => $consulta->orderByDesc('data_creacion')->orderByDesc('id_incidencia')
                ->get(['id_incidencia', 'titulo', 'prioridade', 'estado', 'data_creacion', 'id_equipo']),
            'equipamentos' => Equipamento::whereIn('id_equipo', $visibles->select('id_equipo'))
                ->orderBy('codigo_inventario')->get(['id_equipo', 'codigo_inventario']),
            'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('incidencias.crear', [
            'equipamentos' => Equipamento::disponibles()->with('aula')->orderBy('codigo_inventario')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['bail', 'required', 'string', function (string $campo, string $valor, Closure $erro): void {
                if (strlen($valor) > 65535) {
                    $erro('A descrición non pode ocupar máis de 65 535 bytes.');
                }
            }],
            'prioridade' => ['required', Rule::in(array_keys(Incidencia::PRIORIDADES))],
            'id_equipo' => ['required', 'integer', 'min:1'],
        ]);

        $incidencia = DB::transaction(function () use ($datos, $request) {
            $equipo = Equipamento::lockForUpdate()->find($datos['id_equipo']);

            if (! $equipo?->activo || ! $equipo->aula()->where('activo', true)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['id_equipo' => 'Escolle un equipamento activo dunha aula activa.']);
            }

            $incidencia = $request->user()->incidenciasCreadas()->create([...$datos, 'estado' => 'PENDENTE']);
            $incidencia->eventos()->create([
                'id_autor' => $request->user()->getKey(),
                'tipo' => 'CREACION',
                'descripcion' => 'Creouse a incidencia.',
                'estado_novo' => 'PENDENTE',
                'data_evento' => $incidencia->data_creacion,
            ]);

            return $incidencia;
        });

        return redirect()->route('incidencias.show', $incidencia)->with('estado', 'A incidencia foi creada.');
    }

    public function show(Request $request, Incidencia $incidencia): View
    {
        abort_unless(Incidencia::visiblesPara($request->user())->whereKey($incidencia->getKey())->exists(), 403);

        $incidencia->load([
            'creador',
            'equipo.aula',
            'tecnicosAsignados.usuario',
            'eventos' => fn ($eventos) => $eventos->with('autor')->orderBy('data_evento')->orderBy('id_evento'),
        ]);

        $tecnicosDisponibles = $request->user()->rol === 'ADMIN'
            ? Usuario::where('rol', 'TECNICO')->where('activo', true)->has('tecnico')
                ->whereKeyNot($incidencia->tecnicosAsignados->modelKeys())->orderBy('apelidos')->orderBy('nome')->get()
            : collect();

        return view('incidencias.detalle', ['incidencia' => $incidencia, 'tecnicosDisponibles' => $tecnicosDisponibles]);
    }
}
