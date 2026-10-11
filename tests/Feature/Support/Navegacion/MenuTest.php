<?php

use App\Models\User;
use App\Support\DbContext;
use App\Support\Navegacion\Menu;
use App\Support\Navegacion\Opcion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * Menú unificado (ADR-034, docs/13 Layout/Layout base.md).
 *
 * @return array<string, array<int, string>> título del grupo (o «—») => claves de sus opciones
 */
function menuDe(User $usuario): array
{
    $menu = app(Menu::class)->para($usuario);

    return collect($menu['grupos'])->mapWithKeys(fn (array $grupo) => [
        $grupo['titulo'] ?? '—' => array_map(fn (Opcion $opcion) => $opcion->clave, $grupo['opciones']),
    ])->all();
}

it('shows a student only the study and account groups', function () {
    expect(menuDe(usuarioCon('estudiante')))->toBe([
        '—' => ['inicio'],
        'Estudio' => ['escanear-qr', 'mis-materias', 'mis-notas', 'mi-asistencia'],
        'Cuenta' => ['perfil', 'ayuda'],
    ]);
});

it('joins the groups of a coordinator who also teaches', function () {
    $menu = menuDe(usuarioCon('coordinador', 'docente'));

    expect(array_keys($menu))->toBe(['—', 'Docencia', 'Coordinación', 'Consultas', 'Cuenta'])
        ->and($menu['Coordinación'])->toContain('matricula', 'actas', 'importar-estudiantes');
});

it('does not give teachers the enrollment option although they hold matricula.gestionar', function () {
    $menu = menuDe(usuarioCon('docente'));

    expect(collect($menu)->flatten())->not->toContain('matricula');
});

it('shows a shared option once, in the first group that grants it', function () {
    $menu = menuDe(usuarioCon('coordinador', 'administrador'));

    expect(collect($menu)->flatten()->filter(fn ($clave) => $clave === 'carga-academica'))->toHaveCount(1)
        ->and($menu['Coordinación'])->toContain('carga-academica')
        ->and($menu['Administración'])->not->toContain('carga-academica');
});

it('hides an option when the role loses its permission', function () {
    $usuario = usuarioCon('jefe_departamento');
    DbContext::system(fn () => Role::findByName('jefe_departamento')->revokePermissionTo('auditoria.ver'));

    expect(menuDe($usuario->fresh())['Consultas'])->not->toContain('auditoria');
});

it('disables options whose route does not exist yet', function () {
    $opciones = collect(app(Menu::class)->para(usuarioCon('estudiante'))['grupos'])->flatMap(fn ($grupo) => $grupo['opciones'])->keyBy('clave');

    expect($opciones['inicio']->url)->toBe(route('inicio'))
        ->and($opciones['mis-materias']->url)->toBeNull()
        ->and($opciones['mis-materias']->disponible())->toBeFalse();
});

it('shows group titles only when there are at least two titled groups', function () {
    expect(app(Menu::class)->para(usuarioCon('soporte_tecnico'))['conTitulos'])->toBeTrue();

    $sinRol = DbContext::system(fn () => User::factory()->create());
    expect(app(Menu::class)->para($sinRol)['conTitulos'])->toBeFalse();
});
