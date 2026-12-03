<?php

use App\Modules\Evaluaciones\Livewire\Entregas;
use App\Modules\Evaluaciones\Livewire\NuevaTarea;
use App\Modules\Evaluaciones\Livewire\Tarea;
use App\Modules\Evaluaciones\Services\RubricaService;
use App\Support\DbContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake());

/**
 * Rúbrica dentro de la tarea (RF15, CP-RF15-06, ADR-065): se arma al crear la tarea o en su pantalla de entregas, no
 * en una lista aparte; los exámenes no la llevan, y queda fija desde la primera calificación (decidido por el usuario
 * el 01/11/2026).
 */

/**
 * Crea como el docente la tarea «Informe» en un cómputo único y devuelve su ulid.
 *
 * @param  array<string, mixed>  $cambios
 */
function tareaInforme(array $e, array $cambios = []): string
{
    $componente = DbContext::system(fn () => DB::table('grading_components')->insertGetId(['section_id' => $e['seccion'], 'number' => 1, 'name' => 'Cómputo 1',
        'starts_on' => '2026-07-27', 'ends_on' => '2026-12-11', 'weight_percent' => 100, 'created_at' => now(), 'updated_at' => now()]));
    actingAs($e['docente']);
    $prueba = Livewire::test(NuevaTarea::class, ['seccion' => $e['ulid']])->set('titulo', 'Informe')->set('componente', $componente)->set('peso', 50)
        ->set('abre', now()->subDay()->format('Y-m-d\TH:i'))->set('cierra', now()->addDay()->format('Y-m-d\TH:i'))->set('extensiones', ['pdf']);
    foreach ($cambios as $propiedad => $valor) {
        $prueba->set($propiedad, $valor);
    }
    $prueba->call('guardar')->assertHasNoErrors();

    return (string) DB::table('assessments')->where('title', 'Informe')->value('ulid');
}

