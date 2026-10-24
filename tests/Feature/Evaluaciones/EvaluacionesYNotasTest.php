<?php

use App\Modules\Calificaciones\Livewire\Acta;
use App\Modules\Calificaciones\Livewire\ActasPorValidar;
use App\Modules\Calificaciones\Livewire\Cierre;
use App\Modules\Calificaciones\Livewire\NotasSeccion;
use App\Modules\Calificaciones\Services\CalificacionService;
use App\Modules\Evaluaciones\Livewire\Cuestionario;
use App\Modules\Evaluaciones\Livewire\Entregas;
use App\Modules\Evaluaciones\Livewire\Intento;
use App\Modules\Evaluaciones\Livewire\NuevaPregunta;
use App\Modules\Evaluaciones\Livewire\NuevaTarea;
use App\Modules\Evaluaciones\Livewire\NuevoCuestionario;
use App\Modules\Evaluaciones\Livewire\Tarea;
use App\Modules\Evaluaciones\Services\CuestionarioService;
use App\Support\DbContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake());

/** Tres cómputos de 30/30/40 en la sección del escenario. */
function computos(array $e): array
{
    return DbContext::system(fn () => collect([[1, 30], [2, 30], [3, 40]])->map(fn ($c) => DB::table('grading_components')->insertGetId([
        'section_id' => $e['seccion'], 'number' => $c[0], 'name' => "Cómputo {$c[0]}", 'starts_on' => '2026-07-27', 'ends_on' => '2026-12-11', 'weight_percent' => $c[1], 'created_at' => now(), 'updated_at' => now(),
    ]))->all());
}

/** Crea una tarea como el docente y devuelve su ulid. */
function tareaDe(array $e, int $componente, array $cambios = []): string
{
    actingAs($e['docente']);
    $t = Livewire::test(NuevaTarea::class, ['seccion' => $e['ulid']])->set('titulo', 'Tarea 1')->set('componente', $componente)->set('peso', 50)
        ->set('abre', now()->subDay()->format('Y-m-d\TH:i'))->set('cierra', now()->addDay()->format('Y-m-d\TH:i'))->set('extensiones', 'pdf');
    foreach ($cambios as $k => $v) {
        $t->set($k, $v);
    }
    $t->call('guardar')->assertHasNoErrors();

    return (string) DB::table('assessments')->where('title', 'Tarea 1')->value('ulid');
}

