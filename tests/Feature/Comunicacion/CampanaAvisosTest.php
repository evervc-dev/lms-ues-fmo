<?php

use App\Models\User;
use App\Modules\Comunicacion\Livewire\CampanaAvisos;
use App\Modules\Comunicacion\Livewire\Notificaciones;
use App\Modules\Comunicacion\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function avisar(User $usuario, string $dedup, string $titulo = 'Nota publicada: Parcial 1'): void
{
    Notification::sendNow($usuario, new Aviso('grade.published', $titulo, 'Ya puede ver su nota.', '/mis-notas', $dedup));
}

it('CP-RF23-01 un aviso sale por la bandeja y por Reverb', function () {
    $aviso = new Aviso('grade.published', 'Nota publicada', 'Cuerpo', '/mis-notas', 'k1');

    expect($aviso->via(new User))->toContain('broadcast');
    expect($aviso->toBroadcast(new User)->data)->toBe(['title' => 'Nota publicada', 'body' => 'Cuerpo', 'url' => '/mis-notas', 'event_code' => 'grade.published']);
});

it('CP-RF23-01 el aviso se transmite por el canal privado de su dueño', function () {
    $estudiante = usuarioCon('estudiante');
    Event::fake([BroadcastNotificationCreated::class]);

    avisar($estudiante, 'k2');

    Event::assertDispatched(BroadcastNotificationCreated::class, function (BroadcastNotificationCreated $evento) use ($estudiante) {
        return array_map(fn ($canal) => $canal->name, $evento->broadcastOn()) === ['private-App.Models.User.'.$estudiante->id];
    });
});

it('CP-RF23-01 solo su dueño se autoriza en el canal privado de avisos', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k', 'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => '1']);
    Broadcast::purge();
    require base_path('routes/channels.php');
    $dueno = usuarioCon('estudiante');
    $otro = usuarioCon('estudiante');
    $datos = ['socket_id' => '123.456', 'channel_name' => 'private-App.Models.User.'.$dueno->id];

    $this->actingAs($dueno)->post('/broadcasting/auth', $datos)->assertOk();
    $this->actingAs($otro)->post('/broadcasting/auth', $datos)->assertForbidden();
});

it('CP-RF23-01 la campana sube el número y avisa cuando llega un aviso', function () {
    $estudiante = usuarioCon('estudiante');
    $campana = Livewire::actingAs($estudiante)->test(CampanaAvisos::class, ['sinLeer' => 0])->assertSet('sinLeer', 0);

    avisar($estudiante, 'k3');
    $campana->call('llegoAviso', ['title' => 'Nota publicada: Parcial 1'])
        ->assertSet('sinLeer', 1)
        ->assertDispatched('campana-nueva')
        ->assertDispatched('aviso', tipo: 'info', mensaje: 'Nota publicada: Parcial 1');
});

it('CP-RF23-01 un aviso repetido que la bandeja ignoró no vuelve a sonar', function () {
    $estudiante = usuarioCon('estudiante');
    avisar($estudiante, 'repetido');
    avisar($estudiante, 'repetido');

    Livewire::actingAs($estudiante)->test(CampanaAvisos::class, ['sinLeer' => 1])
        ->call('llegoAviso', ['title' => 'x'])
        ->assertSet('sinLeer', 1)
        ->assertNotDispatched('campana-nueva')
        ->assertNotDispatched('aviso');
});

it('CP-RF23-01 la campana no cuenta los avisos de otro usuario', function () {
    $estudiante = usuarioCon('estudiante');
    avisar(usuarioCon('estudiante'), 'ajeno');

    Livewire::actingAs($estudiante)->test(CampanaAvisos::class)
        ->call('refrescar')
        ->assertSet('sinLeer', 0)
        ->assertNotDispatched('campana-nueva');
});

it('CP-RF23-01 la campana vuelve a consultar cada vez que se marcan avisos como leídos', function () {
    $estudiante = usuarioCon('estudiante');
    avisar($estudiante, 'k5');
    $campana = Livewire::actingAs($estudiante)->test(CampanaAvisos::class, ['sinLeer' => 1]);

    Livewire::actingAs($estudiante)->test(Notificaciones::class)->call('marcarTodas')->assertDispatched('avisos-actualizados');
    $campana->dispatch('avisos-actualizados')->assertSet('sinLeer', 0);
});
