<?php

namespace App\Modules\Calificaciones\Livewire;

use App\Modules\Calificaciones\Services\RevisionService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Vista de sección › Revisiones (RF35): el docente resuelve las solicitudes de revisión ítem por ítem; el
 * Coordinador las consulta sin resolverlas.
 */
#[Layout('layouts::app')]
class RevisionesSeccion extends Component
{
    use PaginaDeSeccion;

    #[Url(except: 'pending')]
    public string $estado = 'pending';

    #[Locked]
    public ?string $abierta = null;

    /** @var array<int|string, array{cambiar?: bool, valor?: float|int|string|null, respuesta?: string}> ítem => decisión */
    public array $decisiones = [];

    public string $respuesta = '';

    public function abrir(string $solicitud, RevisionService $revisiones): void
    {
        $this->abierta = $solicitud;
        $this->reset('decisiones', 'respuesta');
        foreach ($revisiones->detalle(auth()->user(), $this->seccionId(), $solicitud)['items'] as $item) {
            $this->decisiones[$item->id] = ['cambiar' => false, 'valor' => null, 'respuesta' => ''];
        }
        $this->resetValidation();
        $this->dispatch('abrir-modal', 'resolver-revision');
    }

    public function resolver(RevisionService $revisiones): void
    {
        $this->validate([
            'decisiones' => 'array',
            'decisiones.*.cambiar' => 'nullable|boolean',
            'decisiones.*.valor' => 'nullable|numeric',
            'decisiones.*.respuesta' => 'nullable|string|max:2000',
            'respuesta' => 'nullable|string|max:2000',
        ]);
        $revisiones->resolver(auth()->user(), $this->seccionId(), (string) $this->abierta, $this->decisiones, $this->respuesta);

        $this->dispatch('cerrar-modal', 'resolver-revision');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Solicitud resuelta. Se avisó al estudiante.'));
        $this->abierta = null;
    }

    public function render(RevisionService $revisiones): View
    {
        $seccionId = $this->seccionId();

        return $this->paginaDeSeccion('modules.calificaciones.revisiones-seccion', [
            'solicitudes' => $revisiones->deSeccion(auth()->user(), $seccionId, $this->estado),
            'detalle' => $this->abierta ? $revisiones->detalle(auth()->user(), $seccionId, $this->abierta) : null,
            'estados' => RevisionService::ESTADOS,
        ]);
    }
}
