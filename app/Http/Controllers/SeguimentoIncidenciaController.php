<?php

namespace App\Http\Controllers;

use App\Models\Incidencia;
use App\Models\Tecnico;
use App\Models\Usuario;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeguimentoIncidenciaController extends Controller
{
    public function asignar(Request $request, Incidencia $incidencia): RedirectResponse
    {
        $datos = $request->validate([
            'tecnicos' => ['required', 'array', 'list'],
            'tecnicos.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $idsTecnicos = array_map('intval', $datos['tecnicos']);

        return $this->modificar($request, $incidencia, ['ADMIN'], function (Incidencia $incidencia, Usuario $autor, Collection $contas) use ($idsTecnicos) {
            $tecnicos = $contas->only($idsTecnicos)->load('tecnico')
                ->filter(fn (Usuario $usuario) => $usuario->activo && $usuario->rol === 'TECNICO' && $usuario->tecnico);

            if ($tecnicos->count() !== count($idsTecnicos)) {
                throw ValidationException::withMessages(['tecnicos' => 'Escolle contas activas con rol e perfil técnico.']);
            }

            if ($incidencia->tecnicosAsignados()->whereKey($idsTecnicos)->exists()) {
                throw ValidationException::withMessages(['tecnicos' => 'Algún dos técnicos xa está asignado a esta incidencia.']);
            }

            $incidencia->touch();

            foreach ($tecnicos as $tecnico) {
                $incidencia->asignacions()->create([
                    'id_tecnico' => $tecnico->id_usuario,
                    'id_asignador' => $autor->id_usuario,
                    'data_asignacion' => $incidencia->data_actualizacion,
                ]);
                $this->rexistrarEvento($incidencia, $autor, [
                    'tipo' => 'ASIGNACION',
                    'descripcion' => "Asignouse a {$tecnico->nome} {$tecnico->apelidos} (usuario #{$tecnico->id_usuario}).",
                ]);
            }

            return count($idsTecnicos) === 1 ? 'Asignouse o técnico.' : 'Asignáronse os técnicos.';
        }, $idsTecnicos);
    }

    public function retirar(Request $request, Incidencia $incidencia, Tecnico $tecnico): RedirectResponse
    {
        $idTecnico = $tecnico->getKey();

        return $this->modificar($request, $incidencia, ['ADMIN'], function (Incidencia $incidencia, Usuario $autor, Collection $contas) use ($idTecnico) {
            $usuario = $contas->findOrFail($idTecnico);
            $agora = now();
            $pechadas = $incidencia->asignacions()->where('id_tecnico', $idTecnico)
                ->whereNull('data_fin')->update(['data_fin' => $agora]);

            if ($pechadas === 0) {
                throw ValidationException::withMessages(['tecnicos' => 'Este técnico non ten unha asignación activa nesta incidencia.']);
            }

            $incidencia->update(['data_actualizacion' => $agora]);
            $this->rexistrarEvento($incidencia, $autor, [
                'tipo' => 'DESASIGNACION',
                'descripcion' => "Retirouse a asignación de {$usuario->nome} {$usuario->apelidos} (usuario #{$usuario->id_usuario}).",
            ]);

            return 'Retirouse a asignación.';
        }, [$idTecnico]);
    }

    public function cambiarEstado(Request $request, Incidencia $incidencia): RedirectResponse
    {
        return $this->modificar($request, $incidencia, ['ADMIN', 'TECNICO'], function (Incidencia $incidencia, Usuario $autor) use ($request) {
            $datos = $request->validate(['estado' => ['required', Rule::in(array_keys(Incidencia::ESTADOS))]]);
            $novo = $datos['estado'];
            $anterior = $incidencia->estado;

            if ($anterior === $novo) {
                return 'O estado non cambiou.';
            }

            $agora = now();
            $incidencia->update([
                'estado' => $novo,
                'data_actualizacion' => $agora,
                'data_resolucion' => $novo === 'RESOLTA' ? $agora : null,
            ]);

            $estadoAnterior = Incidencia::ESTADOS[$anterior] ?? $anterior;
            $estadoNovo = Incidencia::ESTADOS[$novo];
            $this->rexistrarEvento($incidencia, $autor, [
                'tipo' => 'CAMBIO_ESTADO',
                'descripcion' => "Cambiouse o estado de «{$estadoAnterior}» a «{$estadoNovo}».",
                'estado_anterior' => $anterior,
                'estado_novo' => $novo,
            ]);

            return 'Actualizouse o estado.';
        });
    }

    public function observar(Request $request, Incidencia $incidencia): RedirectResponse
    {
        return $this->modificar($request, $incidencia, array_keys(Usuario::ROLES), function (Incidencia $incidencia, Usuario $autor) use ($request) {
            $datos = $request->validate([
                'observacion' => ['bail', 'required', 'string', function (string $campo, string $texto, Closure $erro): void {
                    if (strlen($texto) > 65535) {
                        $erro('A observación non pode ocupar máis de 65 535 bytes.');
                    }
                }],
            ]);

            $incidencia->touch();
            $this->rexistrarEvento($incidencia, $autor, ['tipo' => 'OBSERVACION', 'descripcion' => $datos['observacion']]);

            return 'Engadiuse a observación.';
        });
    }

    private function modificar(Request $request, Incidencia $incidencia, array $roles, Closure $accion, array $idsTecnicos = []): RedirectResponse
    {
        $idAutor = $request->user()->getKey();

        $mensaxe = DB::transaction(function () use ($incidencia, $roles, $accion, $idsTecnicos, $idAutor) {
            // Primeiro bloqueamos a incidencia; os cambios nela compróbanse e gárdanse de un en un.
            $incidencia = Incidencia::lockForUpdate()->findOrFail($incidencia->getKey());
            // A xestión de usuarios usa a mesma orde de bloqueo para os cambios de rol ou actividade.
            $contas = Usuario::whereKey([$idAutor, ...$idsTecnicos])->orderBy('id_usuario')->lockForUpdate()->get();
            $autor = $contas->find($idAutor);

            abort_unless($autor?->activo && in_array($autor->rol, $roles, true)
                && Incidencia::visiblesPara($autor)->whereKey($incidencia->getKey())->exists(), 403);

            return $accion($incidencia, $autor, $contas);
        }, 3);

        return redirect()->route('incidencias.show', $incidencia)->with('estado', $mensaxe);
    }

    private function rexistrarEvento(Incidencia $incidencia, Usuario $autor, array $datos): void
    {
        $incidencia->eventos()->create([
            ...$datos,
            'id_autor' => $autor->id_usuario,
            'data_evento' => $incidencia->data_actualizacion,
        ]);
    }
}
