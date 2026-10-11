<?php

namespace App\Modules\Contenidos\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Contenidos de la sección (RF11–RF14, RF18): unidades y recursos, papelera de 30 días, avance del
 * estudiante, analítica de acceso y reutilización entre períodos.
 */
class ContenidoService
{
    public const TIPOS = ['file' => 'Archivo', 'page' => 'Página', 'link' => 'Enlace', 'video' => 'Video', 'folder' => 'Carpeta'];

    public function __construct(private Alcance $alcance) {}

    public function puedeVer(User $usuario, int $seccionId): bool
    {
        return $this->alcance->puedeEnSeccion($usuario, 'contenidos.ver', $seccionId);
    }

    public function puedeGestionar(User $usuario, int $seccionId): bool
    {
        return $this->alcance->puedeEnSeccion($usuario, 'contenidos.gestionar', $seccionId);
    }

    /**
     * Unidades con sus recursos. Para el estudiante, marca los recursos que ya completó.
     *
     * @return Collection<int, object>
     */
    public function unidades(User $usuario, int $seccionId, string $buscar = ''): Collection
    {
        abort_unless($this->puedeVer($usuario, $seccionId), 403);
        $matricula = $this->matricula($usuario, $seccionId);
        $buscar = mb_strtolower(trim($buscar));

        $recursos = DB::table('resources')->join('units', 'units.id', '=', 'resources.unit_id')
            ->where('units.section_id', $seccionId)->whereNull('resources.deleted_at')->whereNull('units.deleted_at')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(resources.title) like ?', ["%{$buscar}%"])->orWhere('resources.resource_type', $buscar)))
            ->orderBy('resources.position')
            ->get(['resources.id', 'resources.ulid', 'resources.unit_id', 'resources.resource_type', 'resources.title', 'resources.description', 'resources.completion_mode', 'resources.pdf_mode']);
        $completados = $matricula ? DB::table('resource_progress')->where('enrollment_id', $matricula)->pluck('resource_id')->flip() : collect();

        return DB::table('units')->where('section_id', $seccionId)->whereNull('deleted_at')->orderBy('position')->get(['id', 'title', 'position'])
            ->map(function ($u) use ($recursos, $completados) {
                $u->recursos = $recursos->where('unit_id', $u->id)->values()->each(function ($r) use ($completados): void {
                    $r->completado = $completados->has($r->id);
                });

                return $u;
            })
            ->when($buscar !== '', fn ($c) => $c->filter(fn ($u) => $u->recursos->isNotEmpty())->values());
    }

    public function crearUnidad(User $usuario, int $seccionId, string $titulo): void
    {
        abort_unless($this->puedeGestionar($usuario, $seccionId), 403);
        $posicion = (int) DB::table('units')->where('section_id', $seccionId)->max('position') + 1;
        DbContext::run(fn () => DB::table('units')->insert(['section_id' => $seccionId, 'title' => $titulo, 'position' => $posicion, 'created_at' => now(), 'updated_at' => now()]), 'unit.created');
    }

