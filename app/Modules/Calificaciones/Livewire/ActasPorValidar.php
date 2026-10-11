<?php

namespace App\Modules\Calificaciones\Livewire;

use App\Modules\Calificaciones\Services\CalificacionService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Actas por validar (RF34, maqueta 25): el Coordinador valida o devuelve con observaciones.
 */
#[Layout('layouts::app')]
class ActasPorValidar extends Component
{
    use PaginaLivewire;

    #[Url(except: 'published')]
    public string $estado = 'published';

    public ?int $devolverId = null;

    public string $motivo = '';

    public function validar(int $seccion, CalificacionService $calificaciones): void
    {
        $calificaciones->validarActa(auth()->user(), $seccion);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Acta validada.'));
    }

    public function confirmarDevolucion(int $seccion): void
    {
        $this->devolverId = $seccion;
        $this->motivo = '';
        $this->dispatch('abrir-modal', 'devolver-acta');
    }

    public function devolver(CalificacionService $calificaciones): void
    {
        $this->validate(['motivo' => 'required|string|min:5|max:500'], [], ['motivo' => 'observaciones']);
        $calificaciones->devolverActa(auth()->user(), (int) $this->devolverId, $this->motivo);
        $this->dispatch('cerrar-modal', 'devolver-acta');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Acta devuelta al docente.'));
    }

    public function render(CalificacionService $calificaciones): View
    {
        $actas = $calificaciones->actasPorValidar(auth()->user(), $this->estado);
        $minima = CalificacionService::notaMinima();
        $actas->each(function ($a) use ($calificaciones, $minima) {
            $filas = $calificaciones->libro(auth()->user(), (int) $a->section_id)['filas'];
            $a->aprobados = $filas->where('final', '>=', $minima)->count();
            $a->promedio = $filas->isEmpty() ? null : round($filas->avg('final'), 1);
        });

        return $this->pagina('modules.calificaciones.actas', ['actas' => $actas, 'estados' => ['published' => __('Por validar'), 'validated' => __('Validadas'), 'returned' => __('Devueltas')]]);
    }
}
