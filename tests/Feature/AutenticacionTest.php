<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_rexistro_crea_un_solicitante_activo_co_contrasinal_gardado_como_hash(): void
    {
        $contrasinal = Str::random(16);

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');
        $this->get(route('rexistro'))->assertOk()->assertSee('Crear unha conta')->assertDontSee('name="rol"', false);

        $this->post(route('rexistro.gardar'), [
            'nome' => 'Ana',
            'apelidos' => 'Varela',
            'email' => 'ana@example.test',
            'password' => $contrasinal,
            'password_confirmation' => $contrasinal,
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $usuario = Usuario::sole();
        $this->assertSame('SOLICITANTE', $usuario->rol);
        $this->assertTrue($usuario->activo);
        $this->assertTrue(Hash::check($contrasinal, $usuario->contrasinal_hash));
        $this->assertGuest();
    }

    #[TestWith(['ADMIN'])]
    #[TestWith(['TECNICO'])]
    public function test_o_rexistro_publico_ignora_o_rol_e_o_estado_enviados(string $rol): void
    {
        $contrasinal = Str::random(16);

        $this->post(route('rexistro.gardar'), [
            'nome' => 'Ana',
            'apelidos' => 'Varela',
            'email' => 'ana@example.test',
            'password' => $contrasinal,
            'password_confirmation' => $contrasinal,
            'rol' => $rol,
            'activo' => false,
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuarios', [
            'email' => 'ana@example.test',
            'rol' => 'SOLICITANTE',
            'activo' => true,
        ]);
    }

    public function test_o_rexistro_valida_os_limites_o_correo_unico_e_a_confirmacion(): void
    {
        $usuario = Usuario::factory()->create();

        $this->from(route('rexistro'))->post(route('rexistro.gardar'), [
            'nome' => str_repeat('a', 81),
            'apelidos' => str_repeat('a', 121),
            'email' => $usuario->email,
            'password' => 'curto',
            'password_confirmation' => 'curto',
        ])->assertRedirect(route('rexistro'))->assertSessionHasErrors(['nome', 'apelidos', 'email', 'password']);

        $this->from(route('rexistro'))->post(route('rexistro.gardar'), [
            'nome' => 'Ana',
            'apelidos' => 'Varela',
            'email' => 'ana@example.test',
            'password' => Str::random(16),
            'password_confirmation' => Str::random(16),
        ])->assertRedirect(route('rexistro'))->assertSessionHasErrors('password');

        $this->assertDatabaseCount('usuarios', 1);
    }

    public function test_un_usuario_activo_pode_entrar_e_a_sesion_rexerase(): void
    {
        $contrasinal = Str::random(16);
        $usuario = Usuario::factory()->create(['contrasinal_hash' => $contrasinal]);
        $this->withSession(['_token' => Str::random(40)]);
        $idSesion = session()->getId();

        $this->post(route('acceso.entrar'), [
            'email' => $usuario->email,
            'password' => $contrasinal,
        ])->assertRedirect(route('panel'));

        $this->assertAuthenticatedAs($usuario);
        $this->assertNotSame($idSesion, session()->getId());
        $this->get('/')->assertRedirect(route('panel'));
        $this->get(route('login'))->assertRedirect(route('panel'));
        $this->get(route('panel'))->assertRedirect(route('panel.solicitante'));
        $this->get(route('panel.solicitante'))->assertOk()->assertSee($usuario->nome)->assertSee('Solicitante');
    }

    public function test_un_contrasinal_incorrecto_non_permite_entrar_e_limita_os_intentos(): void
    {
        $contrasinal = Str::random(16);
        $usuario = Usuario::factory()->create(['contrasinal_hash' => $contrasinal]);

        for ($intento = 0; $intento < 5; $intento++) {
            $this->from(route('login'))->post(route('acceso.entrar'), [
                'email' => $usuario->email,
                'password' => Str::random(16),
            ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        }

        $this->from(route('login'))->post(route('acceso.entrar'), [
            'email' => $usuario->email,
            'password' => $contrasinal,
        ])->assertSessionHasErrors('email');
        $this->assertStringContainsString('demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post(route('acceso.entrar'), [
            'email' => $usuario->email,
            'password' => $contrasinal,
        ])->assertRedirect(route('panel'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_unha_conta_desactivada_non_pode_entrar_nin_acceder_coa_sesion_aberta(): void
    {
        $contrasinal = Str::random(16);
        $usuario = Usuario::factory()->create(['contrasinal_hash' => $contrasinal]);

        $this->post(route('acceso.entrar'), [
            'email' => $usuario->email,
            'password' => $contrasinal,
        ])->assertRedirect(route('panel'));

        $usuario->update(['activo' => false]);
        $this->app['auth']->forgetGuards();

        $this->get(route('panel.solicitante'))->assertForbidden()->assertSee('A túa conta está desactivada.');
        $this->post(route('sair'))->assertRedirect(route('login'));

        $this->from(route('login'))->post(route('acceso.entrar'), [
            'email' => $usuario->email,
            'password' => $contrasinal,
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pechar_sesion_invalida_a_sesion_e_rexera_o_token(): void
    {
        $token = Str::random(40);
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario)->withSession(['_token' => $token, 'dato_de_proba' => true]);
        $idSesion = session()->getId();

        $this->post(route('sair'))->assertRedirect(route('login'))->assertSessionMissing('dato_de_proba');

        $this->assertGuest();
        $this->assertNotSame($idSesion, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->get(route('panel'))->assertRedirect(route('login'));
    }

    public function test_as_rutas_privadas_esixen_iniciar_sesion(): void
    {
        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->get(route('panel.admin'))->assertRedirect(route('login'));
        $this->post(route('sair'))->assertRedirect(route('login'));
    }

    public function test_unha_sesion_anterior_non_da_acceso_despois_de_cambiar_o_contrasinal(): void
    {
        $contrasinal = Str::random(16);
        $usuario = Usuario::factory()->create(['contrasinal_hash' => $contrasinal]);
        $this->post(route('acceso.entrar'), [
            'email' => $usuario->email,
            'password' => $contrasinal,
        ])->assertRedirect(route('panel'));
        $this->get(route('panel.solicitante'))->assertOk();

        $usuario->update(['contrasinal_hash' => Str::random(16)]);
        $this->app['auth']->forgetGuards();

        $this->get(route('panel.solicitante'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    #[DataProvider('paineis')]
    public function test_cada_rol_so_pode_acceder_ao_seu_panel(string $rol, string $panel): void
    {
        $this->actingAs(Usuario::factory()->create(['rol' => $rol])->refresh());

        $this->get(route('panel'))->assertRedirect(route($panel));

        foreach (['panel.solicitante', 'panel.tecnico', 'panel.admin'] as $ruta) {
            $this->get(route($ruta))->assertStatus($ruta === $panel ? 200 : 403);
        }
    }

    public static function paineis(): array
    {
        return [
            'solicitante' => ['SOLICITANTE', 'panel.solicitante'],
            'tecnico' => ['TECNICO', 'panel.tecnico'],
            'administrador' => ['ADMIN', 'panel.admin'],
        ];
    }

    public function test_o_comando_crea_un_administrador_activo_e_rexeita_un_correo_duplicado(): void
    {
        $contrasinal = Str::random(16);

        $this->artisan('aulafix:crear-admin')
            ->expectsQuestion('Nome', 'Ana')
            ->expectsQuestion('Apelidos', 'Varela')
            ->expectsQuestion('Enderezo electrónico', 'ana@example.test')
            ->expectsQuestion('Contrasinal', $contrasinal)
            ->expectsQuestion('Repite o contrasinal', $contrasinal)
            ->assertSuccessful();

        $usuario = Usuario::sole();
        $this->assertSame('ADMIN', $usuario->rol);
        $this->assertTrue($usuario->activo);
        $this->assertTrue(Hash::check($contrasinal, $usuario->contrasinal_hash));

        $this->artisan('aulafix:crear-admin')
            ->expectsQuestion('Nome', 'Ana')
            ->expectsQuestion('Apelidos', 'Varela')
            ->expectsQuestion('Enderezo electrónico', 'ana@example.test')
            ->expectsQuestion('Contrasinal', $contrasinal)
            ->expectsQuestion('Repite o contrasinal', $contrasinal)
            ->expectsOutput('Xa hai unha conta con ese enderezo electrónico.')
            ->assertFailed();

        $this->assertDatabaseCount('usuarios', 1);
    }
}
