<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModeloRelacionalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_o_usuario_garda_o_contrasinal_como_hash_e_ocultao(): void
    {
        $contrasinal = Str::random(32);
        $usuario = Usuario::factory()->create(['contrasinal_hash' => $contrasinal])->refresh();

        $this->assertSame('SOLICITANTE', $usuario->rol);
        $this->assertTrue($usuario->activo);
        $this->assertNotNull($usuario->data_alta);
        $this->assertSame('contrasinal_hash', $usuario->getAuthPasswordName());
        $this->assertTrue(Hash::check($contrasinal, $usuario->getAuthPassword()));
        $this->assertArrayNotHasKey('contrasinal_hash', $usuario->toArray());
    }

    public function test_as_relacions_conservan_o_historial_da_incidencia(): void
    {
        $aula = Aula::create(['codigo' => 'A01', 'nome' => 'Informática']);
        $equipo = $aula->equipamentos()->create([
            'codigo_inventario' => 'EQ-01',
            'tipo' => 'ORDENADOR',
            'estado' => 'AVERIADO',
        ]);
        $creador = Usuario::factory()->create();
        $usuarioTecnico = Usuario::factory()->create(['rol' => 'TECNICO']);
        $tecnico = $usuarioTecnico->tecnico()->create();

        $incidencia = $creador->incidenciasCreadas()->create([
            'titulo' => 'O ordenador non acende',
            'descripcion' => 'Non responde ao botón de acendido.',
            'prioridade' => 'ALTA',
            'id_equipo' => $equipo->id_equipo,
        ])->refresh();

        $asignacion = $incidencia->asignacions()->create([
            'id_tecnico' => $tecnico->id_usuario,
            'id_asignador' => $creador->id_usuario,
        ]);
        $asignacion->update(['data_fin' => now()]);

        $evento = $incidencia->eventos()->create([
            'id_autor' => $creador->id_usuario,
            'tipo' => 'CREACION',
            'descripcion' => 'Rexistro da incidencia.',
        ]);

        $this->assertSame('PENDENTE', $incidencia->estado);
        $this->assertTrue($incidencia->creador->is($creador));
        $this->assertTrue($incidencia->equipo->aula->is($aula));
        $this->assertTrue($tecnico->usuario->is($usuarioTecnico));
        $this->assertTrue($incidencia->tecnicos()->sole()->is($tecnico));
        $this->assertTrue($tecnico->incidencias()->sole()->is($incidencia));
        $this->assertTrue($asignacion->asignador->is($creador));
        $this->assertNotNull($asignacion->refresh()->data_fin);
        $this->assertTrue($evento->autor->is($creador));
    }

    public function test_non_se_pode_eliminar_unha_aula_con_equipamentos(): void
    {
        $aula = Aula::create(['codigo' => 'A02', 'nome' => 'Tecnoloxía']);
        $aula->equipamentos()->create([
            'codigo_inventario' => 'EQ-02',
            'tipo' => 'MONITOR',
            'estado' => 'OPERATIVO',
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');

        $aula->delete();
    }
}
