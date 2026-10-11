<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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

    public string $tituloUnidad = '';

    public ?int $unidadId = null;

    public string $tipo = 'file';

    public string $tituloRecurso = '';

    public string $descripcion = '';

    public string $url = '';

    public string $texto = '';

    public string $pdf = 'viewer';

    /** @var TemporaryUploadedFile|null */
    public $archivo = null;

    public function crearUnidad(ContenidoService $contenidos): void
    {
        $this->validate(['tituloUnidad' => 'required|string|max:150'], [], ['tituloUnidad' => 'título']);
        $contenidos->crearUnidad(auth()->user(), $this->seccionId(), $this->tituloUnidad);
        $this->reset('tituloUnidad');
        $this->dispatch('cerrar-modal', 'nueva-unidad');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Unidad creada.'));
    }

    public function nuevoRecurso(int $unidad): void
    {
        $this->reset('tipo', 'tituloRecurso', 'descripcion', 'url', 'texto', 'pdf', 'archivo');
        $this->unidadId = $unidad;
        $this->resetValidation();
        $this->dispatch('abrir-modal', 'nuevo-recurso');
    }

    public function agregarRecurso(ContenidoService $contenidos): void
    {
        $this->validate([
            'tipo' => 'required|in:file,page,link,video',
            'tituloRecurso' => 'required|string|max:200',
            'descripcion' => 'nullable|string|max:500',
            'archivo' => 'nullable|file|max:51200',
            'texto' => 'nullable|string|max:20000',
        ], [], ['tituloRecurso' => 'título', 'archivo' => 'archivo']);
        $contenidos->agregarRecurso(auth()->user(), (int) $this->unidadId, [
            'tipo' => $this->tipo, 'titulo' => $this->tituloRecurso, 'descripcion' => $this->descripcion ?: null, 'url' => $this->url ?: null,
            'texto' => $this->texto, 'pdf' => $this->pdf, 'archivo' => $this->archivo,
        ]);
        $this->dispatch('cerrar-modal', 'nuevo-recurso');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Recurso publicado.'));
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

    public function render(ContenidoService $contenidos): View
    {
        $seccion = $this->seccionId();
        $unidades = $contenidos->unidades(auth()->user(), $seccion, $this->buscar);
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
