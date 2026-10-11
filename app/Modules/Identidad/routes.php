<?php

use App\Modules\Identidad\Livewire\EntrarComo;
use App\Modules\Identidad\Livewire\ImportarUsuarios;
use App\Modules\Identidad\Livewire\Integraciones;
use App\Modules\Identidad\Livewire\LoteImportacion;
use App\Modules\Identidad\Livewire\Perfil;
use App\Modules\Identidad\Livewire\RolesPermisos;
use App\Modules\Identidad\Livewire\SolicitudesDispositivo;
use App\Modules\Identidad\Livewire\UsuarioDetalle;
use App\Modules\Identidad\Livewire\Usuarios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'modules.identidad.login')->name('login');
    Route::livewire('/dev/entrar-como', EntrarComo::class)->name('dev.entrar-como');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

// Vistas del registro (config/vistas.php): mismo nombre y URI.
Route::middleware('auth')->group(function (): void {
    Route::livewire('/usuarios/importar', ImportarUsuarios::class)->middleware('permission:usuarios.importar')->name('usuarios.importar');
    Route::livewire('/usuarios/lotes/{lote}', LoteImportacion::class)->middleware('permission:usuarios.importar')->whereNumber('lote')->name('usuarios.lote');
    Route::livewire('/usuarios', Usuarios::class)->middleware('permission:usuarios.ver')->name('usuarios');
    Route::livewire('/usuarios/{usuario}', UsuarioDetalle::class)->middleware('permission:usuarios.ver')->whereNumber('usuario')->name('usuarios.show');
    Route::livewire('/perfil', Perfil::class)->defaults('pestana', 'datos')->name('perfil');
    Route::livewire('/perfil/dispositivo', Perfil::class)->defaults('pestana', 'dispositivo')->middleware('permission:dispositivo.registrar')->name('perfil.dispositivo');
    Route::livewire('/perfil/notificaciones', Perfil::class)->defaults('pestana', 'notificaciones')->middleware('permission:notificaciones.preferencias')->name('perfil.notificaciones');
    Route::livewire('/perfil/sesiones', Perfil::class)->defaults('pestana', 'sesiones')->middleware('permission:perfil.sesiones.cerrar')->name('perfil.sesiones');
    Route::livewire('/integraciones', Integraciones::class)->middleware('permission:integraciones.gestionar')->name('integraciones');
    Route::livewire('/roles', RolesPermisos::class)->middleware('permission:roles.gestionar')->name('roles');
    Route::livewire('/dispositivos', SolicitudesDispositivo::class)->middleware('permission:dispositivos.gestionar')->name('dispositivos');
});
