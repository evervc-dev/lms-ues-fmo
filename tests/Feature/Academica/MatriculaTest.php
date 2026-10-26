<?php

use App\Models\User;
use App\Modules\Academica\Events\MatriculaCambiada;
use App\Modules\Academica\Livewire\ClavesMatricula;
use App\Modules\Academica\Livewire\Matricula;
use App\Modules\Academica\Services\MatriculaService;
use App\Modules\Comunicacion\Notifications\Aviso;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/*
| Matrícula (RF09) y auto-matrícula con clave (RF29). Se valida el choque de horario y el cupo, no los
| prerrequisitos (ADR-030), y cada rol inscribe solo en su ámbito (ADR-037, Matriz RBAC).
*/

function matricula(): MatriculaService
{
    return app(MatriculaService::class);
}

/** Un estudiante activo de ISI (Plan 25) todavía sin matrículas. */
function matriculaEstudianteNuevo(array $e): int
{
    $estudiante = usuarioCon('estudiante');
    DbContext::system(fn () => DB::table('student_careers')->insert(['student_id' => $estudiante->id, 'career_id' => $e['isi'], 'study_plan_id' => $e['plan'],
        'current_cycle' => 1, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]));

    return $estudiante->id;
}

/**
 * Una asignatura de ISI (Plan 25) con una sección abierta los lunes a la hora indicada.
 *
 * @return array{asignatura: int, seccion: int}
 */
