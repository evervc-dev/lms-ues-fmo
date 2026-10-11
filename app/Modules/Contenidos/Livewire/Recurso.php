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
    }

    public function marcarLeido(ContenidoService $contenidos): void
    {
        $contenidos->marcarLeido(auth()->user(), $this->seccionId(), (int) $this->datos()['recurso']->id);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Recurso marcado como completado.'));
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

    /** Enlace embebible de YouTube o Drive, o null (RF12). */
    public static function embebido(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~drive\.google\.com/file/d/([\w-]+)~', $url, $m)) {
            return 'https://drive.google.com/file/d/'.$m[1].'/preview';
        }

        return null;
    }

    public function render(): View
    {
        $datos = $this->datos();

        return $this->paginaDeSeccion('modules.contenidos.recurso', $datos + [
            'video' => $datos['recurso']->resource_type === 'video' ? self::embebido($datos['recurso']->url) : null,
            'esEstudiante' => auth()->user()->hasRole('estudiante'),
        ]);
    }
}
