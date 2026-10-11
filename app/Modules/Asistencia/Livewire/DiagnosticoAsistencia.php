<?php

namespace App\Modules\Asistencia\Livewire;

use App\Modules\Asistencia\Services\DiagnosticoService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Diagnóstico de asistencia (RF20, maqueta 31). Solo lectura.
 */
#[Layout('layouts::app')]
class DiagnosticoAsistencia extends Component
{
    use PaginaLivewire;

    #[Url(except: '')]
    public string $buscar = '';

    public function render(DiagnosticoService $diagnostico): View
    {
        return $this->pagina('modules.asistencia.diagnostico', [
            'intentos' => $diagnostico->intentos(auth()->user(), $this->buscar),
            'hoy' => $diagnostico->resumenDeHoy(auth()->user()),
            'motivos' => DiagnosticoService::MOTIVOS,
        ]);
    }
}
