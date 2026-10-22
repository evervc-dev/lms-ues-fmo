<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Agregar un recurso a una unidad (RF11, RF12). Va en página y no en un modal: pasa de 6 campos, el
 * formulario cambia según el tipo y lleva subida de archivo (docs/13 Layout/Layout base.md).
 */
#[Layout('layouts::app')]
class NuevoRecurso extends Component
{
    use PaginaDeSeccion;
    use WithFileUploads;

    #[Locked]
    public int $unidadId;

    public string $tipo = 'file';

    public string $tituloRecurso = '';

    public string $descripcion = '';

    public string $url = '';

    public string $texto = '';

    public string $pdf = 'viewer';

    /** @var TemporaryUploadedFile|null */
    public $archivo = null;

    public function mount(int $unidad, ContenidoService $contenidos): void
    {
        $this->unidadId = $unidad;
        // Comprueba el permiso y el alcance sobre la unidad antes de mostrar el formulario.
        $this->unidad($contenidos);
    }

    public function agregar(ContenidoService $contenidos): void
    {
        $this->validate([
            'tipo' => 'required|in:file,page,link,video',
            'tituloRecurso' => 'required|string|max:200',
            'descripcion' => 'nullable|string|max:500',
            'archivo' => 'nullable|file|max:51200',
            'texto' => 'nullable|string|max:20000',
        ], [], ['tituloRecurso' => 'título', 'archivo' => 'archivo']);

        $contenidos->agregarRecurso(auth()->user(), $this->unidadId, [
            'tipo' => $this->tipo, 'titulo' => $this->tituloRecurso, 'descripcion' => $this->descripcion ?: null,
            'url' => $this->url ?: null, 'texto' => $this->texto, 'pdf' => $this->pdf, 'archivo' => $this->archivo,
        ]);

        session()->flash('aviso', ['tipo' => 'exito', 'mensaje' => __('Recurso publicado.')]);
        $this->redirectRoute('secciones.contenidos', ['seccion' => $this->seccion], navigate: true);
    }

    public function render(ContenidoService $contenidos): View
    {
        return $this->paginaDeSeccion('modules.contenidos.nuevo-recurso', [
            'unidad' => $this->unidad($contenidos),
            'tipos' => ContenidoService::TIPOS,
        ]);
    }

    private function unidad(ContenidoService $contenidos): object
    {
        return $contenidos->unidades(auth()->user(), $this->seccionId())
            ->firstWhere('id', $this->unidadId) ?? abort(404);
    }
}
