<?php

use App\Modules\Asistencia\Livewire\DiagnosticoAsistencia;
use App\Modules\Auditoria\Livewire\Auditoria;
use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Comunicacion\Livewire\Notificaciones;
use App\Support\DbContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function eventoDeAuditoria(?int $departamento, string $evento): void
{
    DB::table('audit_logs')->insert(['occurred_at' => now(), 'department_id' => $departamento, 'event_type' => $evento, 'entity_type' => 'grades', 'entity_id' => 1, 'action' => 'update',
        'old_values' => json_encode(['score' => 5]), 'new_values' => json_encode(['score' => 6])]);
}

it('shows the department head only the events of their department', function () {
    $e = escenario();
    if (DB::connection()->getDriverName() === 'pgsql') {
        $this->markTestSkipped('En PostgreSQL los eventos los escriben los triggers; la RLS se prueba en SchemaTest.');
    }
    eventoDeAuditoria($e['dia'], 'grade.corrected.dia');
    eventoDeAuditoria($e['dcnm'], 'grade.corrected.dcnm');

    actingAs($e['jefe'])->get(route('auditoria'))->assertOk()->assertSeeText('grade.corrected.dia')->assertDontSeeText('grade.corrected.dcnm');
    actingAs($e['administrador'])->get(route('auditoria'))->assertOk()->assertSeeText(['grade.corrected.dia', 'grade.corrected.dcnm']);
});

it('CP-RF05-02 exporta a CSV los eventos filtrados dentro de su alcance', function () {
    $e = escenario();
    if (DB::connection()->getDriverName() === 'pgsql') {
        $this->markTestSkipped('En PostgreSQL los eventos los escriben los triggers; la RLS se prueba en SchemaTest.');
    }
    eventoDeAuditoria($e['dia'], 'grade.corrected.dia');
    eventoDeAuditoria($e['dcnm'], 'grade.corrected.dcnm');

    $delJefe = app(AuditoriaService::class)->exportar($e['jefe'], []);
    $filtrado = app(AuditoriaService::class)->exportar($e['administrador'], ['buscar' => 'dcnm']);

    expect(collect($delJefe['filas'])->pluck(3)->all())->toBe(['grade.corrected.dia'])
        ->and(collect($filtrado['filas'])->pluck(3)->all())->toBe(['grade.corrected.dcnm'])
        ->and($delJefe['columnas'])->toContain('Antes', 'Después');

    actingAs($e['administrador']);
    Livewire::test(Auditoria::class)->call('exportar')->assertFileDownloaded('auditoria-'.now()->format('Y-m-d').'.csv');
});

it('forbids the audit trail to coordinators', function () {
    $e = escenario();

    actingAs($e['coordinador'])->get(route('auditoria'))->assertForbidden();
});

it('shows support the rejected scans of today without coordinates', function () {
    $e = escenario();
    DbContext::system(function () use ($e) {
        $sesion = DB::table('attendance_sessions')->insertGetId(['ulid' => (string) str()->ulid(), 'section_id' => $e['seccion'], 'session_date' => now()->toDateString(), 'status' => 'closed', 'opened_by' => $e['docente']->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('attendance_scan_attempts')->insert(['session_id' => $sesion, 'student_id' => $e['estudiante']->id, 'result' => 'out_of_range', 'distance_m' => 640, 'occurred_at' => now()]);
    });
    actingAs($e['soporte']);

    Livewire::test(DiagnosticoAsistencia::class)->assertSee('Fuera del área')->assertSee('640 m')->assertSee('PRN115');
});

it('marks notifications as read', function () {
    $e = escenario();
    DbContext::system(fn () => $e['estudiante']->notifications()->create(['id' => (string) str()->uuid(), 'type' => 'Prueba', 'event_code' => 'grade.published', 'data' => ['title' => 'Notas publicadas: Parcial 1']]));
    actingAs($e['estudiante']);

    Livewire::test(Notificaciones::class)->assertSee('Notas publicadas: Parcial 1')->call('marcarTodas');

    expect($e['estudiante']->unreadNotifications()->count())->toBe(0);
});