/** El estudiante del escenario entrega el informe. */
function entregaInforme(array $e, string $tarea): int
{
    actingAs($e['estudiante']);
    Livewire::test(Tarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->set('archivo', UploadedFile::fake()->create('informe.pdf', 50))->call('entregar')->assertHasNoErrors();

    return (int) DB::table('submissions')->value('id');
}

it('CP-RF15-06 el docente arma la rúbrica al crear la tarea y la nota es la suma de los puntos por criterio', function () {
    $e = escenario();
    $tarea = tareaInforme($e, ['conRubrica' => true, 'criterios' => [['nombre' => 'Contenido', 'maximo' => 6], ['nombre' => 'Forma', 'maximo' => 4]]]);

    $rubrica = DB::table('assessments')->where('ulid', $tarea)->value('rubric_id');
    expect(DB::table('rubrics')->where('id', $rubrica)->value('title'))->toBe('Informe')
        ->and(DB::table('rubric_criteria')->where('rubric_id', $rubrica)->orderBy('position')->pluck('max_points')->map(fn ($p) => (float) $p)->all())->toBe([6.0, 4.0]);

    $entrega = entregaInforme($e, $tarea);
    actingAs($e['docente']);
    $criterios = DB::table('rubric_criteria')->pluck('id', 'name')->all();
    $pantalla = Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->call('abrir', $entrega);

    // Ningún criterio pasa de su máximo: «Contenido» llega hasta 6.
    $pantalla->set('puntos', [$criterios['Contenido'] => 7, $criterios['Forma'] => 2])->call('calificar')
        ->assertHasErrors(['puntos.'.$criterios['Contenido']]);

    $pantalla->set('puntos', [$criterios['Contenido'] => 4.2, $criterios['Forma'] => 2.8])->call('calificar')->assertHasNoErrors();

    expect((float) DB::table('grades')->value('score'))->toEqual(7.0)
        ->and(DB::table('submission_rubric_scores')->where('criterion_id', $criterios['Contenido'])->value('points'))->toEqual(4.2);
});

it('CP-RF15-06 rechaza una rúbrica cuyos puntos no suman 10', function () {
    $e = escenario();
    $componente = DbContext::system(fn () => DB::table('grading_components')->insertGetId(['section_id' => $e['seccion'], 'number' => 1, 'name' => 'Cómputo 1',
        'starts_on' => '2026-07-27', 'ends_on' => '2026-12-11', 'weight_percent' => 100, 'created_at' => now(), 'updated_at' => now()]));

    actingAs($e['docente']);
    Livewire::test(NuevaTarea::class, ['seccion' => $e['ulid']])->set('titulo', 'Informe')->set('componente', $componente)->set('peso', 50)->set('extensiones', ['pdf'])
        ->set('conRubrica', true)->set('criterios', [['nombre' => 'Contenido', 'maximo' => 6], ['nombre' => 'Forma', 'maximo' => 3]])
        ->call('guardar')->assertHasErrors('criterios');

    expect(DB::table('assessments')->count())->toBe(0)->and(DB::table('rubrics')->count())->toBe(0);
});

it('CP-RF15-06 la rúbrica se agrega, se cambia o se quita en la tarea hasta la primera calificación', function () {
    $e = escenario();
    $tarea = tareaInforme($e);
    $rubricaDe = fn () => DB::table('assessments')->where('ulid', $tarea)->value('rubric_id');

    actingAs($e['docente']);
    $pantalla = Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->assertSee('Agregar rúbrica')
        ->call('abrirRubrica')->set('criteriosRubrica', [['nombre' => 'Contenido', 'maximo' => 10]])->call('guardarRubrica')->assertHasNoErrors();
    expect($rubricaDe())->not->toBeNull();

    // Al cambiarla se reemplaza: la anterior no queda suelta.
    $pantalla->call('abrirRubrica')->assertSet('criteriosRubrica', [['nombre' => 'Contenido', 'maximo' => 10.0, 'puntualidad' => false, 'tardia' => 0.0]])
        ->set('criteriosRubrica', [['nombre' => 'Contenido', 'maximo' => 7], ['nombre' => 'Forma', 'maximo' => 3]])->call('guardarRubrica')->assertHasNoErrors();
    expect(DB::table('rubrics')->count())->toBe(1)->and(DB::table('rubric_criteria')->where('rubric_id', $rubricaDe())->count())->toBe(2);

    $pantalla->call('quitarRubrica');
    expect($rubricaDe())->toBeNull()->and(DB::table('rubrics')->count())->toBe(0);

    // Con la primera calificación queda fija.
    $pantalla->call('abrirRubrica')->set('criteriosRubrica', [['nombre' => 'Contenido', 'maximo' => 10]])->call('guardarRubrica');
    $entrega = entregaInforme($e, $tarea);
    actingAs($e['docente']);
    $criterio = (int) DB::table('rubric_criteria')->value('id');
    Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->call('abrir', $entrega)->set('puntos', [$criterio => 10])->call('calificar')
        ->assertSee('la rúbrica quedó fija')->assertDontSee('Editar rúbrica');

    expect(fn () => app(RubricaService::class)->guardar($e['docente'], $e['seccion'], $tarea, [['nombre' => 'Otro', 'maximo' => 10]]))
        ->toThrow(ValidationException::class, 'La tarea ya tiene calificaciones: la rúbrica no se puede cambiar.');
});

it('CP-RF15-06 solo el docente de la sección arma la rúbrica, y un examen no la lleva', function () {
    $e = escenario();
    $tarea = tareaInforme($e);
    $criterios = [['nombre' => 'Contenido', 'maximo' => 10]];

    expect(fn () => app(RubricaService::class)->guardar(docenteAjeno($e), $e['seccion'], $tarea, $criterios))->toThrow(HttpException::class)
        ->and(fn () => app(RubricaService::class)->guardar($e['estudiante'], $e['seccion'], $tarea, $criterios))->toThrow(HttpException::class);

    $examen = (string) Str::ulid();
    DbContext::system(fn () => DB::table('assessments')->insert(['ulid' => $examen, 'section_id' => $e['seccion'], 'assessment_type' => 'quiz', 'title' => 'Parcial 1',
        'opens_at' => now(), 'closes_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now()]));
    try {
        app(RubricaService::class)->guardar($e['docente'], $e['seccion'], $examen, $criterios);
        $this->fail('Un examen no debería aceptar rúbrica.');
    } catch (HttpException $error) {
        expect($error->getStatusCode())->toBe(404);
    }
    expect(DB::table('rubrics')->count())->toBe(0);
});

it('CP-RF15-06 ya no hay página ni permiso de rúbricas aparte', function () {
    $e = escenario();

    expect(Route::has('rubricas'))->toBeFalse()
        ->and(Permission::query()->where('name', 'rubricas.gestionar')->exists())->toBeFalse();
    actingAs($e['docente'])->get(route('secciones.tareas.crear', ['seccion' => $e['ulid']]))->assertOk()
        ->assertSeeText('Calificar con rúbrica')->assertDontSeeText('Sin rúbrica (nota directa)');
});

it('CP-RF15-10 al cambiar una nota el calificador abre con los puntos y la retroalimentación ya puestos, y pasa a la siguiente entrega', function () {
    $e = escenario();
    $tarea = tareaInforme($e, ['conRubrica' => true, 'criterios' => [['nombre' => 'Contenido', 'maximo' => 6], ['nombre' => 'Forma', 'maximo' => 4]]]);
    $primera = entregaInforme($e, $tarea);
    // Un compañero también entrega.
    $companero = usuarioCon('estudiante');
    DbContext::system(fn () => DB::table('enrollments')->insert(['student_id' => $companero->id, 'section_id' => $e['seccion'], 'period_id' => $e['periodo'], 'subject_id' => $e['prn'],
        'status' => 'active', 'enrolled_via' => 'key', 'enrolled_by' => $companero->id, 'created_at' => now(), 'updated_at' => now()]));
    actingAs($companero);
    Livewire::test(Tarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->set('archivo', UploadedFile::fake()->create('otro.pdf', 50))->call('entregar')->assertHasNoErrors();
    $segunda = (int) DB::table('submissions')->where('id', '!=', $primera)->value('id');
    $criterios = DB::table('rubric_criteria')->pluck('id', 'name')->all();
    actingAs($e['docente']);

    // El botón de la lista llama a abrir() con un id válido: antes llevaba un @js sin compilar y el clic no hacía nada.
    $pantalla = Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])
        ->assertSeeHtml('wire:click="abrir('.$primera.')"')->assertDontSeeHtml('@js(');

    // «Guardar y siguiente» califica la primera y abre la que falta.
    $pantalla->call('abrir', $primera)
        ->set('puntos', [$criterios['Contenido'] => 5, $criterios['Forma'] => 3])->set('comentario', 'Buen análisis, cuide la ortografía.')
        ->call('calificar', true)->assertHasNoErrors()->assertSet('entregaId', $segunda)->assertSet('puntos', [])->assertSee('Entrega 2 de 2');

    // Volver a la primera la muestra con lo que ya tenía, no vacía.
    $pantalla->call('moverA', -1)->assertSet('entregaId', $primera)
        ->assertSet('puntos', [$criterios['Contenido'] => 5.0, $criterios['Forma'] => 3.0])->assertSet('comentario', 'Buen análisis, cuide la ortografía.');
    expect((float) DB::table('grades')->where('enrollment_id', $e['matricula'])->value('score'))->toBe(8.0);
});

/*
|--------------------------------------------------------------------------
| Entrega tardía definida en la rúbrica (QA 01/12, ADR-097)
|--------------------------------------------------------------------------
*/

it('CP-RF15-11 el criterio de entrega a tiempo da todos sus puntos a la entrega puntual y los de tardía a la tardía', function (bool $tarde, float $nota) {
    $e = escenario();
    // Tardía: la tarea ya cerró y sigue en gracia. Sin viajar en el tiempo, que vence el archivo temporal de Livewire.
    $cierre = $tarde ? now()->subHour() : now()->addDay();
    $tarea = tareaInforme($e, ['cierra' => $cierre->format('Y-m-d\TH:i'), 'politica' => 'grace', 'gracia' => now()->addDays(3)->format('Y-m-d\TH:i'), 'conRubrica' => true, 'criterios' => [
        ['nombre' => 'Contenido', 'maximo' => 8, 'puntualidad' => false, 'tardia' => 0],
        ['nombre' => 'Entrega a tiempo', 'maximo' => 2, 'puntualidad' => true, 'tardia' => 0.5],
    ]]);
    $criterios = DB::table('rubric_criteria')->pluck('id', 'name')->all();
    expect((float) DB::table('rubric_criteria')->where('id', $criterios['Entrega a tiempo'])->value('late_points'))->toBe(0.5)
        ->and(DB::table('rubric_criteria')->where('id', $criterios['Contenido'])->value('late_points'))->toBeNull();

    $entrega = entregaInforme($e, $tarea);
    expect((bool) DB::table('submissions')->where('id', $entrega)->value('is_late'))->toBe($tarde);

    actingAs($e['docente']);
    // El docente no puede cambiar el criterio de puntualidad: aunque mande 2 puntos en una tardía, vale lo de la rúbrica.
    Livewire::test(Entregas::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])->call('abrir', $entrega)
        ->assertSet('puntos.'.$criterios['Entrega a tiempo'], $tarde ? 0.5 : 2.0)
        ->set('puntos', [$criterios['Contenido'] => 7, $criterios['Entrega a tiempo'] => 2])->call('calificar')->assertHasNoErrors();

    expect((float) DB::table('grades')->value('score'))->toEqual($nota)
        ->and((float) DB::table('submissions')->where('id', $entrega)->value('late_penalty_applied'))->toEqual(0.0);
})->with([
    'a tiempo' => [false, 9.0],
    'tardía' => [true, 7.5],
]);

it('CP-RF15-11 rechaza dos criterios de entrega a tiempo y unos puntos de tardía mayores que el máximo', function () {
    $rubricas = app(RubricaService::class);

    expect(fn () => $rubricas->validar([['nombre' => 'A', 'maximo' => 5, 'tardia' => 1], ['nombre' => 'B', 'maximo' => 5, 'tardia' => 0]]))
        ->toThrow(ValidationException::class, 'Solo un criterio')
        ->and(fn () => $rubricas->validar([['nombre' => 'A', 'maximo' => 8, 'tardia' => null], ['nombre' => 'B', 'maximo' => 2, 'tardia' => 3]]))
        ->toThrow(ValidationException::class, 'van de 0 a 2');
});

it('CP-RF15-11 el formulario de la tarea ya no ofrece el descuento por porcentaje y conserva el criterio al editar', function () {
    $e = escenario();
    $tarea = tareaInforme($e, ['conRubrica' => true, 'criterios' => [
        ['nombre' => 'Contenido', 'maximo' => 9, 'puntualidad' => false, 'tardia' => 0],
        ['nombre' => 'Entrega a tiempo', 'maximo' => 1, 'puntualidad' => true, 'tardia' => 0],
    ]]);

    Livewire::test(NuevaTarea::class, ['seccion' => $e['ulid']])->assertDontSee('Gracia con penalización')->assertSee('Acepta entregas tardías');
    Livewire::test(NuevaTarea::class, ['seccion' => $e['ulid'], 'tarea' => $tarea])
        ->assertSet('criterios.1.puntualidad', true)->assertSet('criterios.1.tardia', 0.0)->assertSet('criterios.0.puntualidad', false);
});
