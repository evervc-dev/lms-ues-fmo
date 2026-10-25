<?php

use App\Modules\Academica\Services\PeriodoService;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/*
| Períodos académicos (RF06): solo puede haber un período activo (CP-RF06-01). Lo gestiona el Administrador
| (periodos.gestionar G). El rechazo del segundo período activo está en GestionAcademicaTest y en SchemaTest;
| el cierre con departamentos pendientes (CP-RF06-03), en CierrePeriodoTest.
*/

/** Un período planificado que ya terminó su preparación: listo para activarse. */
function periodoListo(): int
{
    return DbContext::system(fn () => DB::table('academic_periods')->insertGetId([
        'name' => '2027-I', 'start_date' => '2027-02-01', 'end_date' => '2027-06-30', 'status' => 'planned', 'preparation_stage' => 'ready',
        'created_at' => now(), 'updated_at' => now(),
    ]));
}

it('CP-RF06-01 activa el período listo cuando no hay otro activo', function () {
    $e = escenario();
    DbContext::system(fn () => DB::table('academic_periods')->where('id', $e['periodo'])->update(['status' => 'closed']));
    $nuevo = periodoListo();
    actingAs($e['administrador']);

    app(PeriodoService::class)->activar($e['administrador'], $nuevo);

    expect(DB::table('academic_periods')->where('status', 'active')->pluck('id')->all())->toBe([$nuevo]);
});

it('CP-RF06-01 solo el Administrador activa un período', function (string $rol) {
    $e = escenario();
    DbContext::system(fn () => DB::table('academic_periods')->where('id', $e['periodo'])->update(['status' => 'closed']));
    $nuevo = periodoListo();

    expect(fn () => app(PeriodoService::class)->activar($e[$rol], $nuevo))->toThrow(AuthorizationException::class);

    expect(DB::table('academic_periods')->where('id', $nuevo)->value('status'))->toBe('planned');
})->with(['coordinador', 'jefe', 'soporte']);
