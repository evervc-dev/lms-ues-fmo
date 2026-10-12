<?php

use App\Models\User;
use App\Modules\Identidad\Livewire\Usuarios;
use App\Modules\Identidad\Services\RolService;
use App\Modules\Identidad\Services\UsuarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/**
 * Usuarios (RF04): el Administrador gestiona, Soporte consulta, el resto no entra.
 */
it('lists users with their roles for the administrator', function () {
    $e = escenario();

    actingAs($e['administrador'])->get(route('usuarios'))
        ->assertOk()
        ->assertSeeText(['Usuarios', $e['docente']->institutional_email, 'Nuevo usuario']);
});

it('lets technical support see users without managing them', function () {
    $e = escenario();

    actingAs($e['soporte'])->get(route('usuarios'))->assertOk()->assertDontSeeText(['Nuevo usuario', 'Desactivar']);
});

it('forbids users to the other roles', function () {
    $e = escenario();

    actingAs($e['coordinador'])->get(route('usuarios'))->assertForbidden();
});

it('filters users by role and text', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Usuarios::class)
        ->set('rol', 'estudiante')
        ->assertSee($e['estudiante']->institutional_email)
        ->assertDontSee($e['docente']->institutional_email);
});

it('creates an institutional account with its role', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Usuarios::class)
        ->set('correo', 'ab12345@ues.edu.sv')->set('nombres', 'Ana')->set('apellidos', 'Ruiz')->set('rolNuevo', 'docente')
        ->call('crear')
        ->assertHasNoErrors()
        ->assertDispatched('aviso');

    expect(User::query()->where('institutional_email', 'ab12345@ues.edu.sv')->first()->hasRole('docente'))->toBeTrue();
});

it('rejects accounts outside the institutional domain', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Usuarios::class)
        ->set('correo', 'ana@gmail.com')->set('nombres', 'Ana')->set('apellidos', 'Ruiz')
        ->call('crear')
        ->assertHasErrors(['correo']);
});

it('deactivates an account with a reason and keeps it', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(Usuarios::class)
        ->call('confirmarDesactivar', $e['docente']->id)
        ->set('motivo', 'Finalizó su contrato.')
        ->call('desactivar')
        ->assertHasNoErrors();

    expect($e['docente']->fresh()->is_active)->toBeFalse()->and($e['docente']->fresh()->deactivated_by)->toBe($e['administrador']->id);
});

it('shows the user record with current assignments', function () {
    $e = escenario();

    actingAs($e['administrador'])->get(route('usuarios.show', $e['docente']->id))
        ->assertOk()
        ->assertSeeText(['Asignaciones vigentes', 'PRN115 · 01']);
});

it('CP-RF03-03 no deja desactivar al último Administrador activo', function () {
    $administrador = usuarioCon('administrador');
    $soporte = usuarioCon('soporte_tecnico');
    actingAs($administrador);
    app(RolService::class)->alternar($administrador, 'soporte_tecnico', 'usuarios.gestionar');
    actingAs($soporte);

    expect(fn () => app(UsuarioService::class)->desactivar($soporte->fresh(), $administrador->id, 'Prueba'))
        ->toThrow(ValidationException::class, 'último Administrador activo')
        ->and($administrador->fresh()->is_active)->toBeTrue();
});