    /**
     * @param  array{tipo: string, titulo: string, descripcion?: string|null, url?: string|null, texto?: string|null, pdf?: string|null, archivo?: UploadedFile|null}  $datos
     */
    public function agregarRecurso(User $usuario, int $unidadId, array $datos): void
    {
        $seccionId = (int) (DB::table('units')->where('id', $unidadId)->value('section_id') ?? abort(404));
        abort_unless($this->puedeGestionar($usuario, $seccionId), 403);

        $ruta = null;
        if ($datos['tipo'] === 'file') {
            if (! ($datos['archivo'] ?? null) instanceof UploadedFile) {
                throw ValidationException::withMessages(['archivo' => __('Adjunte el archivo.')]);
            }
            $ruta = $datos['archivo']->store("contenidos/{$seccionId}");
        }
        if (in_array($datos['tipo'], ['link', 'video'], true) && ! filter_var($datos['url'] ?? '', FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages(['url' => __('Escriba una dirección válida (https://…).')]);
        }

        DbContext::run(fn () => DB::table('resources')->insert([
            'ulid' => (string) Str::ulid(), 'unit_id' => $unidadId, 'resource_type' => $datos['tipo'], 'title' => $datos['titulo'],
            'description' => $datos['descripcion'] ?? null, 'file_path' => $ruta, 'url' => $datos['url'] ?? null,
            'html_content' => $datos['tipo'] === 'page' ? e((string) ($datos['texto'] ?? '')) : null,
            'pdf_mode' => $datos['tipo'] === 'file' ? ($datos['pdf'] ?? 'viewer') : null,
            'completion_mode' => $datos['tipo'] === 'page' ? 'automatic' : 'manual',
            'position' => (int) DB::table('resources')->where('unit_id', $unidadId)->max('position') + 1,
            'created_at' => now(), 'updated_at' => now(),
        ]), 'resource.created');
    }

    /**
     * Recurso con sus archivos. Al estudiante le registra la apertura (RF13) y, si es automático, lo completa (RF18).
     *
     * @return array{recurso: object, archivos: Collection<int, object>, completado: bool}
     */
    public function abrir(User $usuario, int $seccionId, string $ulid): array
    {
        abort_unless($this->puedeVer($usuario, $seccionId), 403);
        $recurso = DB::table('resources')->join('units', 'units.id', '=', 'resources.unit_id')
            ->where('units.section_id', $seccionId)->where('resources.ulid', $ulid)->whereNull('resources.deleted_at')
            ->first(['resources.*', 'units.title as unidad']) ?? abort(404);

        $matricula = $this->matricula($usuario, $seccionId);
        if ($matricula) {
            DB::table('resource_access_logs')->insert(['resource_id' => $recurso->id, 'enrollment_id' => $matricula, 'event_type' => 'open', 'occurred_at' => now()]);
            if ($recurso->completion_mode === 'automatic') {
                $this->completar($matricula, (int) $recurso->id, 'rule');
            }
        }

        return [
            'recurso' => $recurso,
            'archivos' => DB::table('resource_files')->where('resource_id', $recurso->id)->get(['id', 'name', 'bytes']),
            'completado' => $matricula && DB::table('resource_progress')->where('enrollment_id', $matricula)->where('resource_id', $recurso->id)->exists(),
        ];
    }

    public function marcarLeido(User $usuario, int $seccionId, int $recursoId): void
    {
        $matricula = $this->matricula($usuario, $seccionId) ?? abort(403);
        $this->completar($matricula, $recursoId, 'manual');
    }

    public function eliminar(User $usuario, int $seccionId, int $recursoId): void
    {
        abort_unless($this->puedeGestionar($usuario, $seccionId), 403);
        DbContext::run(fn () => $this->recursoDeSeccion($seccionId, $recursoId)->update(['deleted_at' => now(), 'updated_at' => now()]), 'resource.trashed');
    }

    /**
     * @return Collection<int, object>
     */
    public function papelera(User $usuario, int $seccionId): Collection
    {
        abort_unless($this->puedeGestionar($usuario, $seccionId), 403);

        return $this->recursosDe($seccionId)->whereNotNull('resources.deleted_at')->where('resources.deleted_at', '>=', now()->subDays(30))
            ->orderByDesc('resources.deleted_at')->get(['resources.id', 'resources.title', 'resources.resource_type', 'resources.deleted_at', 'units.title as unidad']);
    }

    public function restaurar(User $usuario, int $seccionId, int $recursoId): void
    {
        abort_unless($this->puedeGestionar($usuario, $seccionId), 403);
        DbContext::run(fn () => $this->recursoDeSeccion($seccionId, $recursoId)->update(['deleted_at' => null, 'updated_at' => now()]), 'resource.restored');
    }

    /**
     * Mapa de calor (RF13): recursos × estudiantes con aperturas y minutos.
     *
     * @return array{recursos: Collection<int, object>, estudiantes: Collection<int, object>, celdas: array<string, object>}
     */
    public function analitica(User $usuario, int $seccionId): array
    {
        abort_unless($this->alcance->puedeEnSeccion($usuario, 'contenidos.analitica.ver', $seccionId), 403);
        $recursos = $this->recursosDe($seccionId)->whereNull('resources.deleted_at')->orderBy('units.position')->orderBy('resources.position')
            ->get(['resources.id', 'resources.title', 'units.title as unidad']);
        $estudiantes = DB::table('enrollments')->join('users', 'users.id', '=', 'enrollments.student_id')
            ->where('section_id', $seccionId)->where('enrollments.status', 'active')->orderBy('users.last_name')
            ->get(['enrollments.id', 'users.first_name', 'users.last_name']);
        $celdas = DB::table('resource_access_logs')->whereIn('enrollment_id', $estudiantes->pluck('id'))->whereIn('resource_id', $recursos->pluck('id'))
            ->groupBy('enrollment_id', 'resource_id')
            ->get(['enrollment_id', 'resource_id', DB::raw('count(*) as aperturas'), DB::raw('coalesce(sum(duration_seconds), 0) as segundos')])
            ->keyBy(fn ($c) => $c->enrollment_id.'-'.$c->resource_id)->all();

        return compact('recursos', 'estudiantes', 'celdas');
    }

    /**
     * Secciones anteriores que el docente puede copiar: de la misma asignatura o que él impartió.
     *
     * @return Collection<int, object>
     */
    public function origenesParaImportar(User $usuario, int $seccionId): Collection
    {
        abort_unless($this->alcance->puedeEnSeccion($usuario, 'contenidos.reutilizar', $seccionId), 403);
        $asignatura = DB::table('sections')->where('id', $seccionId)->value('subject_id');

        return DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')->join('academic_periods', 'academic_periods.id', '=', 'sections.period_id')
            ->where('sections.id', '!=', $seccionId)
            ->where(fn ($q) => $q->where('sections.subject_id', $asignatura)
                ->orWhereIn('sections.id', DB::table('teaching_assignments')->where('teacher_id', $usuario->id)->select('section_id')))
            ->whereExists(fn ($q) => $q->from('units')->whereColumn('units.section_id', 'sections.id')->whereNull('units.deleted_at'))
            ->orderByDesc('academic_periods.start_date')
            ->get(['sections.id', 'sections.code as grupo', 'subjects.code', 'subjects.name', 'academic_periods.name as periodo',
                DB::raw('(select count(*) from units u where u.section_id = sections.id and u.deleted_at is null) as unidades')]);
    }

    /**
     * Copia unidades y recursos de otra sección (RF14). Devuelve cuántos recursos copió.
     */
    public function importar(User $usuario, int $origenId, int $destinoId): int
    {
        abort_unless($this->origenesParaImportar($usuario, $destinoId)->contains('id', $origenId), 403);

        return DbContext::run(function () use ($usuario, $origenId, $destinoId) {
            $copiados = 0;
            $base = (int) DB::table('units')->where('section_id', $destinoId)->max('position');
            foreach (DB::table('units')->where('section_id', $origenId)->whereNull('deleted_at')->orderBy('position')->get() as $i => $unidad) {
                $nueva = DB::table('units')->insertGetId(['section_id' => $destinoId, 'title' => $unidad->title, 'position' => $base + $i + 1, 'created_at' => now(), 'updated_at' => now()]);
                foreach (DB::table('resources')->where('unit_id', $unidad->id)->whereNull('deleted_at')->orderBy('position')->get() as $r) {
                    DB::table('resources')->insert(['ulid' => (string) Str::ulid(), 'unit_id' => $nueva, 'resource_type' => $r->resource_type, 'title' => $r->title,
                        'description' => $r->description, 'file_path' => $r->file_path, 'url' => $r->url, 'html_content' => $r->html_content, 'pdf_mode' => $r->pdf_mode,
                        'completion_mode' => $r->completion_mode, 'completion_rule' => $r->completion_rule, 'source_resource_id' => $r->id, 'position' => $r->position,
                        'created_at' => now(), 'updated_at' => now()]);
                    $copiados++;
                }
            }
            DB::table('content_copies')->insert(['source_section_id' => $origenId, 'target_section_id' => $destinoId, 'copied_by' => $usuario->id, 'created_at' => now(), 'updated_at' => now()]);

            return $copiados;
        }, 'content.copied');
    }

    private function recursosDe(int $seccionId): Builder
    {
        return DB::table('resources')->join('units', 'units.id', '=', 'resources.unit_id')->where('units.section_id', $seccionId);
    }

    private function recursoDeSeccion(int $seccionId, int $recursoId): Builder
    {
        return DB::table('resources')->where('id', $recursoId)->whereIn('unit_id', DB::table('units')->where('section_id', $seccionId)->select('id'));
    }

    private function matricula(User $usuario, int $seccionId): ?int
    {
        $id = DB::table('enrollments')->where('student_id', $usuario->id)->where('section_id', $seccionId)->where('status', 'active')->value('id');

        return $id === null ? null : (int) $id;
    }

    private function completar(int $matricula, int $recursoId, string $origen): void
    {
        DB::table('resource_progress')->insertOrIgnore(['resource_id' => $recursoId, 'enrollment_id' => $matricula, 'origin' => $origen, 'completed_at' => now()]);
    }
}
