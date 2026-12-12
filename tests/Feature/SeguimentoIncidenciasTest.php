<?php

namespace Tests\Feature;

use App\Models\AsignacionIncidencia;
use App\Models\Aula;
use App\Models\EventoIncidencia;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SeguimentoIncidenciasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_administrador_pode_asignar_un_ou_varios_tecnicos_e_deixa_constancia(): void
    {
        $admin = $this->usuario('ADMIN');
        $incidencia = $this->incidencia();
        $primeiro = $this->usuario('TECNICO');
        $segundo = $this->usuario('TECNICO');
        $terceiro = $this->usuario('TECNICO');
        $desactivado = $this->usuario('TECNICO', false);
        $this->actingAs($admin);

        $this->get(route('incidencias.show', $incidencia))->assertOk()->assertSee('Asignar técnicos')
            ->assertSee($primeiro->email)->assertDontSee($desactivado->email);
        $this->travel(1)->minutes();
        $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$primeiro->id_usuario]])
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$segundo->id_usuario, $terceiro->id_usuario]])
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();

        $this->assertSame(3, $incidencia->tecnicosAsignados()->count());
        $this->assertSame(now()->toDateTimeString(), $incidencia->refresh()->data_actualizacion->toDateTimeString());
        $this->assertDatabaseHas('incidencia_tecnico', [
            'id_incidencia' => $incidencia->id_incidencia, 'id_tecnico' => $primeiro->id_usuario,
            'id_asignador' => $admin->id_usuario, 'data_fin' => null,
        ]);
        $eventos = $incidencia->eventos()->orderBy('id_evento')->get();
        $this->assertCount(3, $eventos);
        foreach ([$primeiro, $segundo, $terceiro] as $i => $tecnico) {
            $evento = $eventos[$i];
            $this->assertSame('ASIGNACION', $evento->tipo);
            $this->assertSame($admin->id_usuario, $evento->id_autor);
            $this->assertStringContainsString($tecnico->nome.' '.$tecnico->apelidos, $evento->descripcion);
            $this->assertStringContainsString('#'.$tecnico->id_usuario, $evento->descripcion);
            $this->assertSame(now()->toDateTimeString(), $evento->data_evento->toDateTimeString());
        }
        $this->get(route('incidencias.show', $incidencia))->assertOk()->assertSee('Retirar')->assertDontSee($primeiro->email);
    }

    public function test_rexeita_asignacions_duplicadas_e_non_garda_parcialmente_un_grupo(): void
    {
        $admin = $this->usuario('ADMIN');
        $incidencia = $this->incidencia();
        $tecnico = $this->usuario('TECNICO');
        $outro = $this->usuario('TECNICO');
        $this->asignacion($incidencia, $tecnico, $admin);
        $this->actingAs($admin);

        $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$tecnico->id_usuario, $outro->id_usuario]])
            ->assertSessionHasErrors('tecnicos');
        $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$outro->id_usuario, (string) $outro->id_usuario]])
            ->assertSessionHasErrors('tecnicos.1');
        $this->assertDatabaseCount('incidencia_tecnico', 1);
        $this->assertDatabaseCount('eventos_incidencia', 0);
    }

    public function test_rexeita_contas_inactivas_sen_rol_ou_sen_perfil_tecnico(): void
    {
        $this->actingAs($this->usuario('ADMIN'));
        $incidencia = $this->incidencia();
        $senRol = $this->usuario();
        $senRol->tecnico()->create();

        foreach ([$this->usuario('TECNICO', false), $senRol, $this->usuario('TECNICO', true, false)] as $usuario) {
            $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$usuario->id_usuario]])
                ->assertSessionHasErrors('tecnicos');
        }

        $this->assertDatabaseCount('incidencia_tecnico', 0);
        $this->assertDatabaseCount('eventos_incidencia', 0);
    }

    public function test_retirar_conserva_o_rexistro_e_o_tecnico_perde_o_acceso_ata_unha_nova_asignacion(): void
    {
        $admin = $this->usuario('ADMIN');
        $tecnico = $this->usuario('TECNICO');
        $incidencia = $this->incidencia();
        $asignacion = $this->asignacion($incidencia, $tecnico, $admin);
        $this->actingAs($tecnico)->get(route('incidencias.show', $incidencia))->assertOk();
        $this->travel(1)->minutes();

        $this->flushSession()->actingAs($admin)->patch(route('incidencias.retirar', [$incidencia, $tecnico->id_usuario]))
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->assertSame(now()->toDateTimeString(), $asignacion->refresh()->data_fin->toDateTimeString());
        $this->assertSame(now()->toDateTimeString(), $incidencia->refresh()->data_actualizacion->toDateTimeString());
        $evento = $incidencia->eventos()->sole();
        $this->assertSame('DESASIGNACION', $evento->tipo);
        $this->assertSame($admin->id_usuario, $evento->id_autor);
        $this->assertStringContainsString($tecnico->nome.' '.$tecnico->apelidos, $evento->descripcion);
        $this->patch(route('incidencias.retirar', [$incidencia, $tecnico->id_usuario]))->assertSessionHasErrors('tecnicos');
        $this->assertDatabaseCount('eventos_incidencia', 1);

        $this->flushSession()->actingAs($tecnico);
        $this->get(route('incidencias.index'))->assertOk()->assertDontSee($incidencia->titulo);
        $this->get(route('incidencias.show', $incidencia))->assertForbidden();
        $this->patch(route('incidencias.estado', $incidencia), ['estado' => 'RESOLTA'])->assertForbidden();
        $this->post(route('incidencias.observar', $incidencia), ['observacion' => 'Non debe gardarse.'])->assertForbidden();

        $this->flushSession()->actingAs($admin)->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$tecnico->id_usuario]])
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('incidencia_tecnico', 2);
        $this->assertNotNull($asignacion->refresh()->data_fin);
        $this->assertSame(1, $incidencia->tecnicosAsignados()->count());
    }

    public function test_cambiar_estado_rexistra_a_transicion_e_a_resolucion_e_permite_reabrir(): void
    {
        $admin = $this->usuario('ADMIN');
        $tecnico = $this->usuario('TECNICO');
        $incidencia = $this->incidencia();
        $this->asignacion($incidencia, $tecnico, $admin);
        $this->actingAs($tecnico);
        $this->get(route('incidencias.show', $incidencia))->assertOk()->assertSee('Gardar estado')->assertDontSee('Asignar técnicos');
        $this->travel(1)->minutes();

        $this->patch(route('incidencias.estado', $incidencia), ['estado' => 'RESOLTA'])
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->assertSame('RESOLTA', $incidencia->refresh()->estado);
        $resolucion = $incidencia->data_resolucion->toDateTimeString();
        $this->assertSame(now()->toDateTimeString(), $resolucion);
        $this->assertSame($resolucion, $incidencia->data_actualizacion->toDateTimeString());
        $evento = $incidencia->eventos()->sole();
        $this->assertSame('CAMBIO_ESTADO', $evento->tipo);
        $this->assertSame('PENDENTE', $evento->estado_anterior);
        $this->assertSame('RESOLTA', $evento->estado_novo);
        $this->assertSame($tecnico->id_usuario, $evento->id_autor);
        $this->assertSame($resolucion, $evento->data_evento->toDateTimeString());

        $this->travel(1)->minutes();
        $this->patch(route('incidencias.estado', $incidencia), ['estado' => 'RESOLTA'])
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('eventos_incidencia', 1);
        $this->assertSame($resolucion, $incidencia->refresh()->data_resolucion->toDateTimeString());
        $this->assertSame($resolucion, $incidencia->data_actualizacion->toDateTimeString());
        $this->patch(route('incidencias.estado', $incidencia), ['estado' => 'ARQUIVADA'])->assertSessionHasErrors('estado');

        $this->flushSession()->actingAs($admin)->patch(route('incidencias.estado', $incidencia), ['estado' => 'EN_PROCESO'])
            ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->assertSame('EN_PROCESO', $incidencia->refresh()->estado);
        $this->assertNull($incidencia->data_resolucion);
        $this->assertSame('AVERIADO', $incidencia->equipo->estado);
        $this->assertDatabaseHas('eventos_incidencia', [
            'id_autor' => $admin->id_usuario, 'estado_anterior' => 'RESOLTA', 'estado_novo' => 'EN_PROCESO',
        ]);
    }

    public function test_observacions_dos_tres_roles_e_restricions_de_acceso(): void
    {
        $admin = $this->usuario('ADMIN');
        $tecnico = $this->usuario('TECNICO');
        $incidencia = $this->incidencia();
        $solicitante = $incidencia->creador;
        $this->asignacion($incidencia, $tecnico, $admin);
        $this->actingAs($solicitante);
        $this->get(route('incidencias.show', $incidencia))->assertOk()->assertSee('Engadir observación')
            ->assertDontSee('Gardar estado')->assertDontSee('Asignar técnicos');
        $this->patch(route('incidencias.estado', $incidencia), ['estado' => 'RESOLTA'])->assertForbidden();
        $this->post(route('incidencias.observar', $incidencia), ['observacion' => '  '])->assertSessionHasErrors('observacion');

        $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$tecnico->id_usuario]])->assertForbidden();
        $this->flushSession()->actingAs($tecnico)->patch(route('incidencias.retirar', [$incidencia, $tecnico->id_usuario]))->assertForbidden();
        $this->flushSession()->actingAs($this->usuario())->post(route('incidencias.observar', $incidencia), ['observacion' => ''])->assertForbidden();
        $this->flushSession()->actingAs($this->usuario('TECNICO'))->post(route('incidencias.observar', $incidencia), ['observacion' => 'Allea'])->assertForbidden();

        foreach ([$solicitante, $tecnico, $admin] as $i => $autor) {
            $this->travel(1)->minutes();
            $this->flushSession()->actingAs($autor)->post(route('incidencias.observar', $incidencia), ['observacion' => "Observación de proba {$i}"])
                ->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('eventos_incidencia', [
                'id_autor' => $autor->id_usuario, 'tipo' => 'OBSERVACION', 'descripcion' => "Observación de proba {$i}",
                'data_evento' => now()->toDateTimeString(),
            ]);
        }
        $this->assertDatabaseCount('eventos_incidencia', 3);
        $this->assertSame(now()->toDateTimeString(), $incidencia->refresh()->data_actualizacion->toDateTimeString());
        $this->get(route('incidencias.show', $incidencia))->assertOk()
            ->assertSeeInOrder(['Observación de proba 0', 'Observación de proba 1', 'Observación de proba 2']);
    }

    #[TestWith(['ASIGNACION'])]
    #[TestWith(['DESASIGNACION'])]
    #[TestWith(['CAMBIO_ESTADO'])]
    #[TestWith(['OBSERVACION'])]
    public function test_se_falla_o_evento_a_operacion_completa_reverte(string $tipo): void
    {
        $admin = $this->usuario('ADMIN');
        $incidencia = $this->incidencia();
        $dataActualizacion = $incidencia->data_actualizacion->toDateTimeString();
        $tecnico = $this->usuario('TECNICO');
        $outro = $this->usuario('TECNICO');
        $asignacion = $this->asignacion($incidencia, $tecnico, $admin);
        $this->actingAs($admin);
        $this->travel(1)->minutes();
        $eventos = 0;
        Event::listen('eloquent.creating: '.EventoIncidencia::class, function () use ($tipo, &$eventos) {
            $eventos++;
            if ($tipo !== 'ASIGNACION' || $eventos === 2) {
                throw ValidationException::withMessages(['historial' => 'Erro de proba.']);
            }
        });

        $resposta = match ($tipo) {
            'ASIGNACION' => $this->post(route('incidencias.asignar', $incidencia), ['tecnicos' => [$outro->id_usuario, $this->usuario('TECNICO')->id_usuario]]),
            'DESASIGNACION' => $this->patch(route('incidencias.retirar', [$incidencia, $tecnico->id_usuario])),
            'CAMBIO_ESTADO' => $this->patch(route('incidencias.estado', $incidencia), ['estado' => 'RESOLTA']),
            'OBSERVACION' => $this->post(route('incidencias.observar', $incidencia), ['observacion' => 'Proba da transacción']),
        };
        $resposta->assertSessionHasErrors('historial');

        $this->assertSame($tipo === 'ASIGNACION' ? 2 : 1, $eventos);
        $this->assertDatabaseCount('eventos_incidencia', 0);
        $this->assertDatabaseCount('incidencia_tecnico', 1);
        $this->assertNull($asignacion->refresh()->data_fin);
        $this->assertSame('PENDENTE', $incidencia->refresh()->estado);
        $this->assertNull($incidencia->data_resolucion);
        $this->assertSame($dataActualizacion, $incidencia->data_actualizacion->toDateTimeString());
    }

    private function usuario(string $rol = 'SOLICITANTE', bool $activo = true, bool $perfil = true): Usuario
    {
        $usuario = Usuario::factory()->create(['rol' => $rol, 'activo' => $activo]);
        if ($rol === 'TECNICO' && $perfil) {
            $usuario->tecnico()->create();
        }

        return $usuario;
    }

    private function incidencia(): Incidencia
    {
        $equipo = Aula::create(['codigo' => 'A01', 'nome' => 'Aula informática'])
            ->equipamentos()->create(['codigo_inventario' => 'EQ-01', 'tipo' => 'ORDENADOR', 'estado' => 'AVERIADO']);

        return $this->usuario()->incidenciasCreadas()->create([
            'titulo' => 'O equipamento non acende',
            'descripcion' => 'O botón de acendido non responde.',
            'prioridade' => 'ALTA',
            'id_equipo' => $equipo->id_equipo,
        ]);
    }

    private function asignacion(Incidencia $incidencia, Usuario $tecnico, Usuario $admin): AsignacionIncidencia
    {
        return $incidencia->asignacions()->create([
            'id_tecnico' => $tecnico->id_usuario,
            'id_asignador' => $admin->id_usuario,
        ]);
    }
}
