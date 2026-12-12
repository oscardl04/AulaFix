<?php

namespace Database\Seeders;

use App\Models\Aula;
use App\Models\Equipamento;
use App\Models\Incidencia;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoSeeder extends Seeder
{
    private const CORREO_ADMIN = 'admin@demo.aulafix.test';

    public function run(): void
    {
        $base = DB::connection();

        if (! app()->environment('local') || $base->getDriverName() !== 'mysql' || $base->getDatabaseName() !== 'aulafix') {
            throw new RuntimeException('Este seeder só se pode executar na base MySQL aulafix do entorno local.');
        }

        DB::transaction(function () {
            // Esta conta é a primeira inserción da transacción: ou se garda toda a demo ou ningunha parte.
            if (Usuario::where('email', self::CORREO_ADMIN)->exists()) {
                $this->command?->info('A demo xa está cargada. Non se modificaron os datos.');

                return;
            }

            $contrasinal = getenv('AULAFIX_DEMO_PASSWORD');

            if (! is_string($contrasinal) || strlen($contrasinal) < 12 || strlen($contrasinal) > 72) {
                throw new RuntimeException('Indica un contrasinal local de 12 a 72 bytes en AULAFIX_DEMO_PASSWORD.');
            }

            $hoxe = now()->toImmutable()->startOfDay();
            $admin = $this->conta('Aldara', 'Nogueira Paz', self::CORREO_ADMIN, 'ADMIN', $contrasinal, $hoxe);

            $tecnicos = [];
            foreach ([
                ['Brais', 'Seoane Moure', 'Redes e conectividade'],
                ['Sabela', 'Varela Leite', 'Soporte de ordenadores'],
                ['Iria', 'Loureiro Rivas', 'Equipamento audiovisual'],
                ['Xoel', 'Castro Piñeiro', 'Impresión e periféricos'],
            ] as $i => [$nome, $apelidos, $especialidade]) {
                $tecnico = $this->conta($nome, $apelidos, 'tecnico'.($i + 1).'@demo.aulafix.test', 'TECNICO', $contrasinal, $hoxe);
                $tecnico->tecnico()->create(['especialidade' => $especialidade]);
                $tecnicos[] = $tecnico;
            }

            $solicitantes = [];
            foreach ([
                ['Lúa', 'Rey Salgado'], ['Noa', 'Gómez Fariña'], ['Roi', 'Vidal Souto'], ['Sarela', 'Lamas Vidal'],
                ['Anxo', 'Martínez Fraga'], ['Uxía', 'Díaz Pardo'], ['Breixo', 'Pérez Lago'], ['Mencía', 'Gil Pereira'],
            ] as $i => [$nome, $apelidos]) {
                $solicitantes[] = $this->conta($nome, $apelidos, 'solicitante'.($i + 1).'@demo.aulafix.test', 'SOLICITANTE', $contrasinal, $hoxe);
            }

            $aulas = [];
            foreach ([
                ['Informática A', 'Edificio principal, planta baixa'],
                ['Aula multimedia', 'Edificio principal, primeira planta'],
                ['Biblioteca', 'Edificio principal, segunda planta'],
                ['Taller de tecnoloxía', 'Pavillón leste, planta baixa'],
                ['Laboratorio de ciencias', 'Pavillón oeste, primeira planta'],
                ['Aula de reserva', 'Anexo, segunda planta'],
            ] as $i => [$nome, $localizacion]) {
                $aulas[] = Aula::create([
                    'codigo' => sprintf('DEMO-A%02d', $i + 1),
                    'nome' => $nome,
                    'localizacion' => $localizacion,
                    'activo' => $i !== 5,
                ]);
            }

            $seguinteTecnico = 0;
            foreach ($this->casos() as $i => [$tipo, $titulo, $descricion, $prioridade, $estado, $observacion]) {
                $estadoEquipo = match ($estado) {
                    'RESOLTA' => 'OPERATIVO',
                    'EN_PROCESO' => 'MANTEMENTO',
                    default => 'AVERIADO',
                };
                $equipo = $this->equipo($aulas[intdiv($i, 5)], $i + 1, $tipo, $estadoEquipo, true, $hoxe);
                $data = $hoxe->subDays(31 - $i)->setTime(8 + ($i % 5), ($i % 4) * 10);
                $solicitante = $solicitantes[$i % count($solicitantes)];
                $indiceTecnico = $estado === 'EN_PROCESO' ? $seguinteTecnico++ : $i;
                $tecnico = $tecnicos[$indiceTecnico % count($tecnicos)];

                $this->incidencia($equipo, $solicitante, $admin, $tecnico, $data, $titulo, $descricion, $prioridade, $estado, $observacion);
            }

            foreach (['ORDENADOR', 'PORTATIL', 'MONITOR', 'IMPRESORA', 'OUTRO'] as $i => $tipo) {
                $this->equipo($aulas[5], 26 + $i, $tipo, $i === 4 ? 'MANTEMENTO' : 'OPERATIVO', $i < 2, $hoxe);
            }

            $this->command?->info('Datos de demostración cargados.');
        });
    }

    private function conta(string $nome, string $apelidos, string $email, string $rol, string $contrasinal, CarbonImmutable $hoxe): Usuario
    {
        return Usuario::create([
            'nome' => $nome,
            'apelidos' => $apelidos,
            'email' => $email,
            'rol' => $rol,
            'activo' => true,
            'contrasinal_hash' => Hash::make($contrasinal),
            'data_alta' => $hoxe->subDays(120),
        ]);
    }

    private function equipo(Aula $aula, int $numero, string $tipo, string $estado, bool $activo, CarbonImmutable $hoxe): Equipamento
    {
        [$marca, $modelo] = match ($tipo) {
            'ORDENADOR' => ['Lenovo', 'ThinkCentre M70q'],
            'PORTATIL' => ['Dell', 'Latitude 5440'],
            'MONITOR' => ['Philips', '243V7'],
            'PROXECTOR' => ['Epson', 'EB-FH52'],
            'IMPRESORA' => ['Brother', 'HL-L5210DN'],
            'OUTRO' => ['TP-Link', 'TL-SG108'],
        };

        return $aula->equipamentos()->create([
            'codigo_inventario' => sprintf('DEMO-EQ-%03d', $numero),
            'tipo' => $tipo,
            'marca' => $marca,
            'modelo' => $modelo,
            'numero_serie' => $numero % 5 === 0 ? null : sprintf('AF-DEMO-26-%04d', $numero),
            'estado' => $estado,
            'activo' => $activo,
            'data_alta' => $hoxe->subDays(90),
        ]);
    }

    private function incidencia(
        Equipamento $equipo,
        Usuario $solicitante,
        Usuario $admin,
        Usuario $tecnico,
        CarbonImmutable $data,
        string $titulo,
        string $descricion,
        string $prioridade,
        string $estado,
        string $observacion,
    ): void {
        $incidencia = $solicitante->incidenciasCreadas()->create([
            'titulo' => $titulo,
            'descripcion' => $descricion,
            'prioridade' => $prioridade,
            'estado' => 'PENDENTE',
            'id_equipo' => $equipo->id_equipo,
            'data_creacion' => $data,
            'data_actualizacion' => $data,
        ]);

        $this->evento($incidencia, $solicitante, $data, 'CREACION', 'Rexistrouse a incidencia.', ['estado_novo' => 'PENDENTE']);

        if ($estado === 'PENDENTE') {
            $dataNota = $data->addHours(2);
            $this->evento($incidencia, $solicitante, $dataNota, 'OBSERVACION', $observacion);
            $incidencia->update(['data_actualizacion' => $dataNota]);

            return;
        }

        $dataAsignacion = $data->addHour();
        $asignacion = $incidencia->asignacions()->create([
            'id_tecnico' => $tecnico->id_usuario,
            'id_asignador' => $admin->id_usuario,
            'data_asignacion' => $dataAsignacion,
        ]);
        $nome = $tecnico->nome.' '.$tecnico->apelidos;
        $this->evento($incidencia, $admin, $dataAsignacion, 'ASIGNACION', "Asignouse a incidencia a {$nome}.");
        $this->evento($incidencia, $tecnico, $data->addHours(2), 'CAMBIO_ESTADO', 'Comezou a revisión do equipamento.', [
            'estado_anterior' => 'PENDENTE',
            'estado_novo' => 'EN_PROCESO',
        ]);

        $dataNota = $data->addHours(3);
        $this->evento($incidencia, $tecnico, $dataNota, 'OBSERVACION', $observacion);
        $incidencia->update(['estado' => 'EN_PROCESO', 'data_actualizacion' => $dataNota]);

        if ($estado === 'RESOLTA') {
            $dataResolucion = $data->addDay();
            $dataFin = $dataResolucion->addMinutes(15);
            $this->evento($incidencia, $tecnico, $dataResolucion, 'CAMBIO_ESTADO', 'Confirmouse que o equipamento funciona correctamente.', [
                'estado_anterior' => 'EN_PROCESO',
                'estado_novo' => 'RESOLTA',
            ]);
            $asignacion->update(['data_fin' => $dataFin]);
            $this->evento($incidencia, $admin, $dataFin, 'DESASIGNACION', "Pechouse a asignación de {$nome}.");
            $incidencia->update([
                'estado' => 'RESOLTA',
                'data_resolucion' => $dataResolucion,
                'data_actualizacion' => $dataFin,
            ]);
        }
    }

    private function evento(
        Incidencia $incidencia,
        Usuario $autor,
        CarbonImmutable $data,
        string $tipo,
        string $descricion,
        array $estados = [],
    ): void {
        $incidencia->eventos()->create([
            'id_autor' => $autor->id_usuario,
            'tipo' => $tipo,
            'descripcion' => $descricion,
            'data_evento' => $data,
            ...$estados,
        ]);
    }

    private function casos(): array
    {
        // Tipo de equipamento, título, descrición, prioridade, estado e observación.
        return [
            ['ORDENADOR', 'O ordenador do profesorado non arranca', 'Ao premer o botón non se acende ningunha luz.', 'CRITICA', 'PENDENTE', 'Probouse outra toma de corrente e segue igual.'],
            ['PORTATIL', 'O portátil perde a wifi', 'A conexión cae varias veces durante a clase.', 'ALTA', 'EN_PROCESO', 'Reproduciuse o corte e está en revisión o controlador de rede.'],
            ['MONITOR', 'O monitor queda en negro', 'A pantalla apágase aínda que o ordenador segue funcionando.', 'MEDIA', 'RESOLTA', 'Substituíuse o cable de vídeo; a imaxe mantense estable.'],
            ['PROXECTOR', 'O proxector non detecta HDMI', 'A entrada HDMI mostra a mensaxe de que non hai sinal.', 'ALTA', 'EN_PROCESO', 'Probouse outro cable; queda por comprobar a toma da parede.'],
            ['IMPRESORA', 'A impresora non colle papel', 'Os folios quedan na bandexa e aparece un aviso de atasco.', 'BAIXA', 'RESOLTA', 'Limpáronse os roletes e imprimíronse cinco follas de proba.'],
            ['PROXECTOR', 'A imaxe vese moi escura', 'Os textos non se distinguen coas luces da aula acesas.', 'MEDIA', 'RESOLTA', 'Axustouse o brillo e limpouse a lente.'],
            ['ORDENADOR', 'O equipo da mesa non ten rede', 'A conexión por cable non recibe enderezo IP.', 'ALTA', 'PENDENTE', 'O resto dos postos da aula si teñen conexión.'],
            ['PORTATIL', 'A batería non carga', 'A porcentaxe non aumenta co cargador conectado.', 'MEDIA', 'EN_PROCESO', 'Está en proba cun cargador compatible.'],
            ['OUTRO', 'O conmutador de rede reiníciase', 'As luces do conmutador apáganse e todos os postos perden conexión.', 'CRITICA', 'EN_PROCESO', 'Illouse o conmutador para revisar a súa alimentación.'],
            ['MONITOR', 'A pantalla pestanexa', 'A imaxe pestanexa cando se move lixeiramente a pantalla.', 'MEDIA', 'RESOLTA', 'Fixouse o conector e comprobouse a imaxe durante media hora.'],
            ['IMPRESORA', 'Os traballos quedan na cola', 'A impresora está acesa, pero os documentos non saen.', 'ALTA', 'RESOLTA', 'Restableceuse a cola e verificouse a impresión desde dous postos.'],
            ['ORDENADOR', 'O posto de consulta reiníciase só', 'O equipo reiníciase ao abrir varias pestanas.', 'ALTA', 'EN_PROCESO', 'Iniciouse unha comprobación da memoria.'],
            ['PORTATIL', 'O teclado do portátil falla', 'As teclas da primeira fila non responden.', 'MEDIA', 'PENDENTE', 'Un teclado USB funciona como solución provisional.'],
            ['MONITOR', 'O monitor non mantén a resolución', 'Ao reiniciar aparecen bandas negras nas marxes.', 'BAIXA', 'RESOLTA', 'Gardouse a resolución correcta e verificouse tras reiniciar.'],
            ['OUTRO', 'Un porto de rede non enlaza', 'Un dos portos do conmutador non acende a luz de enlace.', 'MEDIA', 'PENDENTE', 'O posto funciona ao utilizar outro porto.'],
            ['ORDENADOR', 'O equipo tarda en iniciar sesión', 'O escritorio tarda varios minutos en aparecer.', 'BAIXA', 'PENDENTE', 'A demora prodúcese tamén na primeira sesión do día.'],
            ['PORTATIL', 'A webcam non aparece', 'O navegador non detecta a cámara para a videoconferencia.', 'MEDIA', 'RESOLTA', 'Actualizouse o controlador e comprobouse a cámara nunha chamada.'],
            ['PROXECTOR', 'O proxector apágase aos poucos minutos', 'Aparece un aviso de temperatura antes de apagarse.', 'CRITICA', 'PENDENTE', 'Deixouse apagado para evitar máis quecemento.'],
            ['IMPRESORA', 'As copias saen con raias', 'Nas marxes das follas aparecen marcas verticais.', 'MEDIA', 'RESOLTA', 'Substituíuse o consumible e a páxina de proba saíu limpa.'],
            ['MONITOR', 'A pantalla mostra cores alteradas', 'O fondo vese verdoso independentemente da aplicación.', 'BAIXA', 'EN_PROCESO', 'A cor mellora con outro cable; queda por revisar o conector.'],
            ['ORDENADOR', 'O ordenador queda na pantalla de inicio', 'O sistema non chega á pantalla de acceso.', 'CRITICA', 'EN_PROCESO', 'Estase a comprobar o disco desde a ferramenta de diagnóstico.'],
            ['PROXECTOR', 'Non se pode enfocar a proxección', 'O texto vese borroso, mesmo ao axustar o enfoque.', 'MEDIA', 'PENDENTE', 'A incidencia repítese con dous portátiles diferentes.'],
            ['PORTATIL', 'O portátil non detecta a rede da aula', 'A rede do centro non aparece na lista de redes.', 'ALTA', 'RESOLTA', 'Restableceuse o adaptador sen fíos e repetiuse a conexión ao reiniciar.'],
            ['IMPRESORA', 'A impresora imprime a páxina baleira', 'O documento sae sen texto aínda que hai papel e tóner.', 'ALTA', 'EN_PROCESO', 'A páxina interna de proba tamén sae baleira.'],
            ['OUTRO', 'A conexión corta ao engadir outro equipo', 'Ao ocupar o último porto do conmutador pérdese a conexión nos postos.', 'CRITICA', 'PENDENTE', 'Desconectouse ese posto e a rede volveu funcionar.'],
        ];
    }
}
