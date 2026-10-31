<?php

namespace App\Modules\Auditoria\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Auditoría (RF05, ADR-029): el Administrador ve todo; el Jefe, solo su departamento.
 * En PostgreSQL la RLS lo garantiza (DbContext::auditScope); el filtro por departamento se aplica
 * igual en la consulta, para SQLite y como segunda barrera. Los registros nunca se modifican.
 */
class AuditoriaService
{
    public const MAXIMO_EXPORTACION = 10000;

    /** Minutos que se guarda la lista de entidades del filtro. */
    private const ENTIDADES_EN_CACHE = 30;

    public function __construct(private Alcance $alcance) {}

    /**
     * Paginación sin total (simplePaginate): contar las filas de una tabla de auditoría particionada y de
     * varios millones de eventos tardaba más que traer la página, y la pantalla no llegaba a cargar
     * (revisión de diseño del 25/10/2026). La tabla se lee hacia atrás por `occurred_at`, que tiene índice.
     *
     * @param  array{desde?: string, hasta?: string, accion?: string, entidad?: string, buscar?: string}  $filtros
     */
    public function listar(User $actor, array $filtros, int $porPagina = 25): Paginator
    {
        return $this->conAlcance($actor, fn (Builder $q) => $q->orderByDesc('audit_logs.occurred_at')->simplePaginate($porPagina), $filtros);
    }

    /**
     * Exportación CSV (CP-RF05-02): los mismos eventos y filtros que la consulta, hasta 10 000 filas.
     *
     * @param  array{desde?: string, hasta?: string, accion?: string, entidad?: string, buscar?: string}  $filtros
     * @return array{columnas: array<int, string>, filas: array<int, array<int, string|int|null>>}
     */
    public function exportar(User $actor, array $filtros): array
    {
        $filas = $this->conAlcance($actor, fn (Builder $q) => $q->orderByDesc('audit_logs.occurred_at')->limit(self::MAXIMO_EXPORTACION)->get(), $filtros);

        return [
            'columnas' => [__('Fecha (UTC)'), __('Usuario'), __('IP'), __('Evento'), __('Entidad'), __('ID'), __('Acción'), __('Antes'), __('Después'), __('Motivo')],
            'filas' => $filas->map(fn (object $e) => [(string) $e->occurred_at, $e->actor ?? __('Sistema'), $e->ip_address, $e->event_type, $e->entity_type,
                $e->entity_id, $e->action, $e->old_values, $e->new_values, $e->reason])->all(),
        ];
    }

    /**
     * Entidades para el filtro. Es un `distinct` sobre toda la tabla, así que se guarda media hora: la
     * lista de entidades auditadas cambia cuando cambia el esquema, no cuando llega un evento.
     *
     * @return array<int, string>
     */
    public function entidades(User $actor): array
    {
        $alcance = $this->alcance->exigir($actor, 'auditoria.ver') === 'G'
            ? 'global'
            : 'dep:'.implode(',', $this->alcance->departamentos($actor));

        return Cache::remember("auditoria.entidades.{$alcance}", now()->addMinutes(self::ENTIDADES_EN_CACHE),
            fn () => $this->conAlcance($actor, fn (Builder $q) => $q->distinct()->orderBy('entity_type')->pluck('entity_type')->all(), []));
    }

    /**
     * @template T
     *
     * @param  callable(Builder): T  $consulta
     * @param  array<string, string>  $filtros
     * @return T
     */
    private function conAlcance(User $actor, callable $consulta, array $filtros): mixed
    {
        $global = $this->alcance->exigir($actor, 'auditoria.ver') === 'G';
        $departamentos = $global ? [] : $this->alcance->departamentos($actor);

        return DB::transaction(function () use ($global, $departamentos, $consulta, $filtros) {
            DbContext::auditScope($global, $departamentos);
            $buscar = mb_strtolower(trim($filtros['buscar'] ?? ''));

            $q = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.actor_user_id')
                ->select('audit_logs.*', DB::raw("users.first_name || ' ' || users.last_name as actor"))
                ->when(! $global, fn ($q) => $q->whereIn('audit_logs.department_id', $departamentos))
                ->when($filtros['desde'] ?? null, fn ($q, $d) => $q->where('audit_logs.occurred_at', '>=', $d.' 00:00:00'))
                ->when($filtros['hasta'] ?? null, fn ($q, $h) => $q->where('audit_logs.occurred_at', '<=', $h.' 23:59:59'))
                ->when($filtros['accion'] ?? null, fn ($q, $a) => $q->where('audit_logs.action', $a))
                ->when($filtros['entidad'] ?? null, fn ($q, $e) => $q->where('audit_logs.entity_type', $e))
                ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(users.institutional_email) like ?', ["%{$buscar}%"])
                    ->orWhereRaw("lower(users.first_name || ' ' || users.last_name) like ?", ["%{$buscar}%"])
                    ->orWhereRaw('lower(audit_logs.event_type) like ?', ["%{$buscar}%"])));

            return $consulta($q);
        });
    }
}
