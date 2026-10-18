<?php

namespace App\Modules\Evaluaciones\Livewire;

use App\Modules\Evaluaciones\Services\CuestionarioService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Intento de cuestionario (RF16, maqueta 10) en el Layout Examen: tiempo del servidor, autoguardado
 * cada 30 s y al cambiar de pregunta, navegación libre o una a una.
 */
#[Layout('layouts::exam')]
class Intento extends Component
{
    #[Locked]
    public string $intentoUlid = '';

    public int $actual = 0;

    /** @var array<int|string, int|string|null> respuesta => opción */
    public array $opciones = [];

    /** @var array<int|string, string|null> respuesta => texto */
    public array $textos = [];

    public function mount(string $intento, CuestionarioService $cuestionarios): void
    {
        $this->intentoUlid = $intento;
        foreach ($cuestionarios->intento(auth()->user(), $intento)['preguntas'] as $p) {
            $this->opciones[$p->respuesta_id] = $p->selected_option_id;
            $this->textos[$p->respuesta_id] = $p->answer_text;
        }
    }

    public function guardar(CuestionarioService $cuestionarios): void
    {
        foreach ($cuestionarios->intento(auth()->user(), $this->intentoUlid)['preguntas'] as $p) {
            if ($p->selected_option_id != ($this->opciones[$p->respuesta_id] ?? null) || $p->answer_text !== ($this->textos[$p->respuesta_id] ?? null)) {
                $cuestionarios->guardarRespuesta(auth()->user(), $this->intentoUlid, (int) $p->respuesta_id,
                    ($this->opciones[$p->respuesta_id] ?? null) ? (int) $this->opciones[$p->respuesta_id] : null, $this->textos[$p->respuesta_id] ?? null);
            }
        }
    }

    public function ir(int $posicion, CuestionarioService $cuestionarios): void
    {
        $this->guardar($cuestionarios);
        $datos = $cuestionarios->intento(auth()->user(), $this->intentoUlid);
        // Una a una solo mientras se responde: un intento terminado se revisa con navegación libre.
        $lineal = $datos['cuestionario']->navigation === 'linear' && $datos['intento']->status === 'in_progress';
        if ($posicion >= 0 && $posicion < $datos['preguntas']->count() && (! $lineal || $posicion > $this->actual)) {
            $this->actual = $posicion;
        }
    }

    public function terminar(CuestionarioService $cuestionarios): void
    {
        $this->guardar($cuestionarios);
        $cuestionarios->terminar(auth()->user(), $this->intentoUlid);
        $datos = $cuestionarios->intento(auth()->user(), $this->intentoUlid);
        session()->flash('aviso', ['tipo' => 'exito', 'mensaje' => __('Intento enviado.')]);
        $this->redirectRoute('secciones.cuestionarios.show', ['seccion' => $datos['cuestionario']->seccion, 'cuestionario' => $datos['cuestionario']->ulid]);
    }

    public function render(CuestionarioService $cuestionarios): View
    {
        $datos = $cuestionarios->intento(auth()->user(), $this->intentoUlid);

        return view('modules.evaluaciones.intento', $datos + ['pregunta' => $datos['preguntas'][$this->actual] ?? null])
            ->title($datos['cuestionario']->title.' · '.$datos['cuestionario']->code);
    }
}
