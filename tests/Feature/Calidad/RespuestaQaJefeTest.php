<?php

use App\Modules\Academica\Livewire\Oferta;
use App\Modules\Academica\Services\OfertaService;
use App\Modules\Calificaciones\Livewire\Cierre;
use App\Support\DbContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/**
 * Correcciones del informe de QA del rol Jefe de Departamento (31/10/2026): la oferta dice la carrera y el
 * ciclo de cada asignatura, el cierre explica por qué no se puede autorizar y el panel aclara de quién son
 * sus cifras.
 */

/** Una segunda carrera, en el departamento de Matemática, con MAT115 en el ciclo 2 de su plan. */
function carreraDeMatematica(array $e): int
{
    return DbContext::system(function () use ($e) {
        $carrera = DB::table('careers')->insertGetId(['department_id' => $e['dcnm'], 'code' => 'LMA', 'name' => 'Licenciatura en Matemática', 'created_at' => now(), 'updated_at' => now()]);
        $plan = DB::table('study_plans')->insertGetId(['career_id' => $carrera, 'name' => 'Plan 20', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('career_subjects')->insert(['study_plan_id' => $plan, 'subject_id' => $e['mat'], 'cycle' => 2]);

        return $carrera;
    });
}

/* ------------------------------------------------------------------ Oferta por carrera y ciclo (RF10) */

it('la oferta muestra la carrera y el ciclo del plan de cada asignatura, y avisa la que no tiene plan', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Oferta::class)
        ->assertSee('ISI · Ciclo 1')
        ->assertSee('Sin plan de estudios asignado');
});

it('la oferta filtra por carrera dentro del alcance', function () {
    $e = escenario();
    $lma = carreraDeMatematica($e);
    $oferta = app(OfertaService::class);

    expect($oferta->estadisticas($e['administrador'])['filas']->pluck('code')->all())->toBe(['MAT115', 'PRN115'])
        ->and($oferta->estadisticas($e['administrador'], $e['isi'])['filas']->pluck('code')->all())->toBe(['PRN115'])
        ->and($oferta->estadisticas($e['administrador'], $lma)['filas']->pluck('code')->all())->toBe(['MAT115'])
        ->and($oferta->estadisticas($e['administrador'])['carreras']->pluck('code')->all())->toBe(['ISI', 'LMA']);
});

it('el filtro de carrera solo ofrece las del alcance e ignora una carrera ajena', function () {
    $e = escenario();
    $lma = carreraDeMatematica($e);

    $delJefe = app(OfertaService::class)->estadisticas($e['jefe'], $lma);
    expect($delJefe['carreras']->pluck('code')->all())->toBe(['ISI'])
        ->and($delJefe['carrera'])->toBeNull()
        ->and($delJefe['filas']->pluck('code')->all())->toBe(['PRN115']);

    actingAs($e['coordinador']);
    Livewire::withQueryParams(['carrera' => (string) $lma])->test(Oferta::class)
        ->assertSet('filtroCarrera', '')
        ->assertDontSee('MAT115');
});

/* ------------------------------------------------------------------ Aviso del cierre (RF34) */

it('el cierre explica al Jefe cuántas actas faltan y cuáles mientras el botón está deshabilitado', function () {
    $e = escenario();
    actingAs($e['jefe']);

    Livewire::test(Cierre::class)
        ->assertSee('Todavía no puede autorizar el cierre')
        ->assertSee('Falta 1 acta por validar de 1.')
        ->assertSee('Secciones pendientes: PRN115-01.');
});

it('con todas las actas validadas el cierre ya no muestra el aviso', function () {
    $e = escenario();
    DbContext::system(fn () => DB::table('grade_sheets')->insert([
        'section_id' => $e['seccion'], 'status' => 'validated', 'published_by' => $e['docente']->id, 'published_at' => now(),
        'validated_by' => $e['coordinador']->id, 'validated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]));
    actingAs($e['jefe']);

    Livewire::test(Cierre::class)->assertDontSee('Todavía no puede autorizar el cierre');
});

/* ------------------------------------------------------------------ Etiquetas del panel (RF24) */

it('el panel del Jefe dice que la asistencia y la matrícula son de los estudiantes', function () {
    $e = escenario();

    actingAs($e['jefe'])->get(route('inicio'))->assertOk()
        ->assertSeeText(['Matrículas activas de estudiantes', 'Asistencia de estudiantes', 'no incluye la de los docentes', 'Secciones sin docente asignado'])
        ->assertDontSeeText('Matrícula del período');
});