it('lets the student submit a task and rejects other extensions', function () {
    $e = escenario();
    $tarea = tareaDe($e, computos($e)[0]);
    actingAs($e['estudiante']);

    Livewire::test(Tarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->set('archivo', UploadedFile::fake()->create('x.exe', 10))->call('entregar')->assertHasErrors(['archivo']);
    Livewire::test(Tarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->set('archivo', UploadedFile::fake()->create('informe.pdf', 100))->call('entregar')->assertHasNoErrors();

    expect(DB::table('submissions')->where('enrollment_id', $e['matricula'])->value('is_late'))->toBeFalsy();
});

it('CP-RF15-02 acepta la entrega dentro de la gracia, la marca tardía y aplica su penalización', function () {
    $e = escenario();
    $tarea = tareaDe($e, computos($e)[0], ['politica' => 'grace_penalty', 'penalizacion' => 10, 'gracia' => now()->addDays(3)->format('Y-m-d\TH:i')]);
    DbContext::system(fn () => DB::table('assessments')->where('ulid', $tarea)->update(['opens_at' => now()->subDays(3), 'closes_at' => now()->subHour()]));
    actingAs($e['estudiante']);

    Livewire::test(Tarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->set('archivo', UploadedFile::fake()->create('tarde.pdf', 50))->call('entregar')->assertHasNoErrors();

    $entrega = DB::table('submissions')->first();
    expect((bool) $entrega->is_late)->toBeTrue()->and((float) $entrega->late_penalty_applied)->toEqual(10.0);

    actingAs($e['docente']);
    Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->call('abrir', $entrega->id)->set('nota', 8)->call('calificar');
    expect((float) DB::table('grades')->value('score'))->toEqual(7.2);
});

it('CP-RF15-07 oculta los nombres en la calificación anónima hasta publicar las notas y luego los muestra en la boleta', function () {
    $e = escenario();
    $tarea = tareaDe($e, computos($e)[0], ['anonima' => true]);
    actingAs($e['estudiante']);
    Livewire::test(Tarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->set('archivo', UploadedFile::fake()->create('a.pdf', 10))->call('entregar');

    actingAs($e['docente']);
    $nombre = $e['estudiante']->first_name.' '.$e['estudiante']->last_name;
    Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->assertSee('Estudiante 1')->assertDontSee($nombre)
        ->call('abrir', DB::table('submissions')->value('id'))->set('nota', 9)->call('calificar')
        ->call('publicar')->assertSee($nombre);

    actingAs($e['estudiante']);
    Livewire::test(NotasSeccion::class, ['seccion' => $e['ulid']])->assertSee('Mi boleta')->assertSee('9.0');
});

it('runs a quiz attempt in the exam layout and grades it automatically', function () {
    $e = escenario();
    $c = computos($e);
    actingAs($e['docente']);
    $banco = app(CuestionarioService::class)->crearBanco($e['docente'], 'Banco PRN', $e['prn']);
    Livewire::test(NuevaPregunta::class, ['banco' => $banco])->set('tipo', 'true_false')->set('enunciado', 'PHP es interpretado')->set('correcta', 0)->call('agregar')->assertHasNoErrors();
    Livewire::test(NuevoCuestionario::class, ['seccion' => $e['ulid']])->set('titulo', 'Parcial 1')->set('componente', $c[1])->set('banco', $banco)->set('cantidad', 1)
        ->set('abre', now()->subHour()->format('Y-m-d\TH:i'))->set('cierra', now()->addHour()->format('Y-m-d\TH:i'))->call('guardar')->assertHasNoErrors();
    $ulid = (string) DB::table('assessments')->where('title', 'Parcial 1')->value('ulid');

    actingAs($e['estudiante']);
    Livewire::test(Cuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])->call('comenzar')->assertRedirect();
    $intento = (string) DB::table('quiz_attempts')->value('ulid');
    $this->get(route('intentos.show', $intento))->assertOk()->assertSeeText('PHP es interpretado')->assertDontSee('Menú principal');

    $respuesta = DB::table('attempt_answers')->value('id');
    $verdadero = DB::table('question_options')->where('text', 'Verdadero')->value('id');
    Livewire::test(Intento::class, ['intento' => $intento])->set("opciones.{$respuesta}", $verdadero)->call('terminar');

    expect(DB::table('quiz_attempts')->value('status'))->toBe('graded')
        ->and((float) DB::table('quiz_attempts')->value('score'))->toEqual(10.0)
        ->and(DB::table('grades')->value('status'))->toBe('draft');
});

it('CP-RF16-05 muestra al docente el porcentaje de aciertos por pregunta al cerrar el cuestionario', function () {
    $e = escenario();
    $c = computos($e);
    actingAs($e['docente']);
    $banco = app(CuestionarioService::class)->crearBanco($e['docente'], 'Banco PRN', $e['prn']);
    Livewire::test(NuevaPregunta::class, ['banco' => $banco])->set('tipo', 'true_false')->set('enunciado', 'PHP es interpretado')->set('correcta', 0)->call('agregar')->assertHasNoErrors();
    Livewire::test(NuevoCuestionario::class, ['seccion' => $e['ulid']])->set('titulo', 'Parcial 1')->set('componente', $c[1])->set('banco', $banco)->set('cantidad', 1)
        ->set('abre', now()->subHour()->format('Y-m-d\TH:i'))->set('cierra', now()->addHour()->format('Y-m-d\TH:i'))->call('guardar')->assertHasNoErrors();
    $ulid = (string) DB::table('assessments')->where('title', 'Parcial 1')->value('ulid');

    actingAs($e['estudiante']);
    Livewire::test(Cuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])->call('comenzar');
    $intento = (string) DB::table('quiz_attempts')->value('ulid');
    $falso = DB::table('question_options')->where('text', 'Falso')->value('id');
    Livewire::test(Intento::class, ['intento' => $intento])->set('opciones.'.DB::table('attempt_answers')->value('id'), $falso)->call('terminar');

    actingAs($e['docente']);
    Livewire::test(Cuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])->assertDontSee('Aciertos por pregunta');
    $this->travel(2)->hours();
    Livewire::test(Cuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])
        ->assertSee('Aciertos por pregunta')->assertSee('PHP es interpretado')->assertSee('0 de 1 respuestas');
});

