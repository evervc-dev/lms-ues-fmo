<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\ImportacionService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Importar usuarios (RF04): archivo → vista previa → confirmar → informe del lote.
 */
#[Layout('layouts::app')]
class ImportarUsuarios extends Component
{
    use PaginaLivewire;
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $archivo = null;

    /** @var array<string, mixed>|null */
    public ?array $previa = null;

    public function updatedArchivo(ImportacionService $importacion): void
    {
        $this->validate(['archivo' => 'required|file|mimes:csv,txt|max:5120'], [], ['archivo' => 'archivo']);
        $resultado = $importacion->vistaPrevia(auth()->user(), $this->archivo->getRealPath());
        $this->previa = ['validas' => $resultado['validas']->count(), 'duplicados' => $resultado['duplicados'], 'errores' => $resultado['errores']->take(50)->all(),
            'muestra' => $resultado['validas']->take(10)->map(fn ($f) => [$f['_correo'], trim($f['nombres'].' '.$f['apellidos']), $f['_rol']])->all()];
    }

    public function importar(ImportacionService $importacion): void
    {
        $this->validate(['archivo' => 'required|file|mimes:csv,txt|max:5120'], [], ['archivo' => 'archivo']);
        $lote = $importacion->importar(auth()->user(), $this->archivo->getRealPath(), $this->archivo->getClientOriginalName());
        $this->redirectRoute('usuarios.lote', ['lote' => $lote], navigate: true);
    }

    public function render(ImportacionService $importacion): View
    {
        return $this->pagina('modules.identidad.importar', ['lotes' => $importacion->lotes(auth()->user()), 'columnas' => ImportacionService::COLUMNAS]);
    }
}
