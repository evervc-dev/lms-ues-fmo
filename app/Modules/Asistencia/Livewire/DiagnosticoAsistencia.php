<?php

namespace App\Modules\Asistencia\Livewire;

use App\Modules\Asistencia\Services\DiagnosticoService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Diagnóstico de asistencia (RF20, maqueta 31). Solo lectura, con filtros de fecha y motivo y exportación.
 */
#[Layout('layouts::app')]
class DiagnosticoAsistencia extends Component
{
    use PaginaLivewire;

    #[Url(except: '')]
    public string $buscar = '';

    #[Url(except: '')]
    public string $desde = '';

    #[Url(except: '')]
    public string $hasta = '';

    #[Url(except: DiagnosticoService::SOLO_RECHAZOS)]
    public string $motivo = DiagnosticoService::SOLO_RECHAZOS;

    /**
     * @return array{buscar: string, desde: string, hasta: string, motivo: string}
     */
    private function filtros(): array
    {
        return ['buscar' => $this->buscar, 'desde' => $this->desde, 'hasta' => $this->hasta, 'motivo' => $this->motivo];
    }

    public function hoy(): void
    {
        $this->desde = $this->hasta = now()->toDateString();
    }

    public function limpiar(): void
    {
        $this->reset('buscar', 'desde', 'hasta', 'motivo');
    }

    public function exportar(DiagnosticoService $diagnostico): StreamedResponse
    {
        $reporte = $diagnostico->exportar(auth()->user(), $this->filtros());

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // BOM: Excel abre bien los acentos.
            fputcsv($salida, $reporte['columnas']);
            foreach ($reporte['filas'] as $fila) {
                fputcsv($salida, $fila);
            }
            fclose($salida);
        }, 'diagnostico-asistencia-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(DiagnosticoService $diagnostico): View
    {
        return $this->pagina('modules.asistencia.diagnostico', [
            'intentos' => $diagnostico->intentos(auth()->user(), $this->filtros()),
            'hoy' => $diagnostico->resumenDeHoy(auth()->user()),
            'motivos' => DiagnosticoService::MOTIVOS,
            'conRango' => $this->desde !== '' || $this->hasta !== '',
        ]);
    }
}
