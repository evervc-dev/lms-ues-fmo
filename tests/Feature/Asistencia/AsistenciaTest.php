<?php

use App\Modules\Asistencia\Livewire\AreasAsistencia;
use App\Modules\Asistencia\Livewire\AsistenciaSeccion;
use App\Modules\Asistencia\Livewire\ClasesCanceladas;
use App\Modules\Asistencia\Livewire\EscanearQr;
use App\Modules\Asistencia\Livewire\SesionAsistencia;
use App\Modules\Asistencia\Services\AsistenciaService;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function sesionAbierta(array $e, int $minutos = 10): string
{
    actingAs($e['docente']);

    return app(AsistenciaService::class)->abrir($e['docente'], $e['seccion'], $minutos);
}

it('opens a session between 5 and 15 minutes, only one at a time', function () {
    $e = escenario();
    actingAs($e['docente']);

    Livewire::test(AsistenciaSeccion::class, ['seccion' => $e['ulid']])->set('minutos', 20)->call('abrir')->assertHasErrors(['minutos']);
    Livewire::test(AsistenciaSeccion::class, ['seccion' => $e['ulid']])->set('minutos', 10)->call('abrir')->assertRedirect();

    expect(fn () => sesionAbierta($e))->toThrow(ValidationException::class);
});

it('CP-RF28-03 registra la asistencia con el código temporal y no deja reutilizarlo', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);
    $codigo = app(AsistenciaService::class)->generarCodigo($e['docente'], $e['seccion'], $sesion, $e['matricula']);
    actingAs($e['estudiante']);

    Livewire::test(EscanearQr::class)->set('codigo', '000000')->call('usarCodigo')->assertHasErrors(['codigo']);
    Livewire::test(EscanearQr::class)->set('codigo', $codigo)->call('usarCodigo')->assertHasNoErrors()->assertSee('Asistencia registrada');
    Livewire::test(EscanearQr::class)->set('codigo', $codigo)->call('usarCodigo')->assertHasErrors(['codigo']);

    expect(DB::table('attendance_records')->where('enrollment_id', $e['matricula'])->value('method'))->toBe('code');
});

it('CP-RF28-02 rechaza el código temporal que usa otra cuenta', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);
    $codigo = app(AsistenciaService::class)->generarCodigo($e['docente'], $e['seccion'], $sesion, $e['matricula']);
    $companero = usuarioCon('estudiante');
    DbContext::system(fn () => DB::table('enrollments')->insert(['student_id' => $companero->id, 'section_id' => $e['seccion'], 'period_id' => $e['periodo'], 'subject_id' => $e['prn'],
        'status' => 'active', 'enrolled_via' => 'key', 'enrolled_by' => $companero->id, 'created_at' => now(), 'updated_at' => now()]));
    actingAs($companero);

    expect(fn () => app(AsistenciaService::class)->usarCodigo($companero, $codigo))->toThrow(ValidationException::class);

    expect(DB::table('attendance_records')->count())->toBe(0)
        ->and(DB::table('temporary_attendance_codes')->whereNotNull('used_at')->count())->toBe(0);
});

it('CP-RF28-04 no genera el código para un estudiante que ya tiene asistencia en la sesión', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);
    app(AsistenciaService::class)->marcar($e['docente'], $e['seccion'], $sesion, $e['matricula'], 'present');

    expect(fn () => app(AsistenciaService::class)->generarCodigo($e['docente'], $e['seccion'], $sesion, $e['matricula']))
        ->toThrow(ValidationException::class, 'ya tiene registro');

    expect(DB::table('temporary_attendance_codes')->count())->toBe(0);
});

it('CP-RF19-01 el docente marca a mano presente, ausente o tardanza', function (string $estado) {
    $e = escenario();
    $sesion = sesionAbierta($e);

    app(AsistenciaService::class)->marcar($e['docente'], $e['seccion'], $sesion, $e['matricula'], $estado);

    $registro = DB::table('attendance_records')->where('enrollment_id', $e['matricula'])->sole();
    expect($registro->status)->toBe($estado)->and($registro->method)->toBe('manual');
})->with(['present', 'absent', 'late']);

it('CP-RF28-01 rechaza un código temporal con más de 30 s', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);
    $codigo = app(AsistenciaService::class)->generarCodigo($e['docente'], $e['seccion'], $sesion, $e['matricula']);
    $this->travel(31)->seconds();

    expect(fn () => app(AsistenciaService::class)->usarCodigo($e['estudiante'], $codigo))->toThrow(ValidationException::class);
});

