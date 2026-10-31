<?php

namespace App\Modules\Reportes\Livewire;

use App\Modules\Reportes\Services\ReporteService;
use App\Support\Exportacion;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes (RF25, maqueta 47): vista previa, exportación CSV y programación por correo.
 */
#[Layout('layouts::app')]
class Reportes extends Component
{
    use PaginaLivewire;

    #[Url(except: 'asistencia')]
    public string $tipo = 'asistencia';

    public string $frecuencia = 'weekly';

    /**
     * El reporte a Excel, PDF o CSV (RF25, ADR-049). El permiso y el alcance los exige `generar()`.
     */
    public function exportar(string $formato, ReporteService $reportes): StreamedResponse
    {
        $reporte = $reportes->generar(auth()->user(), $this->tipo);
        $titulo = __(ReporteService::TIPOS[$this->tipo]);
        $nombre = "reporte-{$this->tipo}-".now()->format('Y-m-d');

        return match ($formato) {
            'xlsx' => Exportacion::xlsx($nombre.'.xlsx', $reporte['columnas'], $reporte['filas'], titulo: $titulo),
            'pdf' => Exportacion::pdf($nombre.'.pdf', 'exportaciones.tabla', [
                'titulo' => $titulo,
                'subtitulo' => null,
                'columnas' => $reporte['columnas'],
                'filas' => $reporte['filas'],
                'desdeColumna' => 2,
            ], orientacion: 'landscape'),
            default => Exportacion::csv($nombre.'.csv', $reporte['columnas'], $reporte['filas']),
        };
    }

    public function programar(ReporteService $reportes): void
    {
        $reportes->programar(auth()->user(), $this->tipo, $this->frecuencia);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Reporte programado: le llegará por correo.'));
    }

    public function cancelar(int $id, ReporteService $reportes): void
    {
        $reportes->cancelarProgramado(auth()->user(), $id);
    }

    public function render(ReporteService $reportes): View
    {
        return $this->pagina('modules.reportes.reportes', [
            'tipos' => ReporteService::TIPOS,
            'reporte' => $reportes->generar(auth()->user(), $this->tipo),
            'programados' => $reportes->programados(auth()->user()),
            'programa' => auth()->user()->checkPermissionTo('reportes.programar'),
        ]);
    }
}