function matriculaOtraMateria(array $e, string $codigo, string $inicio, string $fin, int $cupo = 40): array
{
    return DbContext::system(function () use ($e, $codigo, $inicio, $fin, $cupo) {
        $asignatura = DB::table('subjects')->insertGetId(['code' => $codigo, 'name' => 'Materia '.$codigo, 'credits' => 4, 'department_id' => $e['dia'], 'created_at' => now(), 'updated_at' => now()]);
        DB::table('career_subjects')->insert(['study_plan_id' => $e['plan'], 'subject_id' => $asignatura, 'cycle' => 1]);
        $seccion = DB::table('sections')->insertGetId(['ulid' => (string) str()->ulid(), 'period_id' => $e['periodo'], 'subject_id' => $asignatura, 'code' => '01',
            'max_capacity' => $cupo, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('section_schedules')->insert(['section_id' => $seccion, 'period_id' => $e['periodo'], 'weekday' => 1, 'start_time' => $inicio, 'end_time' => $fin,
            'created_at' => now(), 'updated_at' => now()]);

        return ['asignatura' => $asignatura, 'seccion' => $seccion];
    });
}

/** Clave vigente de una asignatura, generada por el Coordinador. */
function matriculaClave(array $e, int $asignatura): string
{
    actingAs($e['coordinador']);

    return matricula()->generarClave($e['coordinador'], $asignatura);
}

it('CP-RF09-02 rechaza la sección que choca en horario con otra matrícula activa del estudiante', function () {
    $e = escenario();
    $choca = matriculaOtraMateria($e, 'BDD115', '08:00', '09:40');
    actingAs($e['coordinador']);

    expect(fn () => matricula()->inscribir($e['coordinador'], $e['estudiante']->id, $choca['seccion']))
        ->toThrow(ValidationException::class, 'Choca con el horario de PRN115 · 01');

    expect(DB::table('enrollments')->where('section_id', $choca['seccion'])->exists())->toBeFalse();
});

it('CP-RF09-03 matricula aunque el estudiante no tenga aprobado el prerrequisito', function () {
    $e = escenario();
    $materia = matriculaOtraMateria($e, 'BDD115', '13:00', '14:40');
    DbContext::system(fn () => DB::table('subject_prerequisites')->insert(['subject_id' => $materia['asignatura'], 'prerequisite_id' => $e['mat']]));
    actingAs($e['coordinador']);

    matricula()->inscribir($e['coordinador'], $e['estudiante']->id, $materia['seccion']);

    expect(DB::table('enrollments')->where('student_id', $e['estudiante']->id)->where('section_id', $materia['seccion'])->value('status'))->toBe('active');
});

it('CP-RF09-04 el docente y el jefe inscriben solo en su ámbito', function (string $rol) {
    $e = escenario();
    $estudiante = matriculaEstudianteNuevo($e);
    actingAs($e[$rol]);

    matricula()->inscribir($e[$rol], $estudiante, $e['seccion']);

    expect(DB::table('enrollments')->where('student_id', $estudiante)->where('section_id', $e['seccion'])->value('enrolled_by'))->toBe($e[$rol]->id)
        ->and(fn () => matricula()->inscribir($e[$rol], $estudiante, $e['otra']))->toThrow(AuthorizationException::class);

    expect(DB::table('enrollments')->where('student_id', $estudiante)->where('section_id', $e['otra'])->exists())->toBeFalse();
})->with(['docente', 'jefe']);

it('CP-RF09-04 el estudiante no inscribe a otros', function () {
    $e = escenario();
    $estudiante = matriculaEstudianteNuevo($e);

    expect(fn () => matricula()->inscribir($e['estudiante'], $estudiante, $e['seccion']))->toThrow(AuthorizationException::class);
});

it('CP-RF29-02 informa que ninguna sección tiene cupo o que chocan, y no matricula', function () {
    $e = escenario();
    $llena = matriculaOtraMateria($e, 'BDD115', '13:00', '14:40', cupo: 1);
    $choca = DbContext::system(function () use ($e, $llena) {
        $estudiante = matriculaEstudianteNuevo($e);
        DB::table('enrollments')->insert(['student_id' => $estudiante, 'section_id' => $llena['seccion'], 'period_id' => $e['periodo'], 'subject_id' => $llena['asignatura'],
            'status' => 'active', 'enrolled_via' => 'admin', 'enrolled_by' => $e['coordinador']->id, 'created_at' => now(), 'updated_at' => now()]);
        $seccion = DB::table('sections')->insertGetId(['ulid' => (string) str()->ulid(), 'period_id' => $e['periodo'], 'subject_id' => $llena['asignatura'], 'code' => '02',
            'max_capacity' => 40, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('section_schedules')->insert(['section_id' => $seccion, 'period_id' => $e['periodo'], 'weekday' => 1, 'start_time' => '07:30', 'end_time' => '09:00',
            'created_at' => now(), 'updated_at' => now()]);

        return $seccion;
    });
    $clave = matriculaClave($e, $llena['asignatura']);
    actingAs($e['estudiante']);

    $opciones = matricula()->seccionesPorClave($e['estudiante'], $clave)['secciones']->keyBy('id');

    expect($opciones[$llena['seccion']]->llena)->toBeTrue()
        ->and($opciones[$choca]->choque)->toBe('PRN115 · 01')
        ->and(fn () => matricula()->automatricular($e['estudiante'], $clave, $choca))->toThrow(ValidationException::class, 'Choca con el horario');

    expect(DB::table('enrollments')->where('student_id', $e['estudiante']->id)->where('subject_id', $llena['asignatura'])->exists())->toBeFalse();
});

it('CP-RF29-04 rechaza la sección llena aunque la clave sea correcta', function () {
    $e = escenario();
    $materia = matriculaOtraMateria($e, 'BDD115', '13:00', '14:40', cupo: 1);
    DbContext::system(fn () => DB::table('enrollments')->insert(['student_id' => matriculaEstudianteNuevo($e), 'section_id' => $materia['seccion'], 'period_id' => $e['periodo'],
        'subject_id' => $materia['asignatura'], 'status' => 'active', 'enrolled_via' => 'admin', 'enrolled_by' => $e['coordinador']->id, 'created_at' => now(), 'updated_at' => now()]));
    $clave = matriculaClave($e, $materia['asignatura']);
    actingAs($e['estudiante']);

    expect(fn () => matricula()->automatricular($e['estudiante'], $clave, $materia['seccion']))->toThrow(ValidationException::class, 'La sección está llena.');

    expect(DB::table('enrollments')->where('section_id', $materia['seccion'])->count())->toBe(1);
});

it('CP-RF29-06 la clave anterior deja de funcionar cuando el Coordinador la cambia o la desactiva', function () {
    $e = escenario();
    $materia = matriculaOtraMateria($e, 'BDD115', '13:00', '14:40');
    $anterior = matriculaClave($e, $materia['asignatura']);
    $nueva = matriculaClave($e, $materia['asignatura']);
    actingAs($e['estudiante']);

    expect(fn () => matricula()->seccionesPorClave($e['estudiante'], $anterior))->toThrow(ValidationException::class, 'no es válida')
        ->and(matricula()->seccionesPorClave($e['estudiante'], $nueva)['asignatura']->code)->toBe('BDD115');

    actingAs($e['coordinador']);
    matricula()->desactivarClave($e['coordinador'], $materia['asignatura']);
    actingAs($e['estudiante']);

    expect(fn () => matricula()->seccionesPorClave($e['estudiante'], $nueva))->toThrow(ValidationException::class, 'no es válida');
});

it('CP-RF29-06 solo el Coordinador de la carrera gestiona las claves', function (string $rol) {
    $e = escenario();
    $materia = matriculaOtraMateria($e, 'BDD115', '13:00', '14:40');

    expect(fn () => matricula()->generarClave($e[$rol], $materia['asignatura']))->toThrow(AuthorizationException::class);

    expect(DB::table('enrollment_keys')->count())->toBe(0);
})->with(['docente', 'estudiante']);

/**
 * Comprueba que al estudiante le llegó el aviso enrollment.changed con ese texto y que a nadie más del escenario.
 */
function matriculaAvisoA(array $e, int $estudiante, string $titulo, string $cuerpo): void
{
    Notification::assertSentTo(User::find($estudiante), Aviso::class, fn (Aviso $aviso) => $aviso->evento === 'enrollment.changed'
        && str_contains($aviso->titulo, $titulo) && str_contains($aviso->cuerpo, $cuerpo) && $aviso->queue === 'notificaciones');
    foreach ([$e['docente'], $e['coordinador'], $e['jefe']] as $otro) {
        Notification::assertNotSentTo($otro, Aviso::class);
    }
}

it('CP-RF09-10 avisa al estudiante cuando lo inscriben y cuando lo retiran', function () {
    Notification::fake();
    $e = escenario();
    $estudiante = matriculaEstudianteNuevo($e);
    actingAs($e['coordinador']);

    $id = matricula()->inscribir($e['coordinador'], $estudiante, $e['seccion']);
    matriculaAvisoA($e, $estudiante, 'Matrícula: PRN115-01', 'quedó registrada');

    matricula()->retirar($e['coordinador'], $id, 'Retiro voluntario.');
    matriculaAvisoA($e, $estudiante, 'Retiro de matrícula: PRN115-01', 'Motivo: Retiro voluntario.');
});

it('CP-RF09-10 avisa al estudiante cuando se aprueba o se rechaza su cambio de grupo', function (bool $aprobar) {
    Notification::fake();
    $e = escenario();
    $destino = DbContext::system(fn () => DB::table('sections')->insertGetId(['ulid' => (string) str()->ulid(), 'period_id' => $e['periodo'], 'subject_id' => $e['prn'],
        'code' => '02', 'max_capacity' => 40, 'created_at' => now(), 'updated_at' => now()]));
    $solicitud = DbContext::system(fn () => DB::table('section_change_requests')->insertGetId(['enrollment_id' => $e['matricula'], 'target_section_id' => $destino,
        'justification' => 'Trabajo por la mañana', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]));
    actingAs($e['coordinador']);

    $aprobar
        ? matricula()->aprobarCambio($e['coordinador'], $solicitud)
        : matricula()->rechazarCambio($e['coordinador'], $solicitud, 'No hay cupo en ese horario.');

    $aprobar
        ? matriculaAvisoA($e, $e['estudiante']->id, 'Cambio de grupo: PRN115-02', 'ahora está en el grupo 02')
        : matriculaAvisoA($e, $e['estudiante']->id, 'Cambio de grupo rechazado: PRN115-01', 'Motivo: No hay cupo en ese horario.');
})->with(['aprobado' => true, 'rechazado' => false]);

it('CP-RF09-10 no avisa cuando la inscripción se rechaza', function () {
    Event::fake([MatriculaCambiada::class]);
    $e = escenario();
    actingAs($e['coordinador']);

    expect(fn () => matricula()->inscribir($e['coordinador'], $e['estudiante']->id, $e['seccion']))->toThrow(ValidationException::class);

    Event::assertNotDispatched(MatriculaCambiada::class);
});

it('CP-RF29-01 con la clave ve las secciones con cupo y sin choque, elige una y queda matriculado con aviso', function () {
    Notification::fake();
    $e = escenario();
    $materia = matriculaOtraMateria($e, 'BDD115', '13:00', '14:40');
    $clave = matriculaClave($e, $materia['asignatura']);
    actingAs($e['estudiante']);

    $opcion = matricula()->seccionesPorClave($e['estudiante'], $clave)['secciones']->sole();
    expect($opcion->id)->toBe($materia['seccion'])->and($opcion->llena)->toBeFalse()->and($opcion->choque)->toBeNull();

    matricula()->automatricular($e['estudiante'], $clave, $materia['seccion']);

    expect(DB::table('enrollments')->where('student_id', $e['estudiante']->id)->where('section_id', $materia['seccion'])->value('enrolled_via'))->toBe('key');
    matriculaAvisoA($e, $e['estudiante']->id, 'Matrícula: BDD115-01', 'quedó registrada');
});

it('CP-RF09-09 bloquea la sección antes de contar el cupo, para que dos inscripciones simultáneas no tomen el último', function () {
    $e = escenario();
    $estudiante = matriculaEstudianteNuevo($e);
    actingAs($e['coordinador']);
    $consultas = [];
    DB::listen(function ($consulta) use (&$consultas) {
        $consultas[] = mb_strtolower($consulta->sql);
    });

    matricula()->inscribir($e['coordinador'], $estudiante, $e['seccion']);

    $bloqueo = collect($consultas)->search(fn (string $sql) => str_contains($sql, 'from "sections"') && str_contains($sql, 'for update'));
    $cuenta = collect($consultas)->search(fn (string $sql) => str_contains($sql, 'count(*)') && str_contains($sql, 'from "enrollments"'));
    $alta = collect($consultas)->search(fn (string $sql) => str_starts_with($sql, 'insert into "enrollments"'));
    // En PostgreSQL, SELECT … FOR UPDATE hace esperar a la segunda inscripción hasta que la primera confirma.
    expect($bloqueo)->not->toBeFalse()
        ->and($bloqueo)->toBeLessThan($cuenta)
        ->and($cuenta)->toBeLessThan($alta);
})->skip(fn () => DB::connection()->getDriverName() !== 'pgsql', 'SQLite no tiene SELECT … FOR UPDATE; el bloqueo solo existe en PostgreSQL.');

it('CP-RF09-12 deja la fila como Retirada en la misma pantalla, sin recargar', function () {
    $e = escenario();
    actingAs($e['coordinador']);
    $matricula = DB::table('enrollments')->where('student_id', $e['estudiante']->id)->where('status', 'active')->value('id');

    Livewire::test(Matricula::class)
        ->assertSee('Activa')
        ->call('confirmarRetiro', $matricula)
        ->set('motivo', 'Cambio de carrera')
        ->call('retirar')
        ->assertHasNoErrors()
        ->assertSee('Retirada');
});

it('CP-RF29-07 busca una asignatura en las claves y limpia el filtro', function () {
    $e = escenario();
    actingAs($e['coordinador']);
    $asignatura = DB::table('subjects')->where('id', $e['prn'])->first();

    Livewire::test(ClavesMatricula::class)
        ->assertSee($asignatura->code)
        ->set('buscar', 'zzz-no-existe')
        ->assertDontSee($asignatura->code)
        ->assertSee('Ninguna asignatura de su carrera coincide con esa búsqueda.')
        ->set('buscar', $asignatura->code)
        ->assertSee($asignatura->code)
        ->call('limpiar')
        ->assertSet('buscar', '');
});
