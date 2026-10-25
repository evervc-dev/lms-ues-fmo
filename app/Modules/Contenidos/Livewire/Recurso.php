<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ver recurso (RF11, RF12): PDF, página, enlace o video integrado; registra la apertura (RF13).
 */
#[Layout('layouts::app')]
class Recurso extends Component
{
    use PaginaDeSeccion;

    #[Locked]
    public string $recursoUlid = '';

    /** @var array<string, mixed> */
    private array $datos = [];

    public function mount(string $recurso, ContenidoService $contenidos): void
    {
        $this->recursoUlid = $recurso;
        $this->datos = $contenidos->abrir(auth()->user(), $this->seccionId(), $recurso);
        $this->pdf = (string) ($this->datos['recurso']->pdf_mode ?? 'viewer');
    }

    public string $pdf = '';

    public function marcarLeido(ContenidoService $contenidos): void
    {
        $contenidos->marcarLeido(auth()->user(), $this->seccionId(), (int) $this->datos()['recurso']->id);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Recurso marcado como completado.'));
    }

    /**
     * El docente cambia, ya publicado el archivo, si el PDF se ve incrustado o solo se descarga (RF11).
     */
    public function cambiarModoPdf(ContenidoService $contenidos): void
    {
        $this->validate(['pdf' => 'required|in:'.implode(',', array_keys(ContenidoService::MODOS_PDF))], [], ['pdf' => __('modo')]);

        $contenidos->cambiarModoPdf(auth()->user(), $this->seccionId(), (int) $this->datos()['recurso']->id, $this->pdf);
        $this->datos = [];
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se actualizó cómo se abre el archivo.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(): array
    {
        if ($this->datos === []) {
            $this->datos = app(ContenidoService::class)->abrir(auth()->user(), $this->seccionId(), $this->recursoUlid);
        }

        return $this->datos;
    }

    /**
     * Enlace embebible de YouTube o Drive, o null (RF12). La lógica vive en el Service; aquí solo se delega.
     */
    public static function embebido(?string $url): ?string
    {
        return ContenidoService::embebido($url);
    }

    public function render(ContenidoService $contenidos): View
    {
        $datos = $this->datos();

        return $this->paginaDeSeccion('modules.contenidos.recurso', $datos + [
            'video' => $datos['recurso']->resource_type === 'video' ? ContenidoService::embebido($datos['recurso']->url) : null,
            'esEstudiante' => auth()->user()->hasRole('estudiante'),
            'gestiona' => $contenidos->puedeGestionar(auth()->user(), $this->seccionId()),
            'modosPdf' => ContenidoService::MODOS_PDF,
        ]);
    }
}
