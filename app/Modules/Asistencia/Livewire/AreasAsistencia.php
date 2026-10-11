<?php

namespace App\Modules\Asistencia\Livewire;

use App\Modules\Asistencia\Services\AsistenciaService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Áreas de asistencia (RF26, maqueta 34): centro y radio. El mapa interactivo (Leaflet) y los
 * polígonos llegan cuando se apruebe la librería.
 */
#[Layout('layouts::app')]
class AreasAsistencia extends Component
{
    use PaginaLivewire;

    public ?int $areaId = null;

    public string $nombre = '';

    public string $latitud = '';

    public string $longitud = '';

    public int $radio = 150;

    public function editar(int $id, AsistenciaService $asistencia): void
    {
        $a = $asistencia->areas(auth()->user())->firstWhere('id', $id) ?? abort(404);
        $this->areaId = $id;
        $this->nombre = $a->name;
        $this->latitud = (string) $a->center_lat;
        $this->longitud = (string) $a->center_lng;
        $this->radio = (int) $a->radius_m;
        $this->dispatch('abrir-modal', 'area');
    }

    public function nueva(): void
    {
        $this->reset('areaId', 'nombre', 'latitud', 'longitud', 'radio');
        $this->dispatch('abrir-modal', 'area');
    }

    public function guardar(AsistenciaService $asistencia): void
    {
        $this->validate(['nombre' => 'required|string|max:120', 'latitud' => 'required|numeric', 'longitud' => 'required|numeric', 'radio' => 'required|integer'],
            [], ['latitud' => 'latitud', 'longitud' => 'longitud']);
        $asistencia->guardarArea(auth()->user(), $this->areaId, $this->nombre, (float) $this->latitud, (float) $this->longitud, $this->radio);
        $this->dispatch('cerrar-modal', 'area');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Área guardada.'));
    }

    public function alternar(int $id, AsistenciaService $asistencia): void
    {
        $asistencia->alternarArea(auth()->user(), $id);
    }

    public function render(AsistenciaService $asistencia): View
    {
        return $this->pagina('modules.asistencia.areas', ['areas' => $asistencia->areas(auth()->user())]);
    }
}
