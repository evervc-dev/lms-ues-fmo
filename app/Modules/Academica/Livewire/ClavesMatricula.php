<?php

namespace App\Modules\Academica\Livewire;

use App\Modules\Academica\Services\MatriculaService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Claves por asignatura (RF29, maqueta 36). La clave se muestra una sola vez: se guarda con hash.
 */
#[Layout('layouts::app')]
class ClavesMatricula extends Component
{
    use PaginaLivewire;

    public ?string $claveNueva = null;

    public ?string $asignaturaNueva = null;

    public string $vence = '';

    #[Url(except: '')]
    public string $buscar = '';

    public function limpiar(): void
    {
        $this->reset('buscar');
    }

    public function generar(int $asignatura, MatriculaService $matricula): void
    {
        $this->validate(['vence' => 'nullable|date|after_or_equal:today'], [], ['vence' => 'vencimiento']);
        $this->claveNueva = $matricula->generarClave(auth()->user(), $asignatura, $this->vence ?: null);
        $this->asignaturaNueva = DB::table('subjects')->where('id', $asignatura)->value('code');
        $this->dispatch('abrir-modal', 'clave-generada');
    }

    public function desactivar(int $asignatura, MatriculaService $matricula): void
    {
        $matricula->desactivarClave(auth()->user(), $asignatura);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('La clave quedó desactivada.'));
    }

    public function render(MatriculaService $matricula): View
    {
        return $this->pagina('modules.academica.claves', [
            'claves' => $matricula->claves(auth()->user(), $this->buscar),
            'pestanas' => [
                ['etiqueta' => __('Estudiantes'), 'url' => route('matricula'), 'activa' => false],
                ['etiqueta' => __('Claves por asignatura'), 'url' => route('matricula.claves'), 'activa' => true],
                ['etiqueta' => __('Solicitudes de cambio de grupo'), 'url' => route('matricula.solicitudes'), 'activa' => false],
            ],
        ]);
    }
}
