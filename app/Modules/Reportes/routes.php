<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::view('/inicio', 'modules.reportes.inicio')->name('inicio');
});
