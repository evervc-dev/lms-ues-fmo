<?php

namespace App\Modules\Calificaciones\Livewire;

use App\Modules\Calificaciones\Services\CalificacionService;
use App\Support\Alcance;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Vista de sección › Notas (RF17, RF18, maqueta 20): libro de calificaciones del docente, lectura y
 * corrección del Coordinador (período cerrado) y boleta del estudiante por cómputo y por unidad.
 */
#[Layout('layouts::app')]
class NotasSeccion extends Component
{
    use PaginaDeSeccion;

    public ?int $notaId = null;

    public ?float $nuevaNota = null;

    public string $motivo = '';

    public function publicar(int $item, CalificacionService $calificaciones): void
    {
        try {
            $n = $calificaciones->publicar(auth()->user(), $item);
            $this->dispatch('aviso', tipo: 'exito', mensaje: trans_choice('{0} Actividad publicada.|{1} Se publicó 1 nota.|[2,*] Se publicaron :count notas.', $n));
        } catch (ValidationException $e) {
            $this->dispatch('aviso', tipo: 'error', mensaje: collect($e->errors())->flatten()->first());
        }
    }

    public function abrirCorreccion(int $nota): void
    {
        $this->notaId = $nota;
        $this->reset('nuevaNota', 'motivo');
        $this->dispatch('abrir-modal', 'corregir-nota');
    }

    public function corregir(CalificacionService $calificaciones): void
    {
        $this->validate(['nuevaNota' => 'required|numeric|min:0|max:10', 'motivo' => 'required|string|min:5|max:300'], [], ['nuevaNota' => 'nota', 'motivo' => 'motivo']);
        try {
            $calificaciones->corregir(auth()->user(), (int) $this->notaId, (float) $this->nuevaNota, $this->motivo);
        } catch (ValidationException $e) {
            $this->addError('nuevaNota', collect($e->errors())->flatten()->first());

            return;
        }
        $this->dispatch('cerrar-modal', 'corregir-nota');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Nota corregida. El cambio quedó en la auditoría.'));
    }

    public function render(CalificacionService $calificaciones, Alcance $alcance): View
    {
        $usuario = auth()->user();
        $seccion = $this->seccionId();
        $esEstudiante = $alcance->de($usuario, 'calificaciones.ver') === 'P';

        return $this->paginaDeSeccion('modules.calificaciones.notas', [
            'esEstudiante' => $esEstudiante,
            'boleta' => $esEstudiante ? $calificaciones->boleta($usuario, $seccion) : null,
            'libro' => $esEstudiante ? null : $calificaciones->libro($usuario, $seccion),
            'gestiona' => ! $esEstudiante && $alcance->puedeEnSeccion($usuario, 'calificaciones.gestionar', $seccion),
            'corrige' => ! $esEstudiante && $usuario->hasRole('coordinador') && $alcance->puedeEnSeccion($usuario, 'calificaciones.corregir', $seccion),
            'puedeMensajear' => ! $esEstudiante && $alcance->puedeEnSeccion($usuario, 'mensajes.condicionales.enviar', $seccion),
            'servicio' => $calificaciones,
            'minima' => CalificacionService::notaMinima(),
        ]);
    }
}
