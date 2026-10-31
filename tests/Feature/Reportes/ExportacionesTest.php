<?php

use App\Modules\Academica\Livewire\PeriodoDetalle;
use App\Modules\Auditoria\Livewire\Auditoria;
use App\Modules\Calificaciones\Livewire\NotasSeccion;
use App\Modules\Calificaciones\Services\CalificacionService;
use App\Modules\Reportes\Livewire\DesempenoDocente;
use App\Modules\Reportes\Livewire\Reportes;
use App\Support\Exportacion;
use App\Support\HojaCalculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Exportación a Excel y PDF (ADR-049)
|--------------------------------------------------------------------------
|
| El libro de calificaciones (RF17), el panel de desempeño (RF33), el período
| cerrado (RF06) y los reportes (RF25) salen en los tres formatos. Auditoría y
| Diagnóstico no ofrecen PDF a propósito: llegan a 10 000 filas.
|
*/

/** El cuerpo de la descarga que devolvió el componente: Livewire lo guarda en base64. */
function descargado(Testable $prueba): string
{
    return base64_decode((string) data_get($prueba->effects, 'download.content'));
}

/** Guarda un contenido en un archivo temporal con su extensión y devuelve la ruta. */
function enArchivo(string $contenido, string $extension): string
{
    $ruta = tempnam(sys_get_temp_dir(), 'export').'.'.$extension;
    file_put_contents($ruta, $contenido);

    return $ruta;
}

it('CP-RF17-08 CP-RF17-12 exporta el libro de calificaciones a Excel con una columna por actividad', function () {
    $e = escenario();
    actingAs($e['docente']);

    $libro = app(CalificacionService::class)->libroExportable($e['docente'], $e['seccion']);
    expect($libro['columnas'][0])->toBe('Carné')
        ->and($libro['columnas'][1])->toBe('Estudiante')
        ->and(end($libro['columnas']))->toBe('Nota final')
        ->and($libro['filas'])->not->toBeEmpty();

    $respuesta = Livewire::test(NotasSeccion::class, ['seccion' => $e['ulid']])->call('exportar', 'xlsx');
    $respuesta->assertFileDownloaded();

    // El .xlsx se vuelve a leer con el mismo lector que usa la importación (ADR-048).
    $ruta = enArchivo(descargado($respuesta), 'xlsx');
    $hoja = HojaCalculo::leer($ruta, 'xlsx');
    unlink($ruta);

    expect($hoja[0])->toBe(array_map('strval', $libro['columnas']))
        ->and($hoja)->toHaveCount(count($libro['filas']) + 1);
});

it('CP-RF17-08 CP-RF17-12 exporta el libro de calificaciones a PDF', function () {
    $e = escenario();
    actingAs($e['docente']);

    $respuesta = Livewire::test(NotasSeccion::class, ['seccion' => $e['ulid']])->call('exportar', 'pdf');
    $respuesta->assertFileDownloaded();

    expect(descargado($respuesta))->toStartWith('%PDF-');
});

it('CP-RF17-12 niega la exportación del libro al estudiante matriculado', function () {
    $e = escenario();
    actingAs($e['estudiante']);

    expect(fn () => app(CalificacionService::class)->libroExportable($e['estudiante'], $e['seccion']))
        ->toThrow(HttpException::class);
});

it('CP-RF33-05 exporta el desempeño docente a Excel y a PDF', function () {
    $e = escenario();
    actingAs($e['jefe']);

    Livewire::test(DesempenoDocente::class)->call('exportar', 'xlsx')->assertFileDownloaded('desempeno-docente-'.now()->format('Y-m-d').'.xlsx');
    Livewire::test(DesempenoDocente::class)->call('exportar', 'pdf')->assertFileDownloaded('desempeno-docente-'.now()->format('Y-m-d').'.pdf');
    Livewire::test(DesempenoDocente::class)->call('exportar', 'csv')->assertFileDownloaded('desempeno-docente-'.now()->format('Y-m-d').'.csv');
});

it('CP-RF06-06 exporta el período con sus cierres por departamento', function () {
    $e = escenario();
    actingAs($e['administrador']);

    $respuesta = Livewire::test(PeriodoDetalle::class, ['periodo' => $e['periodo']])->call('exportar', 'xlsx');
    $respuesta->assertFileDownloaded();

    $ruta = enArchivo(descargado($respuesta), 'xlsx');
    $hoja = HojaCalculo::leer($ruta, 'xlsx');
    unlink($ruta);

    expect($hoja[0])->toBe(['Código', 'Departamento', 'Secciones', 'Matrículas', 'Cierre autorizado', 'Autorizó'])
        ->and(collect($hoja)->skip(1)->pluck(0))->toContain(DB::table('departments')->where('id', $e['dia'])->value('code'));

    Livewire::test(PeriodoDetalle::class, ['periodo' => $e['periodo']])->call('exportar', 'pdf')->assertFileDownloaded();
});

it('CP-RF25-03 exporta el reporte en los tres formatos', function () {
    $e = escenario();
    actingAs($e['administrador']);

    foreach (['xlsx', 'pdf', 'csv'] as $formato) {
        Livewire::test(Reportes::class)->call('exportar', $formato)
            ->assertFileDownloaded('reporte-asistencia-'.now()->format('Y-m-d').'.'.$formato);
    }
});

it('CP-RF05-08 exporta la auditoría a Excel, sin ofrecer PDF', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Auditoria::class)
        ->call('exportar', 'xlsx')->assertFileDownloaded('auditoria-'.now()->format('Y-m-d').'.xlsx');

    // La pantalla no ofrece el PDF: la exportación llega a 10 000 filas.
    actingAs($e['administrador'])->get(route('auditoria'))->assertOk()->assertDontSee("exportar('pdf')", false);
});

it('deja el nombre del archivo sin acentos ni signos', function () {
    expect(Exportacion::nombre('PRN115 · 01 — Programación I'))->toBe('prn115-01-programacion-i')
        ->and(Exportacion::nombre('¿¡!'))->toBe('exportacion');
});

it('escribe un .xlsx que el lector del propio sistema vuelve a leer', function () {
    $respuesta = Exportacion::xlsx('prueba.xlsx', ['Uno', 'Dos'], [['a', 1], ['b', null]], titulo: 'Hoja: prueba/1');

    ob_start();
    $respuesta->sendContent();
    $ruta = enArchivo((string) ob_get_clean(), 'xlsx');
    $hoja = HojaCalculo::leer($ruta, 'xlsx');
    unlink($ruta);

    // El nombre de la hoja pierde los signos que Excel no admite; el contenido vuelve entero.
    expect($hoja[0])->toBe(['Uno', 'Dos'])
        ->and($hoja[1])->toBe(['a', '1']);
});
