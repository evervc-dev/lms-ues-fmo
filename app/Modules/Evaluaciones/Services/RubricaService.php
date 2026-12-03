<?php

namespace App\Modules\Evaluaciones\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rúbrica de una tarea (RF15, ADR-006, ADR-065). Se arma dentro de la tarea, no en una lista aparte, y solo la llevan
 * las tareas: los exámenes se califican por pregunta. Cada criterio tiene su puntaje máximo y los máximos suman 10;
 * al calificar, el docente escribe los puntos de cada criterio, de 0 a ese máximo. Queda fija desde la primera
 * calificación.
 */
class RubricaService
{
    public function __construct(private Alcance $alcance) {}

    /**
     * Los criterios deben ser al menos uno y sus máximos sumar 10. A lo sumo uno es de puntualidad (ADR-097), y sus
     * puntos por entrega tardía van de 0 a su máximo.
     *
     * @param  array<int, array{nombre: string, maximo: float, tardia?: float|null}>  $criterios
     *
     * @throws ValidationException
     */
    public function validar(array $criterios): void
    {
        $total = array_sum(array_column($criterios, 'maximo'));
        if ($criterios === [] || abs($total - 10) > 0.001) {
            throw ValidationException::withMessages(['criterios' => __('Los puntos máximos de los criterios deben sumar 10 (suman :t).', ['t' => $total])]);
        }
        $puntualidad = array_filter($criterios, fn (array $c) => ($c['tardia'] ?? null) !== null);
        if (count($puntualidad) > 1) {
            throw ValidationException::withMessages(['criterios' => __('Solo un criterio puede ser de entrega a tiempo.')]);
        }
        foreach ($puntualidad as $c) {
            if ((float) $c['tardia'] < 0 || (float) $c['tardia'] > (float) $c['maximo']) {
                throw ValidationException::withMessages(['criterios' => __('Los puntos por entrega tardía de «:c» van de 0 a :m.', ['c' => $c['nombre'], 'm' => $c['maximo']])]);
            }
        }
    }

    /**
     * Filas del editor de criterios (con `puntualidad` y `tardia`) a los datos que guarda el servicio.
     *
     * @param  array<int, array<string, mixed>>  $filas
     * @return array<int, array{nombre: string, maximo: float, tardia: float|null}>
     */
    public static function deFormulario(array $filas): array
    {
        return array_values(array_map(fn (array $c) => ['nombre' => (string) $c['nombre'], 'maximo' => (float) $c['maximo'],
            'tardia' => ($c['puntualidad'] ?? false) ? (float) ($c['tardia'] ?? 0) : null], $filas));
    }

    /**
     * Criterios guardados a las filas del editor.
     *
     * @param  Collection<int, \stdClass>  $criterios
     * @return array<int, array{nombre: string, maximo: float, puntualidad: bool, tardia: float}>
     */
    public static function aFormulario(Collection $criterios): array
    {
        return $criterios->map(fn ($c) => ['nombre' => (string) $c->name, 'maximo' => (float) $c->max_points,
            'puntualidad' => $c->late_points !== null, 'tardia' => (float) ($c->late_points ?? 0)])->values()->all();
    }

    /**
     * Criterios guardados en el formato del servicio, para comparar o copiar.
     *
     * @param  Collection<int, \stdClass>  $criterios
     * @return array<int, array{nombre: string, maximo: float, tardia: float|null}>
     */
    public static function datos(Collection $criterios): array
    {
        return $criterios->map(fn ($c) => ['nombre' => (string) $c->name, 'maximo' => (float) $c->max_points,
            'tardia' => $c->late_points === null ? null : (float) $c->late_points])->values()->all();
    }

    /**
     * Inserta la rúbrica con sus criterios. Va dentro de la transacción de quien la llama.
     *
     * @param  array<int, array{nombre: string, maximo: float, tardia?: float|null}>  $criterios
     */
    public function insertar(int $autorId, string $titulo, array $criterios): int
    {
        $rubrica = DB::table('rubrics')->insertGetId(['owner_id' => $autorId, 'title' => $titulo, 'created_at' => now(), 'updated_at' => now()]);
        foreach (array_values($criterios) as $i => $c) {
            DB::table('rubric_criteria')->insert(['rubric_id' => $rubrica, 'name' => $c['nombre'], 'max_points' => $c['maximo'],
                'late_points' => $c['tardia'] ?? null, 'position' => $i, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $rubrica;
    }

    /**
     * Criterios de la rúbrica, en orden, con su puntaje máximo.
     *
     * @return Collection<int, \stdClass>
     */
    public function criterios(?int $rubricaId): Collection
    {
        if ($rubricaId === null) {
            return collect();
        }

        return DB::table('rubric_criteria')->where('rubric_id', $rubricaId)->orderBy('position')->get();
    }

    /**
     * ¿Se puede agregar, cambiar o quitar la rúbrica? Solo mientras nadie tenga nota en la tarea ni puntaje con esa
     * rúbrica: los datos de demostración comparten una rúbrica entre tareas, así que cuenta cualquiera de ellas.
     */
    public function editable(int $itemId, ?int $rubricaId): bool
    {
        if (DB::table('grades')->where('grade_item_id', $itemId)->exists()) {
            return false;
        }

        return $rubricaId === null || ! DB::table('submission_rubric_scores')->join('rubric_criteria', 'rubric_criteria.id', '=', 'submission_rubric_scores.criterion_id')
            ->where('rubric_criteria.rubric_id', $rubricaId)->exists();
    }

    /**
     * Agrega o reemplaza la rúbrica de la tarea; sin criterios, la quita y la tarea vuelve a nota directa.
     *
     * @param  array<int, array{nombre: string, maximo: float}>  $criterios
     *
     * @throws ValidationException
     */
    public function guardar(User $docente, int $seccionId, string $ulid, array $criterios): void
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'tareas.gestionar', $seccionId), 403);
        $tarea = DB::table('assessments')->where('section_id', $seccionId)->where('ulid', $ulid)->where('assessment_type', 'assignment')
            ->first(['id', 'title', 'rubric_id', 'grade_item_id']) ?? abort(404);
        $anterior = $tarea->rubric_id !== null ? (int) $tarea->rubric_id : null;
        if (! $this->editable((int) $tarea->grade_item_id, $anterior)) {
            throw ValidationException::withMessages(['criterios' => __('La tarea ya tiene calificaciones: la rúbrica no se puede cambiar.')]);
        }
        if ($criterios !== []) {
            $this->validar($criterios);
        }

        DbContext::run(function () use ($docente, $tarea, $anterior, $criterios) {
            $nueva = $criterios === [] ? null : $this->insertar($docente->id, $tarea->title, $criterios);
            DB::table('assessments')->where('id', $tarea->id)->update(['rubric_id' => $nueva, 'updated_at' => now()]);
            // La anterior se borra si ninguna otra tarea la usa; sus criterios caen en cascada.
            if ($anterior !== null && ! DB::table('assessments')->where('rubric_id', $anterior)->exists()) {
                DB::table('rubrics')->where('id', $anterior)->delete();
            }
        }, 'rubric.saved');
    }
}
