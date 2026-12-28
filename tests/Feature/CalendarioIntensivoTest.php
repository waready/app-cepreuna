<?php

namespace Tests\Feature;

use App\Http\Controllers\Docente\HorarioController;
use App\Http\Controllers\Estudiante\AsistenciaController;
use App\Http\Controllers\Estudiante\VideosSemanalesController;
use App\Models\Estudiante;
use App\Models\Periodo;
use App\Services\CalendarioIntensivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CalendarioIntensivoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'calendario',
            'database.connections.calendario' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'logging.default' => 'stderr',
        ]);
        DB::statement('create table periodos (id integer primary key, codigo text, estado text, es_actual integer)');
        DB::statement("insert into periodos values (1,'2027-INTENSIVO','activo',1),(2,'2027-I','activo',0)");
    }

    public function test_docente_ve_el_sabado_y_el_ultimo_bloque_solo_en_intensivo(): void
    {
        $horario = new class extends HorarioController {
            public function turno($periodo)
            {
                $bloque = (object) ['id' => 7, 'horaInicio' => '12:20', 'horaFin' => '13:10', 'tipo' => 1];
                return $this->construirTurnoHorario(
                    (object) ['id' => 1, 'denominacion' => 'Mañana'],
                    $this->diasSemana($periodo->esIntensivoVirtual()), [1 => [$bloque]], ['6-7' => 'curso']
                );
            }
        };
        $dias = $horario->turno(Periodo::actual())->dias;
        $this->assertCount(6, $dias);
        $this->assertSame('curso', $dias[5]->disponibilidad[0]->horario);
        $this->assertCount(5, $horario->turno(Periodo::findOrFail(2))->dias);
        $this->assertSame(1, CalendarioIntensivo::semana(new \DateTime('2027-01-30')));
        $this->assertSame(8, CalendarioIntensivo::semana(new \DateTime('2027-03-20')));
        $this->expectException(ValidationException::class);
        CalendarioIntensivo::semana(new \DateTime('2027-01-31'));
    }

    public function test_el_alumno_solo_ve_su_asistencia_del_periodo_vigente(): void
    {
        foreach ([
            'estudiantes (id integer primary key, nro_documento text)',
            'matriculas (id integer primary key, estudiantes_id integer, grupo_aulas_id integer, periodos_id integer)',
            'asistencia_estudiante_detalles (id integer primary key, asistencia_estudiantes_id integer, estudiantes_id integer, estado text)',
            'asistencia_estudiantes (id integer primary key, grupo_aulas_id integer, fecha text)',
            'grupo_aulas (id integer primary key, periodos_id integer)',
            'carga_academicas (id integer primary key, grupo_aulas_id integer, periodos_id integer)',
            'horarios (carga_academicas_id integer, plantilla_horarios_id integer, periodos_id integer)',
            'plantilla_horarios (id integer primary key, hora_inicio text, hora_fin text)',
        ] as $tabla) {
            DB::statement('create table '.$tabla);
        }
        DB::statement("insert into estudiantes values (9,'00000000')");
        DB::statement('insert into matriculas values (1,9,1,1),(2,9,2,2)');
        DB::statement('insert into grupo_aulas values (1,1),(2,2)');
        DB::statement("insert into asistencia_estudiantes values (1,1,'2027-03-20'),(2,2,'2027-04-05')");
        DB::statement("insert into asistencia_estudiante_detalles values (1,1,9,'1'),(2,2,9,'3'),(3,1,8,'2')");
        DB::statement('insert into carga_academicas values (1,1,1)');
        DB::statement('insert into horarios values (1,1,1)');
        DB::statement("insert into plantilla_horarios values (1,'07:00:00','13:10:00')");
        $this->actingAs(Estudiante::findOrFail(9), 'estudiante');
        $controller = new AsistenciaController();
        $lista = $controller->getAsistencia()->getData(true)['asistencias'];
        $this->assertCount(1, $lista);
        $this->assertSame('2027-03-20 13:10:00', $lista[0]['end']);
        $this->assertSame('Presente', $lista[0]['title']);
        DB::statement('update periodos set es_actual = (id = 2)');
        $regular = $controller->getAsistencia()->getData(true)['asistencias'];
        $this->assertSame(['2027-04-05'], array_column($regular, 'fecha'));
    }

    public function test_videos_no_se_mezclan_al_cambiar_de_ciclo(): void
    {
        $request = Request::create('/');
        $request->headers->set('X-Inertia', 'true');
        $controller = new VideosSemanalesController();
        config(['reforzamiento.grupos.quimica.semanas.1.video' => 'https://example.test/regular']);
        $datos = fn () => $controller->reforzamiento()->toResponse($request)->getData(true)['props']['data'];
        $intensivo = $datos();
        $this->assertSame(8, $intensivo['totalSemanas']);
        $this->assertStringNotContainsString('https://example.test/regular', json_encode($intensivo));
        DB::statement('update periodos set es_actual = (id = 2)');
        $regular = $datos();
        $this->assertSame(4, $regular['totalSemanas']);
        $this->assertStringContainsString('https://example.test/regular', json_encode($regular, JSON_UNESCAPED_SLASHES));
    }
}
