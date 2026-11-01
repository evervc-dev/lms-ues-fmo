<?php

namespace App\Modules\Academica\Livewire;

use App\Modules\Academica\Services\CalendarioPeriodoService;
use App\Modules\Academica\Services\PeriodoService;
use App\Modules\Asistencia\Services\CalendarConexionService;
use App\Support\Exportacion;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Detalle del período (RF06, RF34): etapas, cómputos, calendario de evaluaciones con Google Calendar (CP-RF06-04),
 * cierres departamentales y reapertura.
 */
#[Layout('layouts::app')]
class PeriodoDetalle extends Component
{
    use PaginaLivewire;

    public int $periodoId;

    public string $motivo = '';

    public string $tituloFecha = '';

    public string $inicioFecha = '';

    public ?string $finFecha = null;

    public function mount(int $periodo): void
    {
        $this->periodoId = $periodo;
    }

    /**
     * El histórico del período a Excel, PDF o CSV (RF06, ADR-049). El permiso lo exige `detalle()`.
     */
    public function exportar(string $formato, PeriodoService $periodos): StreamedResponse
    {
        $detalle = $periodos->detalleExportable(auth()->user(), $this->periodoId);
        $nombre = 'periodo-'.Exportacion::nombre($detalle['titulo']);

        return match ($formato) {
            'xlsx' => Exportacion::xlsx($nombre.'.xlsx', $detalle['columnas'], $detalle['filas'], titulo: $detalle['titulo'], subtitulo: $detalle['subtitulo']),
            'pdf' => Exportacion::pdf($nombre.'.pdf', 'exportaciones.tabla', $detalle + ['desdeColumna' => 2]),
            default => Exportacion::csv($nombre.'.csv', $detalle['columnas'], $detalle['filas']),
        };
    }

    public function avanzar(PeriodoService $periodos): void
    {
        $this->intentar(fn () => $periodos->avanzarEtapa(auth()->user(), $this->periodoId), __('Etapa actualizada.'));
    }

    public function activar(PeriodoService $periodos): void
    {
        $this->intentar(fn () => $periodos->activar(auth()->user(), $this->periodoId), __('El período quedó en curso.'));
    }

    public function cerrar(PeriodoService $periodos): void
    {
        $this->intentar(function () use ($periodos): void {
            $congelados = $periodos->cerrar(auth()->user(), $this->periodoId);
            $this->dispatch('aviso', tipo: 'exito', mensaje: __('Período cerrado: :n resultados congelados.', ['n' => $congelados]));
        }, null);
    }

    public function reabrir(PeriodoService $periodos): void
    {
        $this->validate(['motivo' => 'required|string|min:5|max:500'], [], ['motivo' => 'motivo']);
        $this->intentar(fn () => $periodos->reabrir(auth()->user(), $this->periodoId, $this->motivo), __('El período quedó en curso de nuevo.'));
        $this->reset('motivo');
        $this->dispatch('cerrar-modal', 'reabrir-periodo');
    }

    /**
     * Agrega una fecha al calendario de evaluaciones (CP-RF06-04). El formato se valida aquí; las fechas del período,
     * en el servicio.
     */
    public function agregarFecha(CalendarioPeriodoService $calendario): void
    {
        $this->finFecha = blank($this->finFecha) ? null : $this->finFecha;
        $this->validate([
            'tituloFecha' => 'required|string|min:3|max:255',
            'inicioFecha' => 'required|date',
            'finFecha' => 'nullable|date',
        ], [], ['tituloFecha' => 'evento', 'inicioFecha' => 'inicio', 'finFecha' => 'fin']);

        try {
            $calendario->agregar(auth()->user(), $this->periodoId, $this->tituloFecha, str_replace('T', ' ', $this->inicioFecha), $this->finFecha === null ? null : str_replace('T', ' ', $this->finFecha));
        } catch (ValidationException $e) {
            $this->setErrorBag(collect($e->errors())->mapWithKeys(fn ($m, $campo) => [['inicio' => 'inicioFecha', 'fin' => 'finFecha'][$campo] ?? 'tituloFecha' => $m])->all());

            return;
        }
        $this->reset('tituloFecha', 'inicioFecha', 'finFecha');
        $this->dispatch('cerrar-modal', 'agregar-fecha');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Fecha agregada al calendario de evaluaciones.'));
    }

    public function eliminarFecha(int $evento, CalendarioPeriodoService $calendario): void
    {
        $this->intentar(fn () => $calendario->eliminar(auth()->user(), $evento), __('Fecha eliminada. Si estaba en Google Calendar, se avisará a los invitados.'));
    }

    public function sincronizarCalendario(CalendarioPeriodoService $calendario): void
    {
        $this->intentar(function () use ($calendario): void {
            $n = $calendario->sincronizar(auth()->user(), $this->periodoId);
            $this->dispatch('aviso', tipo: 'exito', mensaje: trans_choice('{1} Se está enviando 1 fecha a Google Calendar.|[2,*] Se están enviando :count fechas a Google Calendar.', $n));
        }, null);
    }

    private function intentar(callable $accion, ?string $mensaje): void
    {
        try {
            $accion();
            if ($mensaje !== null) {
                $this->dispatch('aviso', tipo: 'exito', mensaje: $mensaje);
            }
        } catch (ValidationException $e) {
            $this->dispatch('aviso', tipo: 'error', mensaje: collect($e->errors())->flatten()->first());
        }
    }

    public function render(PeriodoService $periodos, CalendarioPeriodoService $calendario, CalendarConexionService $conexion): View
    {
        $detalle = $periodos->detalle(auth()->user(), $this->periodoId);
        $detalle += [
            'fechas' => $calendario->eventos(auth()->user(), $this->periodoId),
            'calendarHabilitado' => $conexion->habilitada(),
            'calendarConectado' => $conexion->conectado(auth()->user()),
        ];

        return $this->pagina('modules.academica.periodo-detalle', $detalle + ['etapas' => PeriodoService::ETAPAS, 'estados' => PeriodoService::ESTADOS],
            titulo: __('Período :nombre', ['nombre' => $detalle['periodo']->name]));
    }
}
