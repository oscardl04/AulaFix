<?php

namespace Tests\Feature;

use App\Models\AsignacionIncidencia;
use App\Models\Aula;
use App\Models\Tecnico;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_administrador_pode_crear_e_editar_unha_conta_sen_expor_o_hash(): void
    {
        $this->entrar();
        $this->get(route('panel.admin'))->assertOk()->assertSee('Xestionar usuarios');
        $this->get(route('usuarios.create'))->assertOk()->assertSee('Nova conta');
        $contrasinal = Str::random(16);
        $datos = $this->datos(['password' => $contrasinal]);

        $this->post(route('usuarios.store'), [...$datos, 'contrasinal_hash' => 'valor alleo', 'activo' => false])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();

        $usuario = Usuario::where('email', $datos['email'])->sole();
        $hash = $usuario->contrasinal_hash;
        $this->assertTrue($usuario->activo);
        $this->assertSame('SOLICITANTE', $usuario->rol);
        $this->assertNotSame($contrasinal, $hash);
        $this->assertTrue(Hash::check($contrasinal, $hash));
        $this->get(route('usuarios.index'))->assertOk()->assertSee($datos['email'])->assertDontSee($hash);
        $this->get(route('usuarios.edit', $usuario))->assertOk()->assertSee($datos['email'])->assertDontSee($hash);

        $this->put(route('usuarios.update', $usuario), [...$datos, 'nome' => 'Ana María', 'password' => ''])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertSame('Ana María', $usuario->refresh()->nome);
        $this->assertSame($hash, $usuario->contrasinal_hash);

        $novoContrasinal = Str::random(16);
        $this->put(route('usuarios.update', $usuario), [...$datos, 'password' => $novoContrasinal])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($novoContrasinal, $usuario->refresh()->contrasinal_hash));
        $this->assertFalse(Hash::check($contrasinal, $usuario->contrasinal_hash));
    }

    public function test_validanse_os_datos_o_contrasinal_e_os_correos_unicos(): void
    {
        $admin = $this->entrar();
        $usuario = Usuario::factory()->create();

        $this->from(route('usuarios.create'))->post(route('usuarios.store'), [
            'nome' => str_repeat('a', 81),
            'apelidos' => str_repeat('a', 121),
            'email' => $admin->email,
            'rol' => 'OUTRO',
            'especialidade' => str_repeat('a', 101),
        ])->assertRedirect(route('usuarios.create'))
            ->assertSessionHasErrors(['nome', 'apelidos', 'email', 'rol', 'password', 'especialidade']);

        $this->put(route('usuarios.update', $usuario), $this->datos(['email' => $admin->email, 'password' => 'curto']))
            ->assertSessionHasErrors(['email', 'password']);
        $this->put(route('usuarios.update', $usuario), $this->datos(['password' => str_repeat(' ', 8)]))
            ->assertSessionHasErrors('password');
        $this->post(route('usuarios.store'), $this->datos(['email' => 'invalido', 'password' => str_repeat('á', 37)]))
            ->assertSessionHasErrors(['email', 'password']);
        $this->patch(route('usuarios.activo', $usuario), ['activo' => 'non'])->assertSessionHasErrors('activo');

        $this->assertDatabaseCount('usuarios', 2);
    }

    public function test_crea_e_modifica_a_especialidade_dun_perfil_tecnico(): void
    {
        $this->entrar();
        $datos = $this->datos(['rol' => 'TECNICO', 'especialidade' => 'Redes']);
        $this->post(route('usuarios.store'), $datos)->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $usuario = Usuario::where('email', $datos['email'])->sole();
        $this->assertSame('TECNICO', $usuario->rol);
        $this->assertSame('Redes', $usuario->tecnico->especialidade);
        $this->get(route('usuarios.edit', $usuario))->assertOk()->assertSee('Redes');

        $this->put(route('usuarios.update', $usuario), [
            ...$datos, 'especialidade' => 'Equipos', 'password' => '',
        ])->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertSame('Equipos', $usuario->refresh()->tecnico->especialidade);

        $this->put(route('usuarios.update', $usuario), [
            ...$datos, 'especialidade' => '', 'password' => '',
        ])->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertNull($usuario->refresh()->tecnico->especialidade);
        $this->assertDatabaseCount('tecnicos', 1);
    }

    public function test_pode_activar_e_desactivar_unha_conta_e_non_hai_ruta_para_eliminala(): void
    {
        $this->entrar();
        $usuario = Usuario::factory()->create();

        $this->patch(route('usuarios.activo', $usuario), ['activo' => '0'])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertFalse($usuario->refresh()->activo);

        $this->patch(route('usuarios.activo', $usuario), ['activo' => '1'])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertTrue($usuario->refresh()->activo);
        $this->delete(route('usuarios.update', $usuario))->assertStatus(405);
        $this->assertModelExists($usuario);
    }

    public function test_un_administrador_pode_editar_os_seus_datos_pero_non_o_seu_rol_ou_actividade(): void
    {
        $admin = $this->entrar();
        $datos = $this->datos(['email' => $admin->email, 'rol' => 'ADMIN', 'password' => '']);

        $this->put(route('usuarios.update', $admin), $datos)->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertSame($datos['nome'], $admin->refresh()->nome);
        $this->put(route('usuarios.update', $admin), [...$datos, 'rol' => 'TECNICO'])->assertSessionHasErrors('rol');
        $this->patch(route('usuarios.activo', $admin), ['activo' => '0'])->assertSessionHasErrors('activo');

        $this->assertSame('ADMIN', $admin->refresh()->rol);
        $this->assertTrue($admin->activo);
        $this->assertNull($admin->tecnico);
        $this->assertSame(1, Usuario::where('rol', 'ADMIN')->where('activo', true)->count());
    }

    public function test_pode_desactivar_outro_admin_pero_o_admin_desactivado_non_pode_facer_o_mesmo(): void
    {
        $admin = $this->entrar();
        $outro = Usuario::factory()->create(['rol' => 'ADMIN', 'activo' => true]);
        $this->patch(route('usuarios.activo', $outro), ['activo' => '0'])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();

        $this->flushSession()->actingAs($outro->refresh());
        $this->patch(route('usuarios.activo', $admin), ['activo' => '0'])->assertForbidden();
        $this->assertTrue($admin->refresh()->activo);
        $this->assertSame(1, Usuario::where('rol', 'ADMIN')->where('activo', true)->count());
    }

    public function test_protexe_as_asignacions_abertas_e_conserva_o_historial_ao_cambiar_de_rol(): void
    {
        $admin = $this->entrar();
        $usuario = Usuario::factory()->create();
        $datos = $this->datos(['email' => $usuario->email, 'password' => '', 'rol' => 'TECNICO', 'especialidade' => 'Redes']);
        $this->put(route('usuarios.update', $usuario), $datos)->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $tecnico = $usuario->refresh()->tecnico;
        $asignacion = $this->asignacion($tecnico, $admin);

        $this->put(route('usuarios.update', $usuario), [...$datos, 'rol' => 'SOLICITANTE'])->assertSessionHasErrors('rol');
        $this->patch(route('usuarios.activo', $usuario), ['activo' => '0'])->assertSessionHasErrors('activo');
        $this->assertSame('TECNICO', $usuario->refresh()->rol);
        $this->assertTrue($usuario->activo);

        $asignacion->update(['data_fin' => now()]);
        $this->put(route('usuarios.update', $usuario), [...$datos, 'rol' => 'SOLICITANTE', 'especialidade' => ''])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertSame('SOLICITANTE', $usuario->refresh()->rol);
        $this->assertSame('Redes', $usuario->tecnico->especialidade);
        $this->patch(route('usuarios.activo', $usuario), ['activo' => '0'])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertFalse($usuario->refresh()->activo);

        unset($datos['especialidade']);
        $this->put(route('usuarios.update', $usuario), $datos)
            ->assertRedirect(route('usuarios.index'))->assertSessionHasNoErrors();
        $this->assertTrue($usuario->refresh()->tecnico->is($tecnico));
        $this->assertSame('Redes', $usuario->tecnico->especialidade);
        $this->assertNotNull($asignacion->refresh()->data_fin);
        $this->assertTrue($asignacion->tecnico->is($tecnico));
        $this->assertDatabaseCount('tecnicos', 1);
    }

    public function test_se_falla_o_perfil_non_se_garda_o_cambio_de_rol(): void
    {
        $this->entrar();
        $usuario = Usuario::factory()->create();
        Event::listen('eloquent.creating: '.Tecnico::class, function () {
            throw ValidationException::withMessages(['especialidade' => 'Erro de proba.']);
        });

        $this->put(route('usuarios.update', $usuario), $this->datos(['rol' => 'TECNICO']))
            ->assertSessionHasErrors('especialidade');

        $this->assertSame('SOLICITANTE', $usuario->refresh()->rol);
        $this->assertNotSame('ana@example.test', $usuario->email);
        $this->assertDatabaseCount('tecnicos', 0);
    }

    public function test_busca_por_nome_apelidos_ou_correo_e_combina_filtros(): void
    {
        $this->entrar();
        Usuario::factory()->create(['nome' => 'Fina', 'apelidos' => 'Costa', 'email' => 'primeira@example.test', 'rol' => 'TECNICO', 'activo' => false]);
        Usuario::factory()->create(['nome' => 'Fina', 'apelidos' => 'Lago', 'email' => 'segunda@example.test', 'rol' => 'TECNICO', 'activo' => true]);
        Usuario::factory()->create(['nome' => 'Fina', 'apelidos' => 'Varela', 'email' => 'terceira@example.test', 'rol' => 'SOLICITANTE', 'activo' => false]);

        $this->get(route('usuarios.index', ['busca' => 'Fina']))->assertOk()->assertSee('primeira@example.test')->assertSee('segunda@example.test');
        $this->get(route('usuarios.index', ['busca' => 'Costa']))->assertOk()->assertSee('primeira@example.test')->assertDontSee('segunda@example.test');
        $this->get(route('usuarios.index', ['busca' => 'segunda@']))->assertOk()->assertSee('segunda@example.test')->assertDontSee('primeira@example.test');
        $this->get(route('usuarios.index', ['busca' => 'Fina', 'rol' => 'TECNICO', 'activo' => '0']))
            ->assertOk()->assertSee('primeira@example.test')->assertDontSee('segunda@example.test')->assertDontSee('terceira@example.test');
        $this->get(route('usuarios.index', ['rol' => 'TECNICO', 'activo' => '1']))
            ->assertOk()->assertSee('segunda@example.test')->assertDontSee('primeira@example.test');
        $this->get(route('usuarios.index', ['rol' => 'OUTRO', 'activo' => 'foo']))
            ->assertRedirect(route('usuarios.index'))->assertSessionHasErrors(['rol', 'activo']);
    }

    #[TestWith(['SOLICITANTE'])]
    #[TestWith(['TECNICO'])]
    public function test_a_xestion_de_usuarios_e_exclusiva_da_administracion(string $rol): void
    {
        $this->get(route('usuarios.index'))->assertRedirect(route('login'));
        $usuario = $this->entrar($rol);
        $this->get(route('panel.'.strtolower($rol)))->assertDontSee('Xestionar usuarios');
        $this->get(route('usuarios.index'))->assertForbidden();
        $this->get(route('usuarios.create'))->assertForbidden();
        $this->post(route('usuarios.store'), $this->datos())->assertForbidden();
        $this->get(route('usuarios.edit', $usuario))->assertForbidden();
        $this->put(route('usuarios.update', $usuario), $this->datos(['rol' => 'ADMIN']))->assertForbidden();
        $this->patch(route('usuarios.activo', $usuario), ['activo' => '0'])->assertForbidden();
        $this->assertSame($rol, $usuario->refresh()->rol);
        $this->assertTrue($usuario->activo);
    }

    private function entrar(string $rol = 'ADMIN'): Usuario
    {
        $usuario = Usuario::factory()->create(['rol' => $rol, 'activo' => true]);
        $this->actingAs($usuario);

        return $usuario;
    }

    private function datos(array $cambios = []): array
    {
        return [
            'nome' => 'Ana',
            'apelidos' => 'Varela',
            'email' => 'ana@example.test',
            'rol' => 'SOLICITANTE',
            'password' => Str::random(16),
            ...$cambios,
        ];
    }

    private function asignacion(Tecnico $tecnico, Usuario $admin): AsignacionIncidencia
    {
        $aula = Aula::create(['codigo' => 'A01', 'nome' => 'Redes']);
        $equipamento = $aula->equipamentos()->create([
            'codigo_inventario' => 'EQ-01',
            'tipo' => 'ORDENADOR',
            'estado' => 'AVERIADO',
        ]);
        $incidencia = $equipamento->incidencias()->create([
            'titulo' => 'O equipamento non funciona',
            'descripcion' => 'Hai que revisar a conexión.',
            'prioridade' => 'MEDIA',
            'id_creador' => $admin->id_usuario,
        ]);

        return $tecnico->asignacions()->create([
            'id_incidencia' => $incidencia->id_incidencia,
            'id_asignador' => $admin->id_usuario,
        ]);
    }
}
