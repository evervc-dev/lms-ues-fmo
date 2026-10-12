<?php

namespace App\Modules\Auditoria\Livewire;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Auditoría (RF05, maqueta 28): eventos inmutables con filtros, detalle antes/después y exportación CSV.
 */
#[Layout('layouts::app')]
class Auditoria extends Component
{
    use PaginaLivewire;
    use WithPagination;

    #[Url(except: '')]
    public string $desde = '';

    #[Url(except: '')]
    public string $hasta = '';

    #[Url(except: '')]
    public string $accion = '';

    #[Url(except: '')]
    public string $entidad = '';

    #[Url(except: '')]
    public string $buscar = '';

    public ?int $detalle = null;

    public function updating(string $propiedad): void
    {
        if ($propiedad !== 'detalle') {
            $this->resetPage();
        }
    }

    #[Computed]
    public function eventos(): LengthAwarePaginator
    {
        return app(AuditoriaService::class)->listar(auth()->user(), [
            'desde' => $this->desde, 'hasta' => $this->hasta, 'accion' => $this->accion, 'entidad' => $this->entidad, 'buscar' => $this->buscar,
        ]);
    }

    public function ver(int $evento): void
    {
        $this->detalle = $evento;
        $this->dispatch('abrir-modal', 'detalle-auditoria');
    }

    public function exportar(AuditoriaService $auditoria): StreamedResponse
    {
        $reporte = $auditoria->exportar(auth()->user(), [
            'desde' => $this->desde, 'hasta' => $this->hasta, 'accion' => $this->accion, 'entidad' => $this->entidad, 'buscar' => $this->buscar,
        ]);

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // BOM: Excel abre bien los acentos.
            fputcsv($salida, $reporte['columnas']);
            foreach ($reporte['filas'] as $fila) {
                fputcsv($salida, $fila);
            }
            fclose($salida);
        }, 'auditoria-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(AuditoriaService $auditoria): View
    {
        $global = auth()->user()->hasRole('administrador');

        return $this->pagina('modules.auditoria.auditoria', [
            'entidades' => $auditoria->entidades(auth()->user()),
            'evento' => $this->detalle ? $this->eventos->getCollection()->firstWhere('id', $this->detalle) : null,
            'subtitulo' => $global ? __('Todos los eventos del sistema.') : __('Solo los eventos de su departamento (ADR-029).'),
        ]);
    }
}
