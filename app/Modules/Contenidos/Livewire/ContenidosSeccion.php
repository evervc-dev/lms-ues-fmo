<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Vista de sección › Contenidos (RF11, RF18, maquetas 06 y 07).
 */
#[Layout('layouts::app')]
class ContenidosSeccion extends Component
{
    use PaginaDeSeccion;
    use WithFileUploads;

    #[Url(except: '')]
    public string $buscar = '';

    /** Filtro por tipo de recurso: clave de ContenidoService::TIPOS o '' para todos. */
    #[Url(except: '')]
    public string $tipo = '';

    public string $tituloUnidad = '';

    public function crearUnidad(ContenidoService $contenidos): void
    {
        $this->validate(['tituloUnidad' => 'required|string|max:150'], [], ['tituloUnidad' => 'título']);
        $contenidos->crearUnidad(auth()->user(), $this->seccionId(), $this->tituloUnidad);
        $this->reset('tituloUnidad');
        $this->dispatch('cerrar-modal', 'nueva-unidad');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Unidad creada.'));
    }

    public function marcarLeido(int $recurso, ContenidoService $contenidos): void
    {
        $contenidos->marcarLeido(auth()->user(), $this->seccionId(), $recurso);
    }

    public function eliminar(int $recurso, ContenidoService $contenidos): void
    {
        $contenidos->eliminar(auth()->user(), $this->seccionId(), $recurso);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se movió a la papelera. Puede restaurarlo durante 30 días.'));
    }

    public function eliminarUnidad(int $unidad, ContenidoService $contenidos): void
    {
        $contenidos->eliminarUnidad(auth()->user(), $this->seccionId(), $unidad);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('La unidad se movió a la papelera. Puede restaurarla durante 30 días.'));
    }

    public function render(ContenidoService $contenidos): View
    {
        $seccion = $this->seccionId();
        $unidades = $contenidos->unidades(auth()->user(), $seccion, $this->buscar, $this->tipo);
        $gestiona = $contenidos->puedeGestionar(auth()->user(), $seccion);
        $esEstudiante = auth()->user()->hasRole('estudiante') && ! $gestiona;
        $total = $unidades->sum(fn ($u) => $u->recursos->count());

        return $this->paginaDeSeccion('modules.contenidos.contenidos', [
            'unidades' => $unidades,
            'gestiona' => $gestiona,
            'esEstudiante' => $esEstudiante,
            'avance' => $total ? 100 * $unidades->sum(fn ($u) => $u->recursos->where('completado', true)->count()) / $total : 0,
            'tipos' => ContenidoService::TIPOS,
        ]);
    }
}
