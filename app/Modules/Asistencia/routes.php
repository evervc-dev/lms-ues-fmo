<?php

use App\Modules\Asistencia\Livewire\AreasAsistencia;
use App\Modules\Asistencia\Livewire\AsistenciaSeccion;
use App\Modules\Asistencia\Livewire\ClasesCanceladas;
use App\Modules\Asistencia\Livewire\DiagnosticoAsistencia;
use App\Modules\Asistencia\Livewire\EscanearQr;
use App\Modules\Asistencia\Livewire\MiAsistencia;
use App\Modules\Asistencia\Livewire\ProyectarQr;
use App\Modules\Asistencia\Livewire\SesionAsistencia;
use Illuminate\Support\Facades\Route;

// Vistas del registro (config/vistas.php): mismo nombre y URI.
Route::middleware('auth')->group(function (): void {
    Route::livewire('/asistencia/diagnostico', DiagnosticoAsistencia::class)->middleware('permission:asistencia.diagnostico.ver')->name('asistencia.diagnostico');
    Route::livewire('/asistencia/escanear', EscanearQr::class)->middleware('permission:asistencia.marcar')->name('asistencia.escanear');
    Route::livewire('/mi-asistencia', MiAsistencia::class)->middleware('permission:asistencia.marcar')->name('mi-asistencia');
    Route::livewire('/secciones/{seccion}/asistencia', AsistenciaSeccion::class)->middleware('permission:asistencia.ver')->name('secciones.asistencia');
    Route::livewire('/secciones/{seccion}/asistencia/{sesion}', SesionAsistencia::class)->middleware('permission:asistencia.sesion.abrir')->name('secciones.asistencia.sesion');
    Route::livewire('/secciones/{seccion}/asistencia/{sesion}/proyectar', ProyectarQr::class)->middleware('permission:asistencia.sesion.abrir')->name('secciones.asistencia.proyectar');
    Route::livewire('/clases-canceladas', ClasesCanceladas::class)->middleware('permission:clases.cancelar')->name('clases-canceladas');
    Route::livewire('/areas-asistencia', AreasAsistencia::class)->middleware('permission:areas-asistencia.gestionar')->name('areas-asistencia');
});
