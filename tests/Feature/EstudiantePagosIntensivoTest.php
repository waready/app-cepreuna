<?php

namespace Tests\Feature;

use App\Http\Controllers\Estudiante\HorarioController;
use App\Models\Estudiante;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EstudiantePagosIntensivoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'logging.default' => 'stderr',
            'database.default' => 'pagos_test',
            'database.connections.pagos_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'services.pago_archivos.url' => 'https://central.test/api',
            'services.pago_archivos.token' => 'prueba-local',
        ]);
        foreach ([
            'periodos (id integer primary key, codigo text, estado text, es_actual integer)',
            'estudiantes (id integer primary key, nro_documento text, colegios_id integer)',
            'colegios (id integer primary key, tipo_colegios_id integer)',
            'tipo_colegios (id integer primary key)',
            'inscripciones (id integer primary key, estudiantes_id integer, periodos_id integer, estado text, matricula text, modalidad text, tipo_estudiante text)',
            'cronograma_pagos (periodos_id integer, nro_cuota integer, inicio text, fin text, estado text)',
            'tarifa_estudiantes (estudiantes_id integer, periodos_id integer, nro_cuota integer, monto real, pagado real, mora real)',
            'tarifas (periodos_id integer, modalidad text, tipo_estudiante text, tipo_colegios_id integer, estado text, concepto_pagos_id integer, importe real)',
            'pagos (id integer primary key, fecha text)',
            'inscripcion_pagos (id integer primary key, inscripciones_id integer, pagos_id integer, periodos_id integer, estado text, concepto_pagos_id integer, monto real, created_at text)',
        ] as $schema) {
            DB::statement('create table '.$schema);
        }
        DB::statement("insert into periodos values (10, '2027-INTENSIVO', '1', 1), (11, '2027-I', '1', 0)");
        DB::statement("insert into estudiantes values (1, '00000000', 1)");
        DB::statement('insert into colegios values (1, 2)');
        DB::statement("insert into inscripciones values (1, 1, 10, '1', '1', '1', '1'), (2, 1, 11, '1', '1', '1', '1')");
        DB::statement("insert into cronograma_pagos values (10, 0, '2027-01-04', '2027-01-22', '0'), (10, 1, null, '2027-02-20', '0'), (10, 2, null, '2027-03-20', '0'), (11, 0, '2027-03-15', '2027-03-27', '1')");
        DB::statement("insert into tarifas values (10, '1', '1', 2, '1', 1, 270), (10, '1', '1', 2, '1', 2, 270), (10, '1', '1', 1, '1', 1, 340), (10, '1', '1', 1, '1', 2, 340), (11, '1', '1', 2, '1', 1, 200), (11, '1', '1', 2, '1', 2, 250)");
        $this->withoutMiddleware()->actingAs(Estudiante::findOrFail(1), 'estudiante');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_intensive_payments_follow_the_lima_dates_even_without_an_active_schedule_row(): void
    {
        DB::statement("insert into pagos values (1, '2027-01-15')");
        DB::statement("insert into inscripcion_pagos values (1, 1, 1, 10, '1', 1, 270, '2027-01-15'), (2, 1, null, 11, '1', 2, 270, '2027-01-16'), (3, 1, null, 10, '0', 2, 270, '2027-01-16')");

        Carbon::setTestNow(Carbon::parse('2027-02-20 04:59:59', 'UTC'));
        $this->pago()->assertOk()
            ->assertJsonPath('props.data.intensivo', true)
            ->assertJsonPath('props.data.deuda', '0.00')
            ->assertJsonCount(3, 'props.data.tarifario')
            ->assertJsonPath('props.data.tarifario.1.vence', '20/02/2027')
            ->assertJsonPath('props.data.tarifario.2.vence', '20/03/2027')
            ->assertJsonPath('props.data.tarifario.1.monto', '270.00');

        Carbon::setTestNow(Carbon::parse('2027-02-20 05:00:00', 'UTC'));
        $this->pago()->assertOk()->assertJsonPath('props.data.deuda', '270.00');

        Carbon::setTestNow(Carbon::parse('2027-02-21 05:00:00', 'UTC'));
        $this->pago()->assertOk()->assertJsonPath('props.data.deuda', '300.00');

        DB::statement("insert into pagos values (2, '2027-02-21')");
        DB::statement("insert into inscripcion_pagos values (4, 1, 2, 10, '1', 2, 270, '2027-02-21'), (5, 1, 2, 10, '1', 3, 30, '2027-02-21')");
        $this->pago()->assertOk()->assertJsonPath('props.data.deuda', '0.00')
            ->assertJsonPath('props.data.tarifario.1.pagado', '270.00')
            ->assertJsonPath('props.data.tarifario.1.mora', '30.00');
    }

    public function test_private_tariff_and_regular_quota_counts_are_kept_separate(): void
    {
        DB::table('colegios')->update(['tipo_colegios_id' => 1]);
        $this->pago()->assertOk()->assertJsonPath('props.data.tarifario.1.monto', '340.00');

        DB::table('colegios')->update(['tipo_colegios_id' => 2]);
        DB::table('periodos')->update(['es_actual' => 0]);
        DB::table('periodos')->where('id', 11)->update(['es_actual' => 1]);
        $this->pago()->assertOk()->assertJsonPath('props.data.intensivo', false)
            ->assertJsonCount(5, 'props.data.tarifario')
            ->assertJsonPath('props.data.tarifario.4.monto', '250.00');
    }

    public function test_a_voucher_uses_only_the_authenticated_student_and_current_period(): void
    {
        Http::fake([
            'https://central.test/api/integraciones/cepre-app/pagos/validar' => Http::response(['status' => true, 'token' => 'voucher-local']),
            'https://central.test/api/integraciones/cepre-app/pagos/registrar' => Http::response(['status' => true]),
            '*' => Http::response([], 503),
        ]);
        $this->post('/estudiantes/validar-pago-cuota', [
            'estudiantes_id' => 99, 'periodos_id' => 11, 'monto' => 271,
            'fecha' => '2027-02-20', 'secuencia' => '1234567',
            'file' => UploadedFile::fake()->image('voucher.png'),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('token', 'voucher-local');
        $this->postJson('/estudiantes/registrar-pago-cuota', [
            'estudiantes_id' => 99, 'periodos_id' => 11, 'tokens' => ['voucher-local'],
        ])->assertOk()->assertJsonPath('status', true);

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/pagos/validar')
                && $request->hasHeader('X-Cepre-App-Token', 'prueba-local')
                && $request->hasFile('voucher')
                && $request->hasFile('periodos_id', '10')
                && $request->hasFile('estudiantes_id', '1');
        });
        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/pagos/registrar')
                && $request['tokens'] === ['voucher-local']
                && $request['estudiantes_id'] === 1
                && $request['periodos_id'] === 10;
        });
    }

    public function test_intensive_schedule_displays_assigned_saturday_slots_without_changing_regular_cycles(): void
    {
        $controller = new class extends HorarioController {
            public function horario(bool $intensivo)
            {
                return $this->construirTurnoHorario(
                    (object) ['id' => 1, 'denominacion' => 'Manana'],
                    [(object) ['id' => 2, 'horaInicio' => '08:00', 'horaFin' => '09:00', 'tipo' => '1']],
                    $this->diasSemana($intensivo),
                    ['6-2' => (object) ['id' => 23]]
                );
            }
        };
        $this->assertCount(5, $controller->horario(false)->dias);
        $intensivo = $controller->horario(true);
        $this->assertCount(6, $intensivo->dias);
        $this->assertSame(23, $intensivo->dias[5]->disponibilidad[0]->horario->id);
    }

    private function pago()
    {
        return $this->get('/estudiantes/pagos', ['X-Inertia' => 'true']);
    }
}
