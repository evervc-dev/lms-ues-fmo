<?php

use App\Modules\Evaluaciones\Jobs\AvisarRevisionesDisponibles;
use App\Modules\Evaluaciones\Livewire\Cuestionario;
use App\Modules\Evaluaciones\Livewire\NuevoCuestionario;
use App\Modules\Evaluaciones\Services\CuestionarioService;
use App\Support\DbContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/**
 * Ajustes del examen pedidos en QA (01/12, ADR-096): la espera para ver la nota y solicitar revisión se elige por
 * examen (antes eran 10 minutos fijos: un examen que cerraba a las 2:27 «terminaba» a las 2:37) y el examen puede pedir
 * una clave para empezar.
 */

/**
 * Cuestionario de 1 pregunta V/F abierto 20 minutos, con los ajustes dados.
 *
 * @param  array<string, mixed>  $ajustes
 */
function examenConAjustes(array $e, array $ajustes = []): string
{
    $cuestionarios = app(CuestionarioService::class);
    $componente = DbContext::system(fn () => DB::table('grading_components')->insertGetId([
        'section_id' => $e['seccion'], 'number' => 1, 'name' => 'Cómputo 1', 'starts_on' => '2026-07-27', 'ends_on' => '2026-12-11', 'weight_percent' => 100, 'created_at' => now(), 'updated_at' => now(),
    ]));
    actingAs($e['docente']);
    $banco = $cuestionarios->crearBanco($e['docente'], 'Banco PRN', $e['prn']);
    $cuestionarios->agregarPregunta($e['docente'], $banco, ['tipo' => 'true_false', 'enunciado' => 'PHP es interpretado', 'correcta' => 0]);

    return $cuestionarios->crearCuestionario($e['docente'], $e['seccion'], ['titulo' => 'Parcial 1', 'instrucciones' => null, 'componente' => $componente, 'peso' => 50,
        'abre' => now()->subMinutes(5), 'cierra' => now()->addMinutes(20), 'intentos' => 1, 'minutos' => 20, 'navegacion' => 'free', 'banco' => $banco, 'cantidad' => 1, 'tema' => null] + $ajustes);
}

function cuestionarioPorUlid(string $ulid): object
{
    return DB::table('assessments')->where('ulid', $ulid)->first();
}

it('CP-RF16-14 con espera 0 la corrección y la revisión están disponibles en cuanto cierra el examen', function () {
    $e = escenario();
    $ulid = examenConAjustes($e, ['espera' => 0]);
    $c = cuestionarioPorUlid($ulid);

    expect(CuestionarioService::revisionDesde($c)->toDateTimeString())->toBe(Carbon::parse($c->closes_at)->toDateTimeString());
    $this->travel(20)->minutes();
    $this->travel(1)->seconds();
    expect(CuestionarioService::revisionVisible(cuestionarioPorUlid($ulid)))->toBeTrue();

    (new AvisarRevisionesDisponibles)->handle();
    expect((bool) DB::table('quiz_settings')->where('assessment_id', cuestionarioPorUlid($ulid)->id)->value('review_published'))->toBeTrue();
});

it('CP-RF16-14 respeta la espera elegida en el examen', function () {
    $e = escenario();
    $conEspera = examenConAjustes($e, ['espera' => 30]);
    expect(CuestionarioService::demoraRevision(cuestionarioPorUlid($conEspera)))->toBe(30);

    $this->travel(21)->minutes();
    expect(CuestionarioService::revisionVisible(cuestionarioPorUlid($conEspera)))->toBeFalse();
    $this->travel(30)->minutes();
    expect(CuestionarioService::revisionVisible(cuestionarioPorUlid($conEspera)))->toBeTrue();

});

it('CP-RF16-14 sin espera propia usa la global de 10 minutos (ADR-040) y rechaza una espera fuera de rango', function () {
    $e = escenario();
    $sinEspera = examenConAjustes($e);
    expect(DB::table('quiz_settings')->where('assessment_id', cuestionarioPorUlid($sinEspera)->id)->value('review_delay_minutes'))->toBeNull()
        ->and(CuestionarioService::demoraRevision(cuestionarioPorUlid($sinEspera)))->toBe(10);

    actingAs($e['docente']);
    Livewire::test(NuevoCuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $sinEspera])
        ->set('espera', 2000)->call('guardar')->assertHasErrors('espera');
});