it('CP-RF19-04 requires a reason to correct a record and closes the session marking the rest absent', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);
    actingAs($e['docente']);

    Livewire::test(SesionAsistencia::class, ['seccion' => $e['ulid'], 'sesion' => $sesion])->call('cerrar');
    expect(DB::table('attendance_records')->where('enrollment_id', $e['matricula'])->value('status'))->toBe('absent');

    Livewire::test(SesionAsistencia::class, ['seccion' => $e['ulid'], 'sesion' => $sesion])
        ->call('abrirCorreccion', $e['matricula'], 'present')->call('corregir')->assertHasErrors(['motivo'])
        ->set('motivo', 'Llegó con el docente.')->call('corregir')->assertHasNoErrors();

    $registro = DB::table('attendance_records')->where('enrollment_id', $e['matricula'])->first();
    expect($registro->status)->toBe('present')->and($registro->correction_reason)->toBe('Llegó con el docente.');
});

it('CP-RF19-03 lets the student justify an absence and the teacher accept it', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);
    app(AsistenciaService::class)->cerrar($e['docente'], $e['seccion'], $sesion);
    $registro = (int) DB::table('attendance_records')->value('id');

    actingAs($e['estudiante']);
    Livewire::test(AsistenciaSeccion::class, ['seccion' => $e['ulid']])->assertSee('Mi historial')
        ->call('pedirJustificacion', $registro)->set('motivoJustificacion', 'Cita médica en el ISSS.')->call('justificar')->assertHasNoErrors();

    actingAs($e['docente']);
    Livewire::test(SesionAsistencia::class, ['seccion' => $e['ulid'], 'sesion' => $sesion])->assertSee('Cita médica')
        ->call('revisar', (int) DB::table('attendance_justifications')->value('id'), true);

    expect(DB::table('attendance_records')->where('id', $registro)->value('status'))->toBe('justified');
});

it('counts a late arrival as half when computing the percentage', function () {
    $e = escenario();
    foreach (['present', 'late'] as $estado) {
        $sesion = sesionAbierta($e);
        app(AsistenciaService::class)->marcar($e['docente'], $e['seccion'], $sesion, $e['matricula'], $estado);
        app(AsistenciaService::class)->cerrar($e['docente'], $e['seccion'], $sesion);
    }

    expect(app(AsistenciaService::class)->miAsistencia($e['estudiante'])->first()->porcentaje)->toEqual(75.0);
});

it('lets the coordinator approve a class cancellation requested by the teacher', function () {
    $e = escenario();
    actingAs($e['docente']);
    app(AsistenciaService::class)->solicitarCancelacion($e['docente'], $e['seccion'], now()->addDay()->toDateString(), 'cancellation', 'Fumigación del edificio.');
    actingAs($e['coordinador']);

    Livewire::test(ClasesCanceladas::class)->assertSee('Fumigación del edificio.')->call('resolver', (int) DB::table('class_cancellations')->value('id'), true);

    expect(DB::table('class_cancellations')->value('status'))->toBe('approved');
});

it('validates the attendance area radius', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(AreasAsistencia::class)->call('nueva')->set('nombre', 'Campus')->set('latitud', '13.4393')->set('longitud', '-88.1597')->set('radio', 5)->call('guardar')->assertHasErrors(['radio']);
    Livewire::test(AreasAsistencia::class)->call('nueva')->set('nombre', 'Campus')->set('latitud', '13.4393')->set('longitud', '-88.1597')->set('radio', 450)->call('guardar')->assertHasNoErrors();
});

it('offers to fill the area center with the device location', function () {
    $e = escenario();

    actingAs($e['administrador'])->get(route('areas-asistencia'))->assertOk()
        ->assertSeeText('Usar mi ubicación')->assertSee('getCurrentPosition', false);
});

it('renders my attendance for the student', function () {
    $e = escenario();

    actingAs($e['estudiante'])->get(route('mi-asistencia'))->assertOk()->assertSeeText(['Mi asistencia', 'PRN115']);
});

it('rejects attendance actions outside the teacher scope with an authorization error and writes nothing', function (string $quien) {
    $e = escenario();
    $sesion = sesionAbierta($e);
    $actor = $quien === 'ajeno' ? usuarioCon('docente') : $e['estudiante'];
    $asistencia = app(AsistenciaService::class);

    expect(fn () => $asistencia->marcar($actor, $e['seccion'], $sesion, $e['matricula'], 'present'))->toThrow(AuthorizationException::class)
        ->and(fn () => $asistencia->generarCodigo($actor, $e['seccion'], $sesion, $e['matricula']))->toThrow(AuthorizationException::class)
        ->and(fn () => $asistencia->cerrar($actor, $e['seccion'], $sesion))->toThrow(AuthorizationException::class);

    expect(DB::table('attendance_records')->count())->toBe(0)
        ->and(DB::table('temporary_attendance_codes')->count())->toBe(0);
})->with(['ajeno', 'estudiante']);

it('rejects an unknown attendance status as a validation error', function () {
    $e = escenario();
    $sesion = sesionAbierta($e);

    expect(fn () => app(AsistenciaService::class)->marcar($e['docente'], $e['seccion'], $sesion, $e['matricula'], 'excused_forever'))
        ->toThrow(ValidationException::class);

    expect(DB::table('attendance_records')->count())->toBe(0);
});
