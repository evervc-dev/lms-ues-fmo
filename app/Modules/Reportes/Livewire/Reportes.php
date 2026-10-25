<?php

namespace App\Modules\Reportes\Livewire;

use App\Modules\Reportes\Services\ReporteService;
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

    public function exportar(ReporteService $reportes): StreamedResponse
    {
        $reporte = $reportes->generar(auth()->user(), $this->tipo);

        return response()->streamDownload(fn () => print (ReporteService::csv($reporte)),
            "reporte-{$this->tipo}-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