it('computes the weighted final grade with missing grades as zero', function () {
    $e = escenario();
    $c = computos($e);
    DbContext::system(function () use ($e, $c) {
        foreach ([[$c[0], 10.0], [$c[1], 5.0]] as [$componente, $nota]) {
            $item = DB::table('grade_items')->insertGetId(['component_id' => $componente, 'section_id' => $e['seccion'], 'item_type' => 'manual', 'title' => 'Item', 'weight_percent' => 100, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('grades')->insert(['grade_item_id' => $item, 'enrollment_id' => $e['matricula'], 'section_id' => $e['seccion'], 'score' => $nota, 'status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('grade_items')->insert(['component_id' => $c[2], 'section_id' => $e['seccion'], 'item_type' => 'manual', 'title' => 'Sin nota', 'weight_percent' => 100, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()]);
    });

    // 0.30 × 10 + 0.30 × 5 + 0.40 × 0 = 4.5
    expect(app(CalificacionService::class)->libro($e['docente'], $e['seccion'])['filas']->first()->final)->toEqual(4.5);
});

it('CP-RF34-03 publishes the grade sheet and lets the coordinator validate it', function () {
    $e = escenario();
    computos($e);

    actingAs($e['docente']);
    Livewire::test(Acta::class, ['seccion' => $e['ulid']])->call('publicar');
    expect(DB::table('grade_sheets')->value('status'))->toBe('published');

    actingAs($e['jefe']);
    Livewire::test(Cierre::class)->call('autorizar')->assertDispatched('aviso', tipo: 'error');

    actingAs($e['coordinador']);
    Livewire::test(ActasPorValidar::class)->assertSee('PRN115')->call('validar', $e['seccion']);
    expect(DB::table('grade_sheets')->value('status'))->toBe('validated');
});

it('CP-RF34-06 lets the head authorize the closing with date and author once the grade sheets are validated', function () {
    $e = escenario();
    computos($e);
    DbContext::system(fn () => DB::table('grade_sheets')->insert([
        'section_id' => $e['seccion'], 'status' => 'validated', 'published_by' => $e['docente']->id, 'published_at' => now(),
        'validated_by' => $e['coordinador']->id, 'validated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]));

    actingAs($e['jefe']);
    Livewire::test(Cierre::class)->call('autorizar')->assertDispatched('aviso', tipo: 'exito');

    $cierre = DB::table('department_closures')->where('department_id', $e['dia'])->first();
    expect($cierre)->not->toBeNull()
        ->and((int) $cierre->authorized_by)->toBe($e['jefe']->id)
        ->and($cierre->authorized_at)->not->toBeNull();
});

it('lets the coordinator correct a grade of a closed period with a reason', function () {
    $e = escenario();
    $c = computos($e);
    $nota = DbContext::system(function () use ($e, $c) {
        $item = DB::table('grade_items')->insertGetId(['component_id' => $c[0], 'section_id' => $e['seccion'], 'item_type' => 'manual', 'title' => 'Parcial', 'weight_percent' => 100, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('grades')->insertGetId(['grade_item_id' => $item, 'enrollment_id' => $e['matricula'], 'section_id' => $e['seccion'], 'score' => 5, 'status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('academic_periods')->where('id', $e['periodo'])->update(['status' => 'closed']);

        return $id;
    });

    actingAs($e['docente']);
    expect(fn () => app(CalificacionService::class)->calificar($e['docente'], (int) DB::table('grades')->value('grade_item_id'), $e['matricula'], 9))
        ->toThrow(ValidationException::class);

    actingAs($e['coordinador']);
    Livewire::test(NotasSeccion::class, ['seccion' => $e['ulid']])->call('abrirCorreccion', $nota)->set('nuevaNota', 6.5)->set('motivo', 'Revisión de examen.')->call('corregir')->assertHasNoErrors();
    expect((float) DB::table('grades')->where('id', $nota)->value('score'))->toEqual(6.5);
});

it('renders the evaluation screens for their roles', function () {
    $e = escenario();
    computos($e);

    actingAs($e['docente'])->get(route('secciones.actividades', ['seccion' => $e['ulid']]))->assertOk()->assertSeeText(['Cómputo 1', 'Nueva tarea']);
    actingAs($e['docente'])->get(route('pendientes-de-calificar'))->assertOk()->assertSeeText('Pendientes de calificar');
    actingAs($e['docente'])->get(route('bancos-de-preguntas'))->assertOk();
    actingAs($e['docente'])->get(route('rubricas'))->assertOk();
    actingAs($e['estudiante'])->get(route('mis-notas'))->assertOk()->assertSeeText(['Mis notas', 'PRN115']);
    actingAs($e['coordinador'])->get(route('secciones.notas', ['seccion' => $e['ulid']]))->assertOk()->assertSeeText('Libro de calificaciones');
    actingAs($e['estudiante'])->get(route('secciones.tareas.crear', ['seccion' => $e['ulid']]))->assertForbidden();
});
