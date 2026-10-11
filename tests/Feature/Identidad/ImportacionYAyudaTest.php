<?php

use App\Models\User;
use App\Modules\Comunicacion\Livewire\Ayuda;
use App\Modules\Identidad\Livewire\ImportarUsuarios;
use App\Modules\Identidad\Livewire\Integraciones;
use App\Modules\Reportes\Livewire\Reportes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function csvDeImportacion(array $filas): UploadedFile
{
    $contenido = "carnet,nombres,apellidos,correo,rol,carrera,plan,ciclo\n".implode("\n", array_map(fn ($f) => implode(',', $f), $filas));

    return UploadedFile::fake()->createWithContent('nuevo_ingreso.csv', $contenido);
}

it('previews and imports students of the coordinator career, rejecting invalid rows', function () {
    $e = escenario();
    actingAs($e['coordinador']);
    $archivo = csvDeImportacion([
        ['AB26001', 'Ana', 'Ruiz', 'ab26001@ues.edu.sv', 'estudiante', 'ISI', 'Plan 25', '1'],
        ['', 'Mario', 'Pérez', 'mario@gmail.com', 'estudiante', 'ISI', 'Plan 25', '1'],
        ['', 'Luis', 'Mena', $e['estudiante']->institutional_email, 'estudiante', 'ISI', 'Plan 25', '1'],
        ['', 'Rosa', 'Díaz', 'rd26002@ues.edu.sv', 'docente', 'ISI', 'Plan 25', '1'],
    ]);

    $c = Livewire::test(ImportarUsuarios::class)->set('archivo', $archivo);
    expect($c->get('previa')['validas'])->toBe(1)->and(count($c->get('previa')['errores']))->toBe(3);

    $c->call('importar')->assertRedirect();
    $nueva = User::query()->where('institutional_email', 'ab26001@ues.edu.sv')->first();
    expect($nueva->hasRole('estudiante'))->toBeTrue()
        ->and(DB::table('student_careers')->where('student_id', $nueva->id)->value('career_id'))->toBe($e['isi'])
        ->and(DB::table('import_batch_errors')->count())->toBe(3);
});

it('shows each user only the help manuals of their roles', function () {
    $this->artisan('ayuda:sincronizar')->assertSuccessful();
    $e = escenario();
    actingAs($e['estudiante']);

    Livewire::test(Ayuda::class)->assertSee('Manual del Estudiante')->assertDontSee('Manual del Docente');
    actingAs($e['estudiante'])->get(route('ayuda', ['manual' => 'estudiante']))->assertOk()->assertSee('id="3-inscribirse-en-una-materia-con-clave"', false);
    actingAs($e['estudiante'])->get(route('ayuda', ['manual' => 'administrador']))->assertNotFound();
});

it('keeps integration secrets encrypted and never shows them back', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Integraciones::class)->set('datos.google_workspace.client_id', 'abc.apps.googleusercontent.com')
        ->set('datos.google_workspace.client_secret', 'super-secreto')->set('datos.google_workspace.allowed_domain', 'ues.edu.sv')
        ->call('guardar', 'google_workspace')->assertSet('datos.google_workspace.client_secret', '');

    $guardado = DB::table('integrations')->where('key', 'google_workspace')->value('settings');
    expect($guardado)->not->toContain('super-secreto')
        ->and(json_decode(Crypt::decryptString($guardado), true)['client_secret'])->toBe('super-secreto');
    actingAs($e['administrador'])->get(route('integraciones'))->assertOk()->assertDontSee('super-secreto');
});

it('limits a teacher report to their own sections and exports it as CSV', function () {
    $e = escenario();
    actingAs($e['docente']);

    Livewire::test(Reportes::class)->assertSee('PRN115')->assertDontSee('MAT115')->call('exportar')->assertFileDownloaded('reporte-asistencia-'.now()->format('Y-m-d').'.csv');
});

it('shows the department head the teacher performance of their department', function () {
    $e = escenario();

    actingAs($e['jefe'])->get(route('desempeno-docente'))->assertOk()->assertSeeText([$e['docente']->last_name, 'Puntualidad']);
});
