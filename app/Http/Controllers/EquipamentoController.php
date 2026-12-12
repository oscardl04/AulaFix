<?php

namespace App\Http\Controllers;

use App\Models\Aula;
use App\Models\Equipamento;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipamentoController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $validador = Validator::make($request->query(), [
            'codigo_inventario' => ['nullable', 'string', 'max:40'],
            'tipo' => ['nullable', Rule::in(array_keys(Equipamento::TIPOS))],
            'id_aula' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', Rule::in(array_keys(Equipamento::ESTADOS))],
        ]);

        if ($validador->fails()) {
            return redirect()->route('equipamentos.index')->withErrors($validador);
        }

        $filtros = $validador->validated();
        $podeXestionar = $request->user()->rol === 'ADMIN';
        $equipamentos = Equipamento::with('aula')->orderBy('codigo_inventario');
        $aulas = Aula::query()->orderBy('codigo');

        if (! $podeXestionar) {
            $equipamentos->disponibles();
            $aulas->where('activo', true);
        }

        $codigo = $filtros['codigo_inventario'] ?? null;

        if ($codigo !== null) {
            $codigo = strtr($codigo, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $equipamentos->whereRaw("codigo_inventario LIKE ? ESCAPE '!'", ["%{$codigo}%"]);
        }

        foreach (['tipo', 'id_aula', 'estado'] as $campo) {
            if (isset($filtros[$campo])) {
                $equipamentos->where($campo, $filtros[$campo]);
            }
        }

        return view('equipamentos.index', [
            'equipamentos' => $equipamentos->get(),
            'aulas' => $aulas->get(),
            'filtros' => $filtros,
            'podeXestionar' => $podeXestionar,
            'tipos' => Equipamento::TIPOS,
            'estados' => Equipamento::ESTADOS,
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Equipamento);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->gardar($request, new Equipamento);
    }

    public function edit(Equipamento $equipamento): View
    {
        return $this->formulario($equipamento);
    }

    public function update(Request $request, Equipamento $equipamento): RedirectResponse
    {
        return $this->gardar($request, $equipamento);
    }

    public function actualizarActivo(Request $request, Equipamento $equipamento): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);

        $equipamento->update(['activo' => $request->boolean('activo')]);

        return redirect()->route('equipamentos.index')
            ->with('estado', $equipamento->activo ? 'O equipamento foi activado.' : 'O equipamento foi desactivado.');
    }

    public function destroy(Equipamento $equipamento): RedirectResponse
    {
        try {
            $equipamento->delete();
        } catch (QueryException $erro) {
            if (($erro->errorInfo[0] ?? null) !== '23000') {
                throw $erro;
            }

            return redirect()->route('equipamentos.index')
                ->withErrors(['eliminar' => 'Non se pode eliminar o equipamento porque ten incidencias asociadas.']);
        }

        return redirect()->route('equipamentos.index')->with('estado', 'O equipamento foi eliminado.');
    }

    private function formulario(Equipamento $equipamento): View
    {
        return view('equipamentos.formulario', [
            'equipamento' => $equipamento,
            'aulas' => Aula::orderBy('codigo')->get(),
            'tipos' => Equipamento::TIPOS,
            'estados' => Equipamento::ESTADOS,
        ]);
    }

    private function gardar(Request $request, Equipamento $equipamento): RedirectResponse
    {
        $datos = $request->validate([
            'codigo_inventario' => ['required', 'string', 'max:40', Rule::unique('equipamentos', 'codigo_inventario')->ignore($equipamento)],
            'tipo' => ['required', Rule::in(array_keys(Equipamento::TIPOS))],
            'marca' => ['nullable', 'string', 'max:80'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'numero_serie' => ['nullable', 'string', 'max:100', Rule::unique('equipamentos', 'numero_serie')->ignore($equipamento)],
            'estado' => ['required', Rule::in(array_keys(Equipamento::ESTADOS))],
            'id_aula' => ['bail', 'required', 'integer', Rule::exists('aulas', 'id_aula')],
        ]);

        try {
            $equipamento->fill($datos)->save();
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['equipamento' => 'Xa existe un equipamento con ese código de inventario ou número de serie.']);
        } catch (QueryException $erro) {
            if (($erro->errorInfo[0] ?? null) !== '23000') {
                throw $erro;
            }

            return back()->withInput()->withErrors(['id_aula' => 'A aula seleccionada xa non existe.']);
        }

        return redirect()->route('equipamentos.index')
            ->with('estado', $equipamento->wasRecentlyCreated ? 'O equipamento foi creado.' : 'O equipamento foi actualizado.');
    }
}
