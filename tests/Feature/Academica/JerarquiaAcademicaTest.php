<?php

use App\Modules\Academica\Livewire\CargaAcademica;
use App\Modules\Academica\Services\CargaAcademicaService;
use App\Modules\Academica\Services\MatriculaService;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/**
 * Carga académica y matrícula según la jerarquía de roles (ADR-037): el Jefe asigna docentes y cambia el cupo
 * en su departamento; Soporte matricula en cualquier sección.
 */
function docenteDe(int $departamento): int
{
    $docente = usuarioCon('docente');
    DbContext::system(fn () => DB::table('teacher_profiles')->insert(['user_id' => $docente->id, 'department_id' => $departamento, 'created_at' => now(), 'updated_at' => now()]));

    return $docente->id;
}

it('CP-RF08-04 lets the head assign teachers only to sections of their department', function () {
    $e = escenario();
    $docente = docenteDe($e['dia']);
    $carga = app(CargaAcademicaService::class);
    actingAs($e['jefe']);

    $carga->asignarDocente($e['jefe'], $e['seccion'], $docente, false);

    $this->assertDatabaseHas('teaching_assignments', ['section_id' => $e['seccion'], 'teacher_id' => $docente, 'ended_at' => null]);
    expect(fn () => $carga->asignarDocente($e['jefe'], $e['otra'], $docente))->toThrow(AuthorizationException::class);
    $this->assertDatabaseMissing('teaching_assignments', ['section_id' => $e['otra'], 'teacher_id' => $docente]);
});

it('CP-RF08-04 shows the head the sections of their department without creating or scheduling them', function () {
    $e = escenario();

    actingAs($e['jefe'])->get(route('carga-academica'))->assertOk()->assertSeeText(['PRN115', 'Asignar docente', 'Cupo'])->assertDontSeeText(['MAT115', 'Nueva sección']);
    expect(fn () => app(CargaAcademicaService::class)->crearSeccion($e['jefe'], $e['periodo'], $e['prn'], '02', 40))->toThrow(AuthorizationException::class);
});

it('CP-RF08-05 lets the head change the capacity of a section of their department', function () {
    $e = escenario();
    $carga = app(CargaAcademicaService::class);
    actingAs($e['jefe']);

    $carga->cambiarCupo($e['jefe'], $e['seccion'], 55);

    expect(DB::table('sections')->where('id', $e['seccion'])->value('max_capacity'))->toBe(55)
        ->and(fn () => $carga->cambiarCupo($e['jefe'], $e['otra'], 55))->toThrow(AuthorizationException::class)
        ->and(DB::table('sections')->where('id', $e['otra'])->value('max_capacity'))->toBe(40);
});

it('CP-RF08-05 rejects a capacity below the active enrollments or the section minimum', function () {
    $e = escenario();
    $estudiantes = [usuarioCon('estudiante'), usuarioCon('estudiante')];
    DbContext::system(function () use ($e, $estudiantes) {
        DB::table('sections')->where('id', $e['seccion'])->update(['min_capacity' => 5]);
        foreach ($estudiantes as $estudiante) {
            DB::table('enrollments')->insert(['student_id' => $estudiante->id, 'section_id' => $e['seccion'], 'period_id' => $e['periodo'], 'subject_id' => $e['prn'],
                'status' => 'active', 'enrolled_via' => 'admin', 'enrolled_by' => $e['administrador']->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    });
    actingAs($e['jefe']);

    Livewire::test(CargaAcademica::class)->call('abrirCupo', $e['seccion'])->set('cupoNuevo', 4)->call('cambiarCupo')->assertHasErrors('cupoNuevo');
    expect(fn () => app(CargaAcademicaService::class)->cambiarCupo($e['jefe'], $e['seccion'], 2))
        ->toThrow(ValidationException::class, 'Hay 3 estudiantes inscritos: el cupo no puede ser menor.')
        ->and(DB::table('sections')->where('id', $e['seccion'])->value('max_capacity'))->toBe(40);
});

it('CP-RF08-05 does not let the coordinator change the capacity', function () {
    $e = escenario();
    actingAs($e['coordinador']);

    expect(fn () => app(CargaAcademicaService::class)->cambiarCupo($e['coordinador'], $e['seccion'], 55))->toThrow(AuthorizationException::class);
});

it('CP-RF09-11 lets technical support enroll a student in any section', function () {
    $e = escenario();
    // MAT115 entra al plan ISI: la matrícula solo acepta asignaturas del plan de la carrera (CP-RF09-14).
    DbContext::system(fn () => DB::table('career_subjects')->insert(['study_plan_id' => $e['plan'], 'subject_id' => $e['mat'], 'cycle' => 1]));
    actingAs($e['soporte']);

    $matricula = app(MatriculaService::class)->inscribir($e['soporte'], $e['estudiante']->id, $e['otra']);

    $this->assertDatabaseHas('enrollments', ['id' => $matricula, 'student_id' => $e['estudiante']->id, 'section_id' => $e['otra'], 'enrolled_by' => $e['soporte']->id, 'status' => 'active']);
});

it('CP-RF08-04 does not let the head remove teachers or schedule sections outside their reach', function () {
    $e = escenario();
    $ajeno = docenteDe($e['dcnm']);
    DbContext::system(fn () => DB::table('teaching_assignments')->insert(['section_id' => $e['otra'], 'teacher_id' => $ajeno, 'is_responsible' => true, 'started_at' => '2026-07-01', 'created_at' => now(), 'updated_at' => now()]));
    $carga = app(CargaAcademicaService::class);
    actingAs($e['jefe']);

    expect(fn () => $carga->quitarDocente($e['jefe'], $e['otra'], $ajeno))->toThrow(AuthorizationException::class)
        ->and(fn () => $carga->agregarHorario($e['jefe'], $e['seccion'], 2, '09:00', '10:40', null))->toThrow(AuthorizationException::class);
    $this->assertDatabaseHas('teaching_assignments', ['section_id' => $e['otra'], 'teacher_id' => $ajeno, 'ended_at' => null]);
    expect(DB::table('section_schedules')->where('section_id', $e['seccion'])->count())->toBe(1);
});

it('CP-RF08-05 rejects a capacity outside 1 to 200 in the service', function () {
    $e = escenario();
    actingAs($e['jefe']);

    expect(fn () => app(CargaAcademicaService::class)->cambiarCupo($e['jefe'], $e['seccion'], 201))->toThrow(ValidationException::class, 'El cupo debe estar entre 1 y 200.');
});