it('CP-RF16-15 el examen con clave solo empieza con la clave correcta y el docente la ve para dictarla', function () {
    $e = escenario();
    $ulid = examenConAjustes($e, ['clave' => 'PARCIAL1']);
    $cuestionarios = app(CuestionarioService::class);
    expect(DB::table('quiz_settings')->where('assessment_id', cuestionarioPorUlid($ulid)->id)->value('access_code_encrypted'))->not->toBe('PARCIAL1');

    actingAs($e['docente']);
    Livewire::test(Cuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])->assertSee('PARCIAL1');

    actingAs($e['estudiante']);
    expect(fn () => $cuestionarios->iniciar($e['estudiante'], $e['seccion'], $ulid))->toThrow(ValidationException::class, 'pide una clave')
        ->and(fn () => $cuestionarios->iniciar($e['estudiante'], $e['seccion'], $ulid, 'otra'))->toThrow(ValidationException::class, 'no es correcta');

    Livewire::test(Cuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])
        ->assertSee('Clave del examen')->assertDontSee('PARCIAL1')
        ->set('clave', 'mala')->call('comenzar')->assertHasErrors('clave')->assertNoRedirect()
        ->set('clave', ' PARCIAL1 ')->call('comenzar')->assertHasNoErrors()->assertRedirect();

    expect(DB::table('quiz_attempts')->where('assessment_id', cuestionarioPorUlid($ulid)->id)->count())->toBe(1);
    // Retomar el intento en curso no vuelve a pedir la clave.
    expect($cuestionarios->iniciar($e['estudiante'], $e['seccion'], $ulid))->toBeString();
});

it('CP-RF16-15 bloquea un minuto tras cinco claves incorrectas', function () {
    $e = escenario();
    $ulid = examenConAjustes($e, ['clave' => 'PARCIAL1']);
    $cuestionarios = app(CuestionarioService::class);
    actingAs($e['estudiante']);

    foreach (range(1, 5) as $intento) {
        expect(fn () => $cuestionarios->iniciar($e['estudiante'], $e['seccion'], $ulid, 'mala'.$intento))->toThrow(ValidationException::class, 'no es correcta');
    }
    expect(fn () => $cuestionarios->iniciar($e['estudiante'], $e['seccion'], $ulid, 'PARCIAL1'))->toThrow(ValidationException::class, 'Demasiados intentos');

    $this->travel(61)->seconds();
    expect($cuestionarios->iniciar($e['estudiante'], $e['seccion'], $ulid, 'PARCIAL1'))->toBeString();
});

it('CP-RF16-15 el docente pone, cambia y quita la clave y la espera desde el formulario', function () {
    $e = escenario();
    $ulid = examenConAjustes($e);
    actingAs($e['docente']);

    Livewire::test(NuevoCuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])
        ->assertSet('espera', 10)->assertSet('clave', '')
        ->set('espera', 0)->set('clave', 'abc')->call('guardar')->assertHasErrors('clave')
        ->set('clave', 'FINAL-22')->call('guardar')->assertHasNoErrors();

    $id = cuestionarioPorUlid($ulid)->id;
    expect(CuestionarioService::claveDelExamen($id))->toBe('FINAL-22')
        ->and(DB::table('quiz_settings')->where('assessment_id', $id)->value('review_delay_minutes'))->toBe(0);

    Livewire::test(NuevoCuestionario::class, ['seccion' => $e['ulid'], 'cuestionario' => $ulid])
        ->assertSet('espera', 0)->assertSet('clave', 'FINAL-22')
        ->set('clave', '')->call('guardar')->assertHasNoErrors();
    expect(CuestionarioService::claveDelExamen($id))->toBeNull();
});

it('CP-RF16-15 al estudiante solo se le dice que el examen pide clave, sin mostrarla', function () {
    $e = escenario();
    $ulid = examenConAjustes($e, ['clave' => 'PARCIAL1']);
    actingAs($e['estudiante']);

    $datos = app(CuestionarioService::class)->cuestionario($e['estudiante'], $e['seccion'], $ulid);
    expect($datos['pideClave'])->toBeTrue()->and($datos['claveExamen'])->toBeNull()
        ->and(property_exists($datos['cuestionario'], 'access_code_encrypted'))->toBeFalse();
});
