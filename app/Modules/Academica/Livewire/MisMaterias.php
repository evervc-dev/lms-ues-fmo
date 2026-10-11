<?php

namespace App\Modules\Academica\Livewire;

use App\Modules\Academica\Services\MatriculaService;
use App\Modules\Academica\Services\PeriodoService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Mis materias (RF29, RF18, maqueta 05): tarjetas con avance e «Inscribirme con clave» en dos pasos.
 */
#[Layout('layouts::app')]
class MisMaterias extends Component
{
    use PaginaLivewire;

    public string $clave = '';

    public ?int $seccionElegida = null;

    /** @var array<string, mixed>|null */
    public ?array $opciones = null;

    public function buscarClave(MatriculaService $matricula): void
    {
        $this->validate(['clave' => 'required|string|max:40'], [], ['clave' => 'clave']);
        $resultado = $matricula->seccionesPorClave(auth()->user(), $this->clave);
        $this->opciones = [
            'asignatura' => (array) $resultado['asignatura'],
            'secciones' => $resultado['secciones']->map(fn ($s) => [
                'id' => $s->id, 'grupo' => $s->code, 'cupo' => $s->max_capacity - $s->inscritos, 'llena' => $s->llena, 'choque' => $s->choque,
                'horario' => $s->horario->map(fn ($h) => [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb'][$h->weekday].' '.substr($h->start_time, 0, 5).'–'.substr($h->end_time, 0, 5).($h->aula ? ' · '.$h->aula : ''))->implode(' · '),
            ])->all(),
        ];
    }

    public function inscribirme(MatriculaService $matricula): void
    {
        $this->validate(['seccionElegida' => 'required|integer'], [], ['seccionElegida' => 'sección']);
        try {
            $matricula->automatricular(auth()->user(), $this->clave, (int) $this->seccionElegida);
        } catch (ValidationException $e) {
            $this->addError('seccionElegida', collect($e->errors())->flatten()->first());

            return;
        }
        $this->reset('clave', 'seccionElegida', 'opciones');
        $this->dispatch('cerrar-modal', 'inscribirme');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Quedó inscrito en la materia.'));
    }

    public function render(): View
    {
        $usuario = auth()->user();
        $materias = DB::table('enrollments as e')->join('sections as s', 's.id', '=', 'e.section_id')->join('subjects as a', 'a.id', '=', 's.subject_id')
            ->where('e.student_id', $usuario->id)->where('e.status', 'active')->where('e.period_id', PeriodoService::activoId())
            ->select('e.id', 's.ulid', 's.code as grupo', 'a.code', 'a.name',
                DB::raw('(select count(*) from resources r join units u on u.id = r.unit_id where u.section_id = s.id and r.deleted_at is null and u.deleted_at is null) as recursos'),
                DB::raw('(select count(*) from resource_progress p where p.enrollment_id = e.id) as completados'),
                DB::raw("(select users.first_name || ' ' || users.last_name from teaching_assignments t join users on users.id = t.teacher_id where t.section_id = s.id and t.is_responsible = true and t.ended_at is null limit 1) as docente"))
            ->orderBy('a.code')->get();

        return $this->pagina('modules.academica.mis-materias', ['materias' => $materias]);
    }
}
