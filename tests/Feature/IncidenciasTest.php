<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\Equipamento;
use App\Models\EventoIncidencia;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class IncidenciasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_solicitante_rexistra_unha_incidencia_co_seu_evento_e_datas_do_servidor(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(16, 15, 0));
        $solicitante = $this->usuario();
        $equipo = $this->equipo();
        $this->actingAs($solicitante);
        $this->get(route('panel.solicitante'))->assertOk()->assertSee('Nova incidencia');
        $this->get(route('incidencias.create'))->assertOk()->assertSee($equipo->codigo_inventario);

        $resposta = $this->post(route('incidencias.store'), [
            ...$this->datos($equipo),
            'estado' => 'RESOLTA',
            'id_creador' => $this->usuario()->id_usuario,
            'data_creacion' => '2000-01-01 10:00:00',
            'data_actualizacion' => '2000-01-01 10:00:00',
            'data_resolucion' => '2000-01-01 10:00:00',
        ]);

        $incidencia = Incidencia::sole();
        $resposta->assertRedirect(route('incidencias.show', $incidencia))->assertSessionHasNoErrors();
        $this->assertSame('PENDENTE', $incidencia->estado);
        $this->assertSame('ALTA', $incidencia->prioridade);
        $this->assertTrue($incidencia->creador->is($solicitante));
        $this->assertTrue($incidencia->equipo->is($equipo));
        $this->assertSame('2026-12-05 16:15:00', $incidencia->data_creacion->toDateTimeString());
        $this->assertTrue($incidencia->data_creacion->equalTo($incidencia->data_actualizacion));
        $this->assertNull($incidencia->data_resolucion);

        $evento = $incidencia->eventos()->sole();
        $this->assertSame('CREACION', $evento->tipo);
        $this->assertSame('PENDENTE', $evento->estado_novo);
        $this->assertTrue($evento->autor->is($solicitante));
        $this->assertTrue($evento->data_evento->equalTo($incidencia->data_creacion));
        $this->get(route('incidencias.show', $incidencia))->assertOk()
            ->assertSee($incidencia->titulo)->assertSee('Creouse a incidencia.')->assertSee('Pendente');
    }

    public function test_valida_campos_prioridade_e_capacidade_da_descricion(): void
    {
        $this->actingAs($this->usuario());
        $equipo = $this->equipo();

        $this->post(route('incidencias.store'), [
            'titulo' => str_repeat('a', 151),
            'descripcion' => ' ',
            'prioridade' => 'URXENTE',
            'id_equipo' => -1,
        ])->assertSessionHasErrors(['titulo', 'descripcion', 'prioridade', 'id_equipo']);

        $this->post(route('incidencias.store'), [
            ...$this->datos($equipo),
            'descripcion' => str_repeat('á', 32768),
            'id_equipo' => 999,
        ])->assertSessionHasErrors('descripcion');
        $this->post(route('incidencias.store'), [...$this->datos($equipo), 'id_equipo' => 999])
            ->assertSessionHasErrors('id_equipo');

        $this->assertDatabaseCount('incidencias', 0);
        $this->assertDatabaseCount('eventos_incidencia', 0);
    }

    public function test_non_se_crea_a_incidencia_se_falla_o_evento(): void
    {
        $this->actingAs($this->usuario());
        Event::listen('eloquent.creating: '.EventoIncidencia::class, function () {
            throw ValidationException::withMessages(['historial' => 'Erro de proba.']);
        });

        $this->post(route('incidencias.store'), $this->datos($this->equipo()))->assertSessionHasErrors('historial');
        $this->assertDatabaseCount('incidencias', 0);
        $this->assertDatabaseCount('eventos_incidencia', 0);
    }

    #[TestWith([false, true])]
    #[TestWith([true, false])]
    public function test_rexeita_equipamentos_inactivos_ou_en_aulas_inactivas_pero_conserva_o_historial(bool $equipoActivo, bool $aulaActiva): void
    {
        $solicitante = $this->usuario();
        $this->actingAs($solicitante);
        $equipo = $this->equipo('EQ-HISTORICO');
        $incidencia = $this->incidencia($solicitante, $equipo, 'Incidencia histórica');

        $equipo->update(['activo' => $equipoActivo]);
        $equipo->aula->update(['activo' => $aulaActiva]);

        $this->get(route('incidencias.create'))->assertOk()->assertDontSee('EQ-HISTORICO');
        $this->post(route('incidencias.store'), $this->datos($equipo))->assertSessionHasErrors('id_equipo');
        $this->get(route('incidencias.index', ['id_equipo' => $equipo->id_equipo]))
            ->assertOk()->assertSee('Incidencia histórica')->assertSee('EQ-HISTORICO');
        $this->get(route('incidencias.show', $incidencia))->assertOk()
            ->assertSee('Incidencia histórica')->assertSee('EQ-HISTORICO')->assertSee($equipo->aula->nome);
        $this->assertDatabaseCount('incidencias', 1);
    }

    public function test_listado_detalle_e_filtros_so_permiten_o_acceso_con_asignacions_abertas_ao_tecnico(): void
    {
        $solicitante = $this->usuario();
        $outroSolicitante = $this->usuario();
        $tecnico = $this->usuario('TECNICO', 'Técnico actual');
        $anterior = $this->usuario('TECNICO', 'Técnico previo');
        $tecnico->tecnico()->create();
        $anterior->tecnico()->create();
        $admin = $this->usuario('ADMIN');
        $equipo = $this->equipo();
        $equipoAlleo = $this->equipo('EQ-ALLEO');
        $activa = $this->incidencia($solicitante, $equipo, 'Rede con asignación actual');
        $pechada = $this->incidencia($outroSolicitante, $equipo, 'Rede con asignación anterior');
        $allea = $this->incidencia($outroSolicitante, $equipoAlleo, 'Rede allea');

        $activa->asignacions()->create(['id_tecnico' => $tecnico->id_usuario, 'id_asignador' => $admin->id_usuario]);
        $activa->asignacions()->create(['id_tecnico' => $anterior->id_usuario, 'id_asignador' => $admin->id_usuario, 'data_fin' => now()]);
        $pechada->asignacions()->create(['id_tecnico' => $tecnico->id_usuario, 'id_asignador' => $admin->id_usuario, 'data_fin' => now()]);

        $this->get(route('incidencias.index'))->assertRedirect(route('login'));
        foreach ([$solicitante, $tecnico] as $usuario) {
            $this->flushSession()->actingAs($usuario);
            $this->get(route('incidencias.index', ['titulo' => 'Rede']))->assertOk()
                ->assertSee($activa->titulo)->assertDontSee($pechada->titulo)->assertDontSee($allea->titulo)->assertDontSee('EQ-ALLEO');
            $this->get(route('incidencias.show', $activa))->assertOk()->assertSee('Técnico actual')->assertDontSee('Técnico previo');
            $this->get(route('incidencias.show', $pechada))->assertForbidden();
            $this->get(route('incidencias.show', $allea))->assertForbidden();
        }

        $this->flushSession()->actingAs($admin);
        $this->get(route('incidencias.index'))->assertOk()->assertSee($activa->titulo)->assertSee($pechada->titulo)->assertSee($allea->titulo);
        $this->get(route('incidencias.show', $pechada))->assertOk();
        $this->delete(route('incidencias.show', $activa))->assertStatus(405);
        $this->assertModelExists($activa);
    }

    #[TestWith(['ADMIN'])]
    #[TestWith(['TECNICO'])]
    public function test_a_creacion_e_exclusiva_dos_solicitantes(string $rol): void
    {
        $this->actingAs($this->usuario($rol));

        $this->get(route('panel.'.strtolower($rol)))->assertOk()->assertSee('Consultar incidencias')->assertDontSee('Nova incidencia');
        $this->get(route('incidencias.create'))->assertForbidden();
        $this->post(route('incidencias.store'), $this->datos($this->equipo()))->assertForbidden();
        $this->assertDatabaseCount('incidencias', 0);
    }

    public function test_combina_busca_e_filtros_e_inclue_os_dous_extremos_da_data(): void
    {
        $this->actingAs($this->usuario('ADMIN'));
        $solicitante = $this->usuario();
        $equipo = $this->equipo();
        $outroEquipo = $this->equipo('EQ-02');
        $criterios = ['estado' => 'EN_PROCESO', 'prioridade' => 'CRITICA', 'data_creacion' => '2026-12-05 12:00:00'];
        $inicio = $this->incidencia($solicitante, $equipo, 'Rede_1 ás cero', [...$criterios, 'data_creacion' => '2026-12-05 00:00:00']);
        $fin = $this->incidencia($solicitante, $equipo, 'Rede_1 ao final', [...$criterios, 'data_creacion' => '2026-12-05 23:59:59']);
        $excluidas = [
            $this->incidencia($solicitante, $equipo, 'RedeX1 outro título', $criterios),
            $this->incidencia($solicitante, $equipo, 'Rede_1 outro estado', [...$criterios, 'estado' => 'PENDENTE']),
            $this->incidencia($solicitante, $equipo, 'Rede_1 outra prioridade', [...$criterios, 'prioridade' => 'BAIXA']),
            $this->incidencia($solicitante, $outroEquipo, 'Rede_1 outro equipamento', $criterios),
            $this->incidencia($solicitante, $equipo, 'Rede_1 día anterior', [...$criterios, 'data_creacion' => '2026-12-04 23:59:59']),
            $this->incidencia($solicitante, $equipo, 'Rede_1 día posterior', [...$criterios, 'data_creacion' => '2026-12-06 00:00:00']),
        ];

        $resposta = $this->get(route('incidencias.index', [
            'titulo' => 'Rede_1',
            'estado' => 'EN_PROCESO',
            'prioridade' => 'CRITICA',
            'id_equipo' => $equipo->id_equipo,
            'data_desde' => '2026-12-05',
            'data_ata' => '2026-12-05',
        ]))->assertOk()->assertSeeInOrder([$fin->titulo, $inicio->titulo]);

        foreach ($excluidas as $incidencia) {
            $resposta->assertDontSee($incidencia->titulo);
        }

        $this->get(route('incidencias.index', ['data_desde' => '2026-12-06', 'data_ata' => '2026-12-05', 'estado' => 'INVALIDO']))
            ->assertRedirect(route('incidencias.index'))->assertSessionHasErrors(['data_ata', 'estado']);
    }

    public function test_unha_data_inicial_non_valida_non_provoca_un_erro_de_servidor(): void
    {
        $this->actingAs($this->usuario('SOLICITANTE'))
            ->get(route('incidencias.index', [
                'data_desde' => "2026-12-01\0incorrecta",
                'data_ata' => '2026-12-05',
            ]))
            ->assertRedirect(route('incidencias.index'))
            ->assertSessionHasErrors('data_desde');
    }

    public function test_o_detalle_mostra_as_datas_e_ordena_os_eventos_por_data_e_identificador(): void
    {
        $solicitante = $this->usuario('SOLICITANTE', 'Persoa creadora');
        $autor = $this->usuario('ADMIN', 'Persoa autora');
        $equipo = $this->equipo();
        $this->actingAs($solicitante);
        $incidencia = $this->incidencia($solicitante, $equipo, 'Equipamento reparado', [
            'estado' => 'RESOLTA',
            'data_creacion' => '2026-12-05 08:15:00',
            'data_actualizacion' => '2026-12-05 11:30:00',
            'data_resolucion' => '2026-12-05 11:30:00',
        ]);
        $incidencia->eventos()->create([
            'id_autor' => $autor->id_usuario,
            'tipo' => 'CAMBIO_ESTADO',
            'descripcion' => 'Evento final',
            'data_evento' => '2026-12-05 11:30:00',
        ]);
        $incidencia->eventos()->create([
            'id_autor' => $solicitante->id_usuario,
            'tipo' => 'CREACION',
            'descripcion' => 'Evento inicial',
            'data_evento' => '2026-12-05 08:15:00',
        ]);
        $incidencia->eventos()->create([
            'id_autor' => $autor->id_usuario,
            'tipo' => 'OBSERVACION',
            'descripcion' => 'Evento coa mesma hora',
            'data_evento' => '2026-12-05 08:15:00',
        ]);

        $this->get(route('incidencias.show', $incidencia))->assertOk()
            ->assertSee('Persoa creadora')->assertSee('Persoa autora')->assertSee('Resolta')
            ->assertSee('Resolución')->assertSee('05/12/2026 11:30')->assertSee('Cambio de estado')
            ->assertSeeInOrder(['Evento inicial', 'Evento coa mesma hora', 'Evento final']);
    }

    private function usuario(string $rol = 'SOLICITANTE', string $nome = 'Aldara'): Usuario
    {
        return Usuario::factory()->create(['rol' => $rol, 'activo' => true, 'nome' => $nome]);
    }

    private function equipo(string $codigo = 'EQ-01'): Equipamento
    {
        return Aula::create(['codigo' => $codigo, 'nome' => 'Aula informática'])
            ->equipamentos()->create(['codigo_inventario' => $codigo, 'tipo' => 'ORDENADOR', 'estado' => 'AVERIADO']);
    }

    private function datos(Equipamento $equipo): array
    {
        return [
            'titulo' => 'O equipamento non acende',
            'descripcion' => 'O botón de acendido non responde.',
            'prioridade' => 'ALTA',
            'id_equipo' => $equipo->id_equipo,
        ];
    }

    private function incidencia(Usuario $creador, Equipamento $equipo, string $titulo, array $cambios = []): Incidencia
    {
        return $creador->incidenciasCreadas()->create([...$this->datos($equipo), 'titulo' => $titulo, ...$cambios]);
    }
}
