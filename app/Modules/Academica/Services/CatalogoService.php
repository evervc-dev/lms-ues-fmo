<?php

namespace App\Modules\Academica\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Catálogo (RF07, ADR-034): asignaturas con prerrequisitos, y la estructura institucional
 * (departamentos, carreras, planes y aulas). Lo mantiene el Administrador.
 * Los prerrequisitos se registran pero no se validan al matricular (ADR-030).
 */
class CatalogoService
{
    public function __construct(private Alcance $alcance) {}

    /**
     * @param  array{buscar?: string, departamento?: string}  $filtros
     */
    public function asignaturas(User $actor, array $filtros): LengthAwarePaginator
    {
        $this->alcance->exigir($actor, 'asignaturas.gestionar');
        $buscar = mb_strtolower(trim($filtros['buscar'] ?? ''));

        return DB::table('subjects')->join('departments', 'departments.id', '=', 'subjects.department_id')
            ->select('subjects.*', 'departments.code as departamento',
                DB::raw("(select count(*) from sections s join academic_periods p on p.id = s.period_id where s.subject_id = subjects.id and p.status = 'active') as secciones"))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(subjects.code) like ?', ["%{$buscar}%"])->orWhereRaw('lower(subjects.name) like ?', ["%{$buscar}%"])))
            ->when($filtros['departamento'] ?? null, fn ($q, $d) => $q->where('subjects.department_id', $d))
            ->orderBy('subjects.code')
            ->paginate(25);
    }

    /**
     * Prerrequisitos por asignatura (código => [códigos]).
     *
     * @param  array<int, int>  $ids
     * @return array<int, array<int, string>>
     */
    public function prerrequisitos(array $ids): array
    {
        return DB::table('subject_prerequisites')->join('subjects', 'subjects.id', '=', 'subject_prerequisites.prerequisite_id')
            ->whereIn('subject_prerequisites.subject_id', $ids)->get(['subject_prerequisites.subject_id', 'subjects.code'])
            ->groupBy('subject_id')->map(fn ($g) => $g->pluck('code')->all())->all();
    }

    /**
     * @param  array{codigo: string, nombre: string, creditos: int, departamento: int, prerrequisitos?: array<int, int>}  $datos
     */
    public function guardarAsignatura(User $actor, ?int $id, array $datos): int
    {
        $this->alcance->exigir($actor, 'asignaturas.gestionar');
        $codigo = mb_strtoupper(trim($datos['codigo']));

        if (DB::table('subjects')->whereRaw('upper(code) = ?', [$codigo])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
            throw ValidationException::withMessages(['codigo' => __('Ya existe una asignatura con ese código.')]);
        }
        $prerrequisitos = array_values(array_unique(array_map('intval', $datos['prerrequisitos'] ?? [])));
        if ($id !== null && $this->creaCiclo($id, $prerrequisitos)) {
            throw ValidationException::withMessages(['prerrequisitos' => __('Ese prerrequisito crearía un ciclo (A requiere B y B requiere A).')]);
        }

        return DbContext::run(function () use ($id, $codigo, $datos, $prerrequisitos) {
            $fila = ['code' => $codigo, 'name' => trim($datos['nombre']), 'credits' => (int) $datos['creditos'], 'department_id' => (int) $datos['departamento'], 'updated_at' => now()];
            $id ??= DB::table('subjects')->insertGetId($fila + ['created_at' => now()]);
            DB::table('subjects')->where('id', $id)->update($fila);
            DB::table('subject_prerequisites')->where('subject_id', $id)->delete();
            foreach (array_diff($prerrequisitos, [$id]) as $pre) {
                DB::table('subject_prerequisites')->insert(['subject_id' => $id, 'prerequisite_id' => $pre]);
            }

            return $id;
        }, 'subject.saved');
    }

    /**
     * @return array{departamentos: Collection<int, object>, carreras: Collection<int, object>, aulas: Collection<int, object>}
     */
    public function estructura(User $actor): array
    {
        $this->alcance->exigir($actor, 'asignaturas.gestionar');

        return [
            'departamentos' => DB::table('departments as d')->select('d.*', DB::raw('(select count(*) from subjects s where s.department_id = d.id) as asignaturas'))->orderBy('code')->get(),
            'carreras' => DB::table('careers as c')->join('departments as d', 'd.id', '=', 'c.department_id')
                ->select('c.*', 'd.code as departamento', DB::raw('(select count(*) from student_careers sc where sc.career_id = c.id and sc.status = \'active\') as estudiantes'))
                ->orderBy('c.code')->get()
                ->each(fn ($c) => $c->planes = DB::table('study_plans')->where('career_id', $c->id)->orderBy('name')->pluck('name')->all()),
            'aulas' => DB::table('classrooms')->orderBy('code')->get(),
        ];
    }

    public function guardarAula(User $actor, string $codigo, int $capacidad): void
    {
        $this->alcance->exigir($actor, 'asignaturas.gestionar');
        $codigo = mb_strtoupper(trim($codigo));
        if (DB::table('classrooms')->whereRaw('upper(code) = ?', [$codigo])->exists()) {
            throw ValidationException::withMessages(['aulaCodigo' => __('Ya existe un aula con ese código.')]);
        }
        DbContext::run(fn () => DB::table('classrooms')->insert(['code' => $codigo, 'capacity' => $capacidad, 'created_at' => now(), 'updated_at' => now()]), 'classroom.created');
    }

    /**
     * @param  array<int, int>  $prerrequisitos
     */
    private function creaCiclo(int $asignatura, array $prerrequisitos): bool
    {
        $pendientes = $prerrequisitos;
        $vistos = [];
        while ($pendientes) {
            $actual = array_pop($pendientes);
            if ($actual === $asignatura) {
                return true;
            }
            if (isset($vistos[$actual])) {
                continue;
            }
            $vistos[$actual] = true;
            array_push($pendientes, ...DB::table('subject_prerequisites')->where('subject_id', $actual)->pluck('prerequisite_id')->map(fn ($id) => (int) $id)->all());
        }

        return false;
    }
}
