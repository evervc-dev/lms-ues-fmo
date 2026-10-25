<?php

namespace App\Modules\Reportes\Livewire;

use App\Modules\Reportes\Services\DesempenoService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Desempeño docente (RF33, maqueta 27).
 */
#[Layout('layouts::app')]
class DesempenoDocente extends Component
{
    use PaginaLivewire;

    #[Url(except: 'last_name')]
    public string $orden = 'last_name';

    /** Período consultado (RF33); vacío es el período en curso. */
    #[Url(except: null)]
    public ?int $periodo = null;

    public function exportar(DesempenoService $desempeno): StreamedResponse
    {
        $filas = $desempeno->indicadores(auth()->user(), $this->periodoElegido($desempeno));

        return response()->streamDownload(function () use ($filas) {
            $salida = fopen('php://output', 'w');
            fputcsv($salida, ['Docente', 'Departamento', 'Secciones', 'Puntualidad %', 'Recursos', 'Revisión (h)', 'Notas publicadas %']);
            foreach ($filas as $f) {
                fputcsv($salida, [$f->last_name.', '.$f->first_name, $f->departamento, $f->secciones, $f->puntualidad, $f->recursos, $f->revisionHoras, $f->publicadas]);
            }
            fclose($salida);
        }, 'desempeno-docente-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * El período de la URL solo vale si es uno de los consultables; si no, el período en curso.
     */
    private function periodoElegido(DesempenoService $desempeno): ?int
    {
        return $desempeno->periodos()->contains('id', $this->periodo) ? $this->periodo : null;
    }

    public function render(DesempenoService $desempeno): View
    {
        $filas = $desempeno->indicadores(auth()->user(), $this->periodoElegido($desempeno));
        $filas = in_array($this->orden, ['puntualidad', 'recursos', 'publicadas'], true) ? $filas->sortByDesc($this->orden)->values()
            : ($this->orden === 'revisionHoras' ? $filas->sortBy(fn ($f) => $f->revisionHoras ?? INF)->values() : $filas);

        return $this->pagina('modules.reportes.desempeno', [
            'filas' => $filas,
            'periodos' => $desempeno->periodos(),
            'promedios' => [
                'puntualidad' => $filas->whereNotNull('puntualidad')->avg('puntualidad'),
                'recursos' => $filas->avg('recursos'),
                'revision' => $filas->whereNotNull('revisionHoras')->avg('revisionHoras'),
            ],
        ]);
    }
}
