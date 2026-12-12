<?php

namespace App\Http\Controllers;

use App\Models\AsignacionIncidencia;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $validador = Validator::make($request->query(), [
            'busca' => ['nullable', 'string', 'max:190'],
            'rol' => ['nullable', Rule::in(array_keys(Usuario::ROLES))],
            'activo' => ['nullable', 'boolean'],
        ]);

        if ($validador->fails()) {
            return redirect()->route('usuarios.index')->withErrors($validador);
        }

        $filtros = $validador->validated();
        $consulta = Usuario::query()->orderBy('apelidos')->orderBy('nome')->orderBy('id_usuario');
        $busca = $filtros['busca'] ?? null;

        if ($busca !== null) {
            $termo = '%'.strtr($busca, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $consulta->where(function (Builder $usuarios) use ($termo) {
                $usuarios->whereRaw("nome LIKE ? ESCAPE '!'", [$termo])
                    ->orWhereRaw("apelidos LIKE ? ESCAPE '!'", [$termo])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$termo]);
            });
        }

        if (isset($filtros['rol'])) {
            $consulta->where('rol', $filtros['rol']);
        }

        if (isset($filtros['activo'])) {
            $consulta->where('activo', (bool) $filtros['activo']);
        }

        return view('usuarios.index', [
            'usuarios' => $consulta->get(['id_usuario', 'nome', 'apelidos', 'email', 'rol', 'activo']),
            'filtros' => $filtros,
            'roles' => Usuario::ROLES,
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Usuario);
    }

    public function store(Request $request): RedirectResponse
    {
        $usuario = new Usuario;
        $datos = $this->validar($request, $usuario);

        DB::transaction(fn () => $this->gardar($usuario, $datos));

        return redirect()->route('usuarios.index')->with('estado', 'A conta foi creada.');
    }

    public function edit(Usuario $usuario): View
    {
        return $this->formulario($usuario->load('tecnico'));
    }

    public function update(Request $request, Usuario $usuario): RedirectResponse
    {
        $this->actualizar($request, $usuario, $this->validar($request, $usuario));

        return redirect()->route('usuarios.index')->with('estado', 'A conta foi actualizada.');
    }

    public function actualizarActivo(Request $request, Usuario $usuario): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);
        $activo = $request->boolean('activo');

        $this->actualizar($request, $usuario, ['activo' => $activo]);

        return redirect()->route('usuarios.index')
            ->with('estado', $activo ? 'A conta foi activada.' : 'A conta foi desactivada.');
    }

    private function formulario(Usuario $usuario): View
    {
        return view('usuarios.formulario', ['usuario' => $usuario, 'roles' => Usuario::ROLES]);
    }

    private function validar(Request $request, Usuario $usuario): array
    {
        $contrasinalOpcional = $usuario->exists && $request->input('password') === null;

        return $request->validate([
            'nome' => ['required', 'string', 'max:80'],
            'apelidos' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('usuarios', 'email')->ignore($usuario)],
            'rol' => ['required', Rule::in(array_keys(Usuario::ROLES))],
            'password' => ['bail', $contrasinalOpcional ? 'nullable' : 'required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/'],
            'especialidade' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function actualizar(Request $request, Usuario $usuario, array $datos): void
    {
        $idAdmin = $request->user()->getKey();
        $idUsuario = $usuario->getKey();

        DB::transaction(function () use ($idAdmin, $idUsuario, $datos) {
            // O administrador que fai o cambio debe seguir activo e conservar o seu rol.
            // Bloqueamos as dúas contas na mesma orde, incluso se dous administradores se editan entre si.
            $contas = Usuario::whereKey([$idAdmin, $idUsuario])->orderBy('id_usuario')->lockForUpdate()->get();
            $admin = $contas->find($idAdmin);
            abort_unless($admin?->activo && $admin->rol === 'ADMIN', 403);

            $usuario = $contas->findOrFail($idUsuario);
            $rol = $datos['rol'] ?? $usuario->rol;
            $activo = $datos['activo'] ?? $usuario->activo;

            if ($admin->is($usuario) && $rol !== 'ADMIN') {
                throw ValidationException::withMessages(['rol' => 'Non podes cambiar o teu propio rol de administrador.']);
            }

            if ($admin->is($usuario) && ! $activo) {
                throw ValidationException::withMessages(['activo' => 'Non podes desactivar a túa propia conta de administrador.']);
            }

            $retiraRolTecnico = $usuario->rol === 'TECNICO' && $rol !== 'TECNICO';
            $desactivaConta = $usuario->activo && ! $activo;

            if (($retiraRolTecnico || $desactivaConta) && AsignacionIncidencia::where('id_tecnico', $idUsuario)->whereNull('data_fin')->exists()) {
                throw ValidationException::withMessages([
                    $retiraRolTecnico ? 'rol' : 'activo' => 'Non se pode retirar o rol técnico nin desactivar a conta mentres teña asignacións activas.',
                ]);
            }

            $this->gardar($usuario, $datos);
        });
    }

    private function gardar(Usuario $usuario, array $datos): void
    {
        $campos = Arr::except($datos, ['password', 'especialidade']);

        if (isset($datos['password'])) {
            $campos['contrasinal_hash'] = Hash::make($datos['password']);
        }

        try {
            $usuario->fill($campos)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.custom.email.unique')]);
        }

        if (($datos['rol'] ?? null) === 'TECNICO') {
            $usuario->tecnico()->updateOrCreate([], Arr::only($datos, ['especialidade']));
        }
    }
}
