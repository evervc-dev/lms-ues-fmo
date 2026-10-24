<?php

use App\Modules\Identidad\Livewire\Perfil;
use App\Modules\Identidad\Livewire\RolesPermisos;
use App\Modules\Identidad\Livewire\SolicitudesDispositivo;
use App\Support\DbContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

it('shows the student personal data read only', function () {
    $e = escenario();

    actingAs($e['estudiante'])->get(route('perfil'))
        ->assertOk()->assertSeeText(['Datos personales', 'GS21004', 'Ingeniería de Sistemas Informáticos', 'Dispositivo de asistencia']);
});

it('hides the device tab from staff', function () {
    $e = escenario();

    actingAs($e['docente'])->get(route('perfil'))->assertOk()->assertDontSeeText('Dispositivo de asistencia');
    actingAs($e['docente'])->get(route('perfil.dispositivo'))->assertForbidden();
});

it('turns an email notice off and on again', function () {
    $e = escenario();
    actingAs($e['estudiante']);

    Livewire::test(Perfil::class, ['pestana' => 'notificaciones'])->call('alternarCorreo', 'grade.published');
    expect(DB::table('notification_preferences')->where('user_id', $e['estudiante']->id)->value('mail_enabled'))->toBeFalsy();

    Livewire::test(Perfil::class, ['pestana' => 'notificaciones'])->call('alternarCorreo', 'grade.published');
    expect(DB::table('notification_preferences')->where('user_id', $e['estudiante']->id)->value('mail_enabled'))->toBeTruthy();
});

it('CP-RF27-03 lets a student request a phone change once', function () {
    $e = escenario();
    actingAs($e['estudiante']);

    Livewire::test(Perfil::class, ['pestana' => 'dispositivo'])->set('motivo', 'Perdí mi teléfono')->call('solicitarCambio')->assertHasNoErrors();
    Livewire::test(Perfil::class, ['pestana' => 'dispositivo'])->set('motivo', 'Otra vez')->call('solicitarCambio')->assertHasErrors(['motivo']);

    expect(DB::table('device_change_requests')->where('student_id', $e['estudiante']->id)->count())->toBe(1);
});

it('CP-RF27-05 lets support approve a phone change and revokes the old phone', function () {
    $e = escenario();
    DbContext::system(function () use ($e) {
        DB::table('student_devices')->insert(['student_id' => $e['estudiante']->id, 'credential_id' => 'abc', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('device_change_requests')->insert(['student_id' => $e['estudiante']->id, 'reason' => 'Me lo robaron', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    });
    actingAs($e['soporte']);

    Livewire::test(SolicitudesDispositivo::class)->assertSee('Me lo robaron')->call('aprobar');

    expect(DB::table('student_devices')->where('student_id', $e['estudiante']->id)->value('status'))->toBe('revoked')
        ->and(DB::table('device_change_requests')->value('status'))->toBe('approved');
});

it('CP-RF27-05 requires a reason to reject a phone change', function () {
    $e = escenario();
    DbContext::system(fn () => DB::table('device_change_requests')->insert(['student_id' => $e['estudiante']->id, 'reason' => 'Teléfono nuevo', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]));
    actingAs($e['soporte']);

    Livewire::test(SolicitudesDispositivo::class)->call('rechazar')->assertHasErrors(['motivoRechazo']);
    Livewire::test(SolicitudesDispositivo::class)->set('motivoRechazo', 'No coincide la identidad')->call('rechazar')->assertHasNoErrors();

    expect(DB::table('device_change_requests')->value('status'))->toBe('rejected');
});

it('grants and revokes permissions but never removes role management from administrators', function () {
    $e = escenario();
    actingAs($e['administrador']);

    Livewire::test(RolesPermisos::class)->call('alternar', 'docente', 'reportes.ver');
    expect(Role::findByName('docente')->hasPermissionTo('reportes.ver'))->toBeFalse();

    Livewire::test(RolesPermisos::class)->call('alternar', 'administrador', 'roles.gestionar')->assertDispatched('aviso', tipo: 'error');
    expect(Role::findByName('administrador')->hasPermissionTo('roles.gestionar'))->toBeTrue();
});
