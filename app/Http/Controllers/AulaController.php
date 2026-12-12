<?php

namespace App\Http\Controllers;

use App\Models\Aula;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AulaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $validador = Validator::make($request->query(), ['busca' => ['nullable', 'string', 'max:100']]);

        if ($validador->fails()) {
            return redirect()->route('aulas.index')->withErrors($validador);
        }

        $podeXestionar = $request->user()->rol === 'ADMIN';
        $consulta = Aula::query()->orderBy('codigo');
        $busca = $validador->validated()['busca'] ?? null;

        if (! $podeXestionar) {
            $consulta->where('activo', true);
        }

        if ($busca !== null) {
            $termo = '%'.strtr($busca, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $consulta->where(function (Builder $aulas) use ($termo) {
                $aulas->whereRaw("codigo LIKE ? ESCAPE '!'", [$termo])
                    ->orWhereRaw("nome LIKE ? ESCAPE '!'", [$termo]);
            });
        }

        return view('aulas.index', ['aulas' => $consulta->get(), 'podeXestionar' => $podeXestionar, 'busca' => $busca]);
    }

    public function create(): View
    {
        return view('aulas.formulario', ['aula' => new Aula]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->gardar($request, new Aula);
    }

    public function edit(Aula $aula): View
    {
        return view('aulas.formulario', ['aula' => $aula]);
    }

    public function update(Request $request, Aula $aula): RedirectResponse
    {
        return $this->gardar($request, $aula);
    }

    public function actualizarActivo(Request $request, Aula $aula): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);

        $aula->update(['activo' => $request->boolean('activo')]);

        return redirect()->route('aulas.index')
            ->with('estado', $aula->activo ? 'A aula foi activada.' : 'A aula foi desactivada.');
    }

    public function destroy(Aula $aula): RedirectResponse
    {
        try {
            $aula->delete();
        } catch (QueryException $erro) {
            if (($erro->errorInfo[0] ?? null) !== '23000') {
                throw $erro;
            }

            return redirect()->route('aulas.index')
                ->withErrors(['eliminar' => 'Non se pode eliminar a aula porque ten equipamentos asociados.']);
        }

        return redirect()->route('aulas.index')->with('estado', 'A aula foi eliminada.');
    }

    private function gardar(Request $request, Aula $aula): RedirectResponse
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:30', Rule::unique('aulas', 'codigo')->ignore($aula)],
            'nome' => ['required', 'string', 'max:100'],
            'localizacion' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $aula->fill($datos)->save();
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['codigo' => 'Xa hai unha aula con ese código.']);
        }

        return redirect()->route('aulas.index')
            ->with('estado', $aula->wasRecentlyCreated ? 'A aula foi creada.' : 'A aula foi actualizada.');
    }
}
