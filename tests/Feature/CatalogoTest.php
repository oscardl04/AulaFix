<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\Equipamento;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_administrador_pode_crear_editar_activar_e_eliminar_unha_aula(): void
    {
        $this->entrar('ADMIN');
        $this->get(route('panel.admin'))->assertOk()->assertSee('Xestionar aulas');
        $this->get(route('aulas.create'))->assertOk()->assertSee('Nova aula');
        $datos = ['codigo' => 'A-01', 'nome' => 'Primeira aula', 'localizacion' => 'Planta baixa'];

        $this->post(route('aulas.store'), [...$datos, 'activo' => false])
            ->assertRedirect(route('aulas.index'))->assertSessionHasNoErrors();

        $aula = Aula::sole();
        $this->assertTrue($aula->activo);
        $this->get(route('aulas.edit', $aula))->assertOk()->assertSee('Primeira aula');

        $this->put(route('aulas.update', $aula), [...$datos, 'nome' => 'Aula de redes', 'localizacion' => ''])
            ->assertRedirect(route('aulas.index'))->assertSessionHasNoErrors();
        $this->assertSame('Aula de redes', $aula->refresh()->nome);
        $this->assertNull($aula->localizacion);

        $this->patch(route('aulas.activo', $aula), ['activo' => '0'])->assertRedirect(route('aulas.index'));
        $this->assertFalse($aula->refresh()->activo);
        $this->patch(route('aulas.activo', $aula), ['activo' => '1'])->assertRedirect(route('aulas.index'));
        $this->assertTrue($aula->refresh()->activo);

        $this->delete(route('aulas.destroy', $aula))->assertRedirect(route('aulas.index'))->assertSessionHasNoErrors();
        $this->assertModelMissing($aula);
    }

    public function test_o_administrador_pode_crear_editar_activar_e_eliminar_un_equipamento(): void
    {
        $this->entrar('ADMIN');
        $aula = $this->aula('A-01');
        $outraAula = $this->aula('A-02');
        $this->get(route('equipamentos.create'))->assertOk()->assertSee('Novo equipamento')->assertSee($aula->codigo);
        $datos = [
            'codigo_inventario' => 'INV-01',
            'tipo' => 'ORDENADOR',
            'marca' => 'Marca',
            'modelo' => 'Modelo',
            'numero_serie' => 'SER-01',
            'estado' => 'OPERATIVO',
            'id_aula' => $aula->id_aula,
        ];

        $this->post(route('equipamentos.store'), [...$datos, 'activo' => false])
            ->assertRedirect(route('equipamentos.index'))->assertSessionHasNoErrors();

        $equipamento = Equipamento::sole();
        $this->assertTrue($equipamento->activo);
        $this->assertTrue($equipamento->aula->is($aula));
        $dataAlta = $equipamento->data_alta->toDateTimeString();
        $this->get(route('equipamentos.edit', $equipamento))->assertOk()->assertSee('SER-01');
        $this->put(route('equipamentos.update', $equipamento), [
            ...$datos,
            'id_aula' => $outraAula->id_aula,
            'estado' => 'MANTEMENTO',
        ])->assertRedirect(route('equipamentos.index'))->assertSessionHasNoErrors();

        $equipamento->refresh();
        $this->assertTrue($equipamento->aula->is($outraAula));
        $this->assertSame('MANTEMENTO', $equipamento->estado);
        $this->assertSame($dataAlta, $equipamento->data_alta->toDateTimeString());

        $this->patch(route('equipamentos.activo', $equipamento), ['activo' => '0'])
            ->assertRedirect(route('equipamentos.index'));
        $this->assertFalse($equipamento->refresh()->activo);
        $this->patch(route('equipamentos.activo', $equipamento), ['activo' => '1'])
            ->assertRedirect(route('equipamentos.index'));
        $this->assertTrue($equipamento->refresh()->activo);

        $this->delete(route('equipamentos.destroy', $equipamento))
            ->assertRedirect(route('equipamentos.index'))->assertSessionHasNoErrors();
        $this->assertModelMissing($equipamento);
    }

    public function test_validanse_os_campos_e_os_codigos_das_aulas(): void
    {
        $this->entrar('ADMIN');
        $aula = $this->aula('A-01');
        $outraAula = $this->aula('A-02');
        $this->post(route('aulas.store'), [
            'codigo' => str_repeat('a', 31),
            'nome' => '',
            'localizacion' => str_repeat('a', 151),
        ])->assertSessionHasErrors(['codigo', 'nome', 'localizacion']);

        $this->post(route('aulas.store'), ['codigo' => $aula->codigo, 'nome' => 'Duplicada'])
            ->assertSessionHasErrors('codigo');
        $this->put(route('aulas.update', $outraAula), ['codigo' => $aula->codigo, 'nome' => 'Duplicada'])
            ->assertSessionHasErrors('codigo');
        $this->patch(route('aulas.activo', $aula), ['activo' => 'non'])->assertSessionHasErrors('activo');

        $this->assertDatabaseCount('aulas', 2);
        $this->assertTrue($aula->refresh()->activo);
        $this->assertSame('A-02', $outraAula->refresh()->codigo);
    }

    public function test_validanse_os_valores_e_as_claves_unicas_dos_equipamentos(): void
    {
        $this->entrar('ADMIN');
        $aula = $this->aula('A-01');
        $primeiro = $this->equipamento($aula, 'INV-01', ['numero_serie' => 'SER-01']);
        $segundo = $this->equipamento($aula, 'INV-02');
        $datos = [
            'codigo_inventario' => $primeiro->codigo_inventario,
            'tipo' => 'MONITOR',
            'estado' => 'OPERATIVO',
            'id_aula' => $aula->id_aula,
            'numero_serie' => $primeiro->numero_serie,
        ];

        $this->post(route('equipamentos.store'), [
            ...$datos,
            'tipo' => 'TABLET',
            'estado' => 'RETIRADO',
            'id_aula' => 999,
            'marca' => str_repeat('a', 81),
            'modelo' => str_repeat('a', 101),
        ])->assertSessionHasErrors(['codigo_inventario', 'tipo', 'estado', 'id_aula', 'marca', 'modelo', 'numero_serie']);

        $this->put(route('equipamentos.update', $segundo), $datos)
            ->assertSessionHasErrors(['codigo_inventario', 'numero_serie']);
        $this->patch(route('equipamentos.activo', $segundo), [])->assertSessionHasErrors('activo');
        $this->post(route('equipamentos.store'), [
            ...$datos, 'codigo_inventario' => 'INV-03', 'numero_serie' => '',
        ])->assertRedirect(route('equipamentos.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('equipamentos', ['codigo_inventario' => 'INV-03', 'numero_serie' => null]);
        $this->assertDatabaseCount('equipamentos', 3);
    }

    public function test_as_dependencias_impiden_borrar_aulas_e_equipamentos(): void
    {
        $admin = $this->entrar('ADMIN');
        $aula = $this->aula('A-01');
        $equipamento = $this->equipamento($aula, 'INV-01', ['activo' => false]);
        $incidencia = $equipamento->incidencias()->create([
            'titulo' => 'Incidencia previa',
            'descripcion' => 'O equipamento non funciona.',
            'prioridade' => 'MEDIA',
            'id_creador' => $admin->id_usuario,
        ]);

        $this->delete(route('aulas.destroy', $aula))->assertRedirect(route('aulas.index'))->assertSessionHasErrors('eliminar');
        $this->delete(route('equipamentos.destroy', $equipamento))
            ->assertRedirect(route('equipamentos.index'))->assertSessionHasErrors('eliminar');

        $this->assertModelExists($aula);
        $this->assertModelExists($equipamento);
        $this->assertModelExists($incidencia);
    }

    public function test_busca_por_codigo_e_filtra_por_tipo_aula_e_estado(): void
    {
        $this->entrar('TECNICO');
        $aula = $this->aula('A-01');
        $outraAula = $this->aula('A-02');
        $procurado = $this->equipamento($aula, 'PREFIXO_0-FIN');
        $outroCodigo = $this->equipamento($aula, 'PREFIXOX0-FIN');
        $outroTipo = $this->equipamento($aula, 'PREFIXO_0-TIPO', ['tipo' => 'PROXECTOR']);
        $outroEstado = $this->equipamento($aula, 'PREFIXO_0-ESTADO', ['estado' => 'AVERIADO']);
        $outroLugar = $this->equipamento($outraAula, 'PREFIXO_0-AULA');

        $this->get(route('equipamentos.index', ['codigo_inventario' => '_0']))
            ->assertOk()->assertSee($procurado->codigo_inventario)->assertDontSee($outroCodigo->codigo_inventario);

        $this->get(route('equipamentos.index', [
            'codigo_inventario' => '_0',
            'tipo' => 'MONITOR',
            'estado' => 'OPERATIVO',
            'id_aula' => $aula->id_aula,
        ]))->assertOk()->assertSee($procurado->codigo_inventario)
            ->assertDontSee($outroCodigo->codigo_inventario)
            ->assertDontSee($outroTipo->codigo_inventario)
            ->assertDontSee($outroEstado->codigo_inventario)
            ->assertDontSee($outroLugar->codigo_inventario);

        $this->get(route('equipamentos.index', ['tipo' => 'non-valido', 'id_aula' => 'foo']))
            ->assertRedirect(route('equipamentos.index'))->assertSessionHasErrors(['tipo', 'id_aula']);
    }

    public function test_o_administrador_ve_todo_e_desactivar_a_aula_non_modifica_os_equipamentos(): void
    {
        $this->entrar('ADMIN');
        $aula = $this->aula('AULA-OCULTA');
        $activo = $this->equipamento($aula, 'EQ-ACTIVO');
        $inactivo = $this->equipamento($aula, 'EQ-INACTIVO', ['activo' => false]);

        $this->patch(route('aulas.activo', $aula), ['activo' => '0'])->assertRedirect(route('aulas.index'));
        $this->assertTrue($activo->refresh()->activo);
        $this->assertFalse($inactivo->refresh()->activo);
        $this->assertSame($aula->id_aula, $activo->id_aula);
        $this->assertFalse(Equipamento::disponibles()->exists());
        $this->get(route('aulas.index'))->assertOk()->assertSee('AULA-OCULTA')->assertSee('Desactivada');
        $this->get(route('equipamentos.index'))->assertOk()->assertSee('EQ-ACTIVO')->assertSee('EQ-INACTIVO');

        $this->patch(route('aulas.activo', $aula), ['activo' => '1'])->assertRedirect(route('aulas.index'));
        $this->assertTrue(Equipamento::disponibles()->sole()->is($activo));
    }

    #[TestWith(['SOLICITANTE'])]
    #[TestWith(['TECNICO'])]
    public function test_os_roles_sen_permisos_so_ven_o_catalogo_activo(string $rol): void
    {
        $this->entrar($rol);
        $visible = $this->aula('AULA-VISIBLE');
        $oculta = $this->aula('AULA-OCULTA', false);
        $equipamento = $this->equipamento($visible, 'EQ-VISIBLE');
        $this->equipamento($visible, 'EQ-INACTIVO', ['activo' => false]);
        $this->equipamento($oculta, 'EQ-AULA-OCULTA');

        $this->get(route('panel.'.strtolower($rol)))->assertOk()->assertSee('Consultar aulas');
        $this->get(route('aulas.index'))->assertOk()->assertSee('AULA-VISIBLE')->assertDontSee('AULA-OCULTA')
            ->assertDontSee('Nova aula');
        $this->get(route('equipamentos.index'))->assertOk()->assertSee('EQ-VISIBLE')
            ->assertDontSee('EQ-INACTIVO')->assertDontSee('EQ-AULA-OCULTA')->assertDontSee('AULA-OCULTA')
            ->assertDontSee('Novo equipamento');
        $this->get(route('equipamentos.index', ['id_aula' => $oculta->id_aula]))
            ->assertOk()->assertDontSee('EQ-AULA-OCULTA')->assertDontSee('EQ-VISIBLE');

        foreach (['aulas' => $visible, 'equipamentos' => $equipamento] as $recurso => $modelo) {
            $this->get(route("$recurso.create"))->assertForbidden();
            $this->get(route("$recurso.edit", $modelo))->assertForbidden();
            $this->get(route("$recurso.edit", 999))->assertForbidden();
            $this->post(route("$recurso.store"))->assertForbidden();
            $this->put(route("$recurso.update", $modelo))->assertForbidden();
            $this->patch(route("$recurso.activo", $modelo), ['activo' => '0'])->assertForbidden();
            $this->delete(route("$recurso.destroy", $modelo))->assertForbidden();
        }

        $this->assertTrue($visible->refresh()->activo);
        $this->assertTrue($equipamento->refresh()->activo);
    }

    public function test_o_catalogo_esixe_unha_sesion_cunha_conta_activa(): void
    {
        $this->get(route('aulas.index'))->assertRedirect(route('login'));
        $this->get(route('equipamentos.index'))->assertRedirect(route('login'));

        $this->actingAs(Usuario::factory()->create(['rol' => 'ADMIN', 'activo' => false]));
        $this->get(route('aulas.index'))->assertForbidden();
        $this->get(route('equipamentos.create'))->assertForbidden();
    }

    public function test_a_busca_de_aulas_admite_codigo_ou_nome_sen_amosar_aulas_inactivas(): void
    {
        Aula::create(['codigo' => 'A_01', 'nome' => 'Laboratorio de redes']);
        Aula::create(['codigo' => 'AX01', 'nome' => 'Biblioteca']);
        Aula::create(['codigo' => 'B-02', 'nome' => 'Laboratorio inactivo', 'activo' => false]);

        $this->entrar('SOLICITANTE');
        $this->get(route('aulas.index', ['busca' => 'A_']))
            ->assertOk()->assertSee('Laboratorio de redes')->assertDontSee('Biblioteca');
        $this->get(route('aulas.index', ['busca' => 'Laboratorio']))
            ->assertOk()->assertSee('A_01')->assertDontSee('B-02');
        $this->get(route('aulas.index', ['busca' => 'sen resultados']))
            ->assertOk()->assertSee('Non hai aulas que coincidan coa busca.')->assertSee('Limpar filtros');
        $this->get(route('aulas.index', ['busca' => ['aula']]))
            ->assertRedirect(route('aulas.index'))->assertSessionHasErrors('busca');

        $this->flushSession();
        $this->entrar('ADMIN');
        $this->get(route('aulas.index', ['busca' => 'Laboratorio']))
            ->assertOk()->assertSee('A_01')->assertSee('B-02');
    }

    private function entrar(string $rol): Usuario
    {
        $usuario = Usuario::factory()->create(['rol' => $rol, 'activo' => true]);
        $this->actingAs($usuario);

        return $usuario;
    }

    private function aula(string $codigo, bool $activo = true): Aula
    {
        return Aula::create(['codigo' => $codigo, 'nome' => $codigo, 'activo' => $activo]);
    }

    private function equipamento(Aula $aula, string $codigo, array $datos = []): Equipamento
    {
        return $aula->equipamentos()->create([
            'codigo_inventario' => $codigo,
            'tipo' => 'MONITOR',
            'estado' => 'OPERATIVO',
            ...$datos,
        ]);
    }
}
