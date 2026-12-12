<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\Equipamento;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_solicitante_so_ve_as_suas_incidencias_e_as_cinco_mais_recentes(): void
    {
        $solicitante = $this->usuario('SOLICITANTE');
        $outro = $this->usuario('SOLICITANTE');
        $equipo = $this->equipo('A01', 'OPERATIVO');
        $vella = $this->incidencia($solicitante, $equipo, 'Propia antiga', 'PENDENTE', 'BAIXA', '2026-12-01 10:00:00');
        $incidencias = [];
        foreach (['PENDENTE', 'EN_PROCESO', 'EN_PROCESO', 'RESOLTA', 'RESOLTA'] as $i => $estado) {
            $incidencias[] = $this->incidencia($solicitante, $equipo, "Propia recente {$i}", $estado);
        }
        $allea = $this->incidencia($outro, $equipo, 'Incidencia doutro solicitante', 'PENDENTE', 'BAIXA', '2026-12-10 10:00:00');

        $resposta = $this->actingAs($solicitante)->get(route('panel.solicitante'))
            ->assertOk()->assertViewHas('totalIncidencias', 6)
            ->assertSeeInOrder(array_reverse(array_map(fn (Incidencia $incidencia) => $incidencia->titulo, $incidencias)))
            ->assertDontSee($vella->titulo)->assertDontSee($allea->titulo)
            ->assertSee('Nova incidencia')->assertSee('Consultar incidencias')
            ->assertViewMissing('incidenciasPorPrioridade')->assertViewMissing('equipamentosPorEstado');

        $this->assertEquals(['PENDENTE' => 2, 'EN_PROCESO' => 2, 'RESOLTA' => 2], $resposta->viewData('incidenciasPorEstado')->all());
    }

    public function test_o_tecnico_so_ve_as_asignacions_abertas_sen_contar_duas_veces_unha_incidencia(): void
    {
        $tecnico = $this->usuario('TECNICO');
        $outroTecnico = $this->usuario('TECNICO');
        $solicitante = $this->usuario('SOLICITANTE');
        $admin = $this->usuario('ADMIN');
        $equipo = $this->equipo('A01', 'AVERIADO');
        $activa = $this->incidencia($solicitante, $equipo, 'Asignación actual', 'EN_PROCESO');
        $pechada = $this->incidencia($solicitante, $equipo, 'Asignación pechada', 'RESOLTA');
        $allea = $this->incidencia($solicitante, $equipo, 'Asignada a outro técnico', 'PENDENTE');
        $this->asignar($activa, $tecnico, $admin, false);
        $this->asignar($activa, $tecnico, $admin);
        $this->asignar($activa, $outroTecnico, $admin);
        $this->asignar($pechada, $tecnico, $admin, false);
        $this->asignar($allea, $outroTecnico, $admin);

        $resposta = $this->actingAs($tecnico)->get(route('panel.tecnico'))
            ->assertOk()->assertViewHas('totalIncidencias', 1)
            ->assertSee($activa->titulo)->assertDontSee($pechada->titulo)->assertDontSee($allea->titulo)
            ->assertSee('Consultar incidencias')->assertDontSee('Nova incidencia')
            ->assertViewMissing('incidenciasPorPrioridade')->assertViewMissing('equipamentosPorActividade');

        $this->assertEquals(['EN_PROCESO' => 1], $resposta->viewData('incidenciasPorEstado')->all());
        $this->assertSame([$activa->id_incidencia], $resposta->viewData('ultimasIncidencias')->modelKeys());
    }

    public function test_o_administrador_ve_estatisticas_globais_e_todo_o_inventario(): void
    {
        $admin = $this->usuario('ADMIN');
        $solicitante = $this->usuario('SOLICITANTE');
        $outro = $this->usuario('SOLICITANTE');
        $activo = $this->equipo('A01', 'OPERATIVO');
        $inactivo = $this->equipo('A02', 'AVERIADO', false);
        $enAulaDesactivada = $this->equipo('A03', 'MANTEMENTO', true, false);
        $this->equipo('A04', 'OPERATIVO', false);
        $vella = $this->incidencia($solicitante, $activo, 'Primeira incidencia', 'PENDENTE', 'BAIXA', '2026-12-01 10:00:00');

        $incidencias = [
            $this->incidencia($solicitante, $activo, 'Incidencia 2', 'PENDENTE', 'BAIXA'),
            $this->incidencia($solicitante, $inactivo, 'Incidencia 3', 'EN_PROCESO', 'MEDIA'),
            $this->incidencia($outro, $enAulaDesactivada, 'Incidencia 4', 'RESOLTA', 'ALTA'),
            $this->incidencia($outro, $activo, 'Incidencia 5', 'RESOLTA', 'CRITICA'),
            $this->incidencia($outro, $activo, 'Incidencia 6', 'RESOLTA', 'CRITICA'),
        ];

        $resposta = $this->actingAs($admin)->get(route('panel.admin'))
            ->assertOk()->assertViewHas('totalIncidencias', 6)
            ->assertSeeInOrder(array_reverse(array_map(fn (Incidencia $incidencia) => $incidencia->titulo, $incidencias)))
            ->assertDontSee($vella->titulo)
            ->assertSee('Xestionar usuarios')->assertSee('Xestionar aulas')->assertSee('Xestionar equipamentos')->assertSee('Consultar incidencias');

        $this->assertEquals(['PENDENTE' => 2, 'EN_PROCESO' => 1, 'RESOLTA' => 3], $resposta->viewData('incidenciasPorEstado')->all());
        $resposta->assertViewIs('panel')->assertDontSee('<progress', false)
            ->assertViewMissing('equipamentosPorEstado');

        $resposta = $this->get(route('estatisticas'))->assertOk()
            ->assertViewIs('panel.estatisticas-admin')->assertSee('<progress', false)
            ->assertDontSee('Accesos rápidos')->assertDontSee('Últimas cinco incidencias');

        $this->assertEquals(['PENDENTE' => 2, 'EN_PROCESO' => 1, 'RESOLTA' => 3], $resposta->viewData('incidenciasPorEstado')->all());
        $this->assertEquals(['BAIXA' => 2, 'MEDIA' => 1, 'ALTA' => 1, 'CRITICA' => 2], $resposta->viewData('incidenciasPorPrioridade')->all());
        $this->assertEquals(['OPERATIVO' => 2, 'AVERIADO' => 1, 'MANTEMENTO' => 1], $resposta->viewData('equipamentosPorEstado')->all());
        $this->assertEquals([0 => 2, 1 => 2], $resposta->viewData('equipamentosPorActividade')->all());
    }

    #[TestWith(['SOLICITANTE', 'panel.solicitante'])]
    #[TestWith(['TECNICO', 'panel.tecnico'])]
    #[TestWith(['ADMIN', 'panel.admin'])]
    public function test_o_panel_baleiro_mostra_ceros_e_non_permite_entrar_noutro_rol(string $rol, string $panel): void
    {
        $this->get(route($panel))->assertRedirect(route('login'));
        $this->get(route('estatisticas'))->assertRedirect(route('login'));
        $resposta = $this->actingAs($this->usuario($rol))->get(route($panel))
            ->assertOk()->assertViewHas('totalIncidencias', 0)
            ->assertSeeInOrder(['Pendente', '0', 'En proceso', '0', 'Resolta', '0'])
            ->assertSee('Non hai incidencias para amosar.');
        $this->assertTrue($resposta->viewData('ultimasIncidencias')->isEmpty());

        if ($rol === 'ADMIN') {
            $this->get(route('estatisticas'))->assertOk()
                ->assertSeeInOrder(['Crítica', '0', 'Operativo', '0', 'Avariado', '0', 'En mantemento', '0'])
                ->assertSeeInOrder(['por actividade', 'Activos', '0', 'Desactivados', '0']);
        } else {
            $this->get(route('estatisticas'))->assertForbidden();
        }

        foreach (['panel.solicitante', 'panel.tecnico', 'panel.admin'] as $outroPanel) {
            if ($outroPanel !== $panel) {
                $this->get(route($outroPanel))->assertForbidden();
            }
        }
    }

    private function usuario(string $rol): Usuario
    {
        $usuario = Usuario::factory()->create(['rol' => $rol, 'activo' => true]);
        if ($rol === 'TECNICO') {
            $usuario->tecnico()->create();
        }

        return $usuario;
    }

    private function equipo(string $codigo, string $estado, bool $activo = true, bool $aulaActiva = true): Equipamento
    {
        return Aula::create(['codigo' => $codigo, 'nome' => 'Aula informática', 'activo' => $aulaActiva])
            ->equipamentos()->create(['codigo_inventario' => $codigo, 'tipo' => 'ORDENADOR', 'estado' => $estado, 'activo' => $activo]);
    }

    private function incidencia(
        Usuario $solicitante,
        Equipamento $equipo,
        string $titulo,
        string $estado,
        string $prioridade = 'MEDIA',
        string $data = '2026-12-05 10:00:00',
    ): Incidencia {
        return $solicitante->incidenciasCreadas()->create([
            'titulo' => $titulo,
            'descripcion' => 'Descrición da incidencia.',
            'prioridade' => $prioridade,
            'estado' => $estado,
            'id_equipo' => $equipo->id_equipo,
            'data_creacion' => $data,
        ]);
    }

    private function asignar(Incidencia $incidencia, Usuario $tecnico, Usuario $admin, bool $activa = true): void
    {
        $incidencia->asignacions()->create([
            'id_tecnico' => $tecnico->id_usuario,
            'id_asignador' => $admin->id_usuario,
            'data_fin' => $activa ? null : now(),
        ]);
    }
}
