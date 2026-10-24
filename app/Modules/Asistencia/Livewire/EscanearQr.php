<?php

namespace App\Modules\Asistencia\Livewire;

use App\Modules\Asistencia\Services\AsistenciaService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Escanear QR (RF20, RF28, maqueta 04). Hoy funciona el código temporal (RF28); la lectura del QR con
 * cámara, GPS y token de dispositivo (ADR-045) se habilita cuando se aprueben sus librerías (Plan de implementación §7).
 */
#[Layout('layouts::app')]
class EscanearQr extends Component
{
    use PaginaLivewire;

    public string $codigo = '';

    public ?string $registrado = null;

    public function usarCodigo(AsistenciaService $asistencia): void
    {
        $this->validate(['codigo' => 'required|digits:6'], [], ['codigo' => 'código']);
        $this->registrado = $asistencia->usarCodigo(auth()->user(), $this->codigo);
        $this->reset('codigo');
    }

    public function render(): View
    {
        return $this->pagina('modules.asistencia.escanear');
    }
}
