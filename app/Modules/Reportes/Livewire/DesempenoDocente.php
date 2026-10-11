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

    public function exportar(DesempenoService $desempeno): StreamedResponse
    {
        $filas = $desempeno->indicadores(auth()->user());

        return response()->streamDownload(function () use ($filas) {
            $salida = fopen('php://output', 'w');
            fputcsv($salida, ['Docente', 'Departamento', 'Secciones', 'Puntualidad %', 'Recursos', 'Revisión (h)', 'Notas publicadas %']);
            foreach ($filas as $f) {
                fputcsv($salida, [$f->last_name.', '.$f->first_name, $f->departamento, $f->secciones, $f->puntualidad, $f->recursos, $f->revisionHoras, $f->publicadas]);
            }
            fclose($salida);
        }, 'desempeno-docente-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(DesempenoService $desempeno): View
    {
        $filas = $desempeno->indicadores(auth()->user());
        $filas = in_array($this->orden, ['puntualidad', 'recursos', 'publicadas'], true) ? $filas->sortByDesc($this->orden)->values()
            : ($this->orden === 'revisionHoras' ? $filas->sortBy(fn ($f) => $f->revisionHoras ?? INF)->values() : $filas);

        return $this->pagina('modules.reportes.desempeno', [
            'filas' => $filas,
            'promedios' => [
                'puntualidad' => $filas->whereNotNull('puntualidad')->avg('puntualidad'),
                'recursos' => $filas->avg('recursos'),
                'revision' => $filas->whereNotNull('revisionHoras')->avg('revisionHoras'),
            ],
        ]);
    }
}
