<?php

use App\Modules\Identidad\Livewire\EntrarComo;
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
