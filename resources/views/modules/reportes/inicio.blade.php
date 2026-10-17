{{-- Inicio: panel por rol (RF24). Bloques reales por rol del usuario, en el orden del menú. --}}
@php
    $fecha = fn ($f) => \Illuminate\Support\Carbon::parse($f)->timezone('America/El_Salvador');
    $alertas = ['attendance_85' => __('Asistencia < 85 %'), 'attendance_78' => __('Asistencia < 78 %'), 'attendance_75' => __('Asistencia < 75 %'), 'grade_risk' => __('Riesgo de reprobar')];
    $varios = count($bloques) > 1;
@endphp
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Hola, :nombre', ['nombre' => $usuario->first_name])" :subtitulo="now()->timezone('America/El_Salvador')->translatedFormat('l j \d\e F')" />

    @if ($bloques === [])
        <x-ui.card><x-ui.empty-state icono="home" :titulo="__('Su cuenta está activa pero aún no tiene un rol asignado')">{{ __('Comuníquese con su coordinación o con Soporte técnico.') }}</x-ui.empty-state></x-ui.card>
    @endif

    <x-ui.accordion class="!bg-transparent !ring-0 [&>div]:mb-4 [&>div]:rounded-xl [&>div]:bg-white [&>div]:ring-1 [&>div]:ring-borde divide-y-0">
        @foreach ($bloques as $rol => $b)
            <x-ui.accordion.item :titulo="__('roles.'.$rol)" :abierto="true" :recordar="$varios ? 'panel.'.$rol : null" wire:key="bloque-{{ $rol }}">
                @switch($rol)
                    @case('estudiante')
                        <div class="grid gap-4 lg:grid-cols-2">
                            <x-ui.card :titulo="__('Pendientes por fecha')">
                                @forelse ($b['pendientes'] as $p)
                                    <a href="{{ route($p->assessment_type === 'quiz' ? 'secciones.cuestionarios.show' : 'secciones.tareas.show', ['seccion' => $p->seccion, $p->assessment_type === 'quiz' ? 'cuestionario' : 'tarea' => $p->ulid]) }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-borde py-2 text-sm last:border-0 hover:text-marca-700">
                                        <span><x-ui.badge color="marca">{{ $p->code }}</x-ui.badge> {{ $p->title }}</span>
                                        <span class="whitespace-nowrap text-xs text-texto-suave">{{ __('vence :f', ['f' => $fecha($p->closes_at)->format('d/m H:i')]) }}</span>
                                    </a>
                                @empty
                                    <p class="text-sm text-texto-suave">{{ __('No tiene entregas pendientes en las próximas dos semanas.') }}</p>
                                @endforelse
                            </x-ui.card>
                            <x-ui.card :titulo="__('Mis materias y avance')">
                                @foreach ($b['asistencia'] as $m)
                                    <div class="mb-3 last:mb-0">
                                        <div class="flex justify-between text-sm"><span>{{ $m->code }} · {{ $m->name }}</span><span @class(['text-red-700' => $m->nivel === 'critico', 'text-amber-700' => in_array($m->nivel, ['aviso', 'riesgo'], true)])>{{ $m->porcentaje !== null ? $m->porcentaje.' %' : '—' }}</span></div>
                                        <x-ui.progress :valor="$m->porcentaje ?? 0" :mostrar="false" :tono="$m->nivel === 'critico' ? 'error' : (in_array($m->nivel, ['aviso', 'riesgo'], true) ? 'aviso' : 'exito')" :etiqueta="__('Asistencia en :m', ['m' => $m->code])" />
                                    </div>
                                @endforeach
                                <p class="mt-2 text-xs text-texto-suave">{{ __('Asistencia por materia (mínimo 75 %).') }}</p>
                            </x-ui.card>
                            <x-ui.card :titulo="__('Últimas notas')">
                                @forelse ($b['notas'] as $n)
                                    <p class="flex justify-between border-b border-borde py-1.5 text-sm last:border-0"><span>{{ $n->code }} · {{ $n->title }}</span><span class="font-semibold">{{ number_format((float) $n->score, 1) }}</span></p>
                                @empty
                                    <p class="text-sm text-texto-suave">{{ __('Aún no hay notas publicadas.') }}</p>
                                @endforelse
                            </x-ui.card>
                            <x-ui.card :titulo="__('Próximas videoconferencias')">
                                @forelse ($b['clasesVirtuales'] as $v)
                                    <p class="py-1 text-sm">{{ $v->code }} · {{ $v->topic }} <span class="text-texto-suave">{{ $fecha($v->starts_at)->format('d/m H:i') }}</span></p>
                                @empty
                                    <p class="text-sm text-texto-suave">{{ __('No hay clases virtuales programadas.') }}</p>
                                @endforelse
                            </x-ui.card>
                        </div>
                        @break

                    @case('docente')
                        <div class="grid gap-3 sm:grid-cols-3">
                            <x-ui.stat :etiqueta="__('Pendientes de calificar')" :valor="$b['porCalificar']" icono="inbox-stack" :tono="$b['porCalificar'] ? 'aviso' : 'exito'" />
                            <x-ui.stat :etiqueta="__('Matrícula y carga académica')" :valor="$b['matricula']" icono="users" :detalle="trans_choice('{1} en 1 sección|[0,*] en :count secciones', $b['secciones'])" />
                            <x-ui.stat :etiqueta="__('Estudiantes en alerta')" :valor="$b['alertas']->count()" icono="exclamation-triangle" :tono="$b['alertas']->isNotEmpty() ? 'error' : 'exito'" />
                        </div>
                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                            <x-ui.card :titulo="__('Clases de hoy')">
                                @forelse ($b['clasesHoy'] as $c)
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-borde py-2 last:border-0">
                                        <span class="text-sm"><span class="font-semibold">{{ $c->code }} · {{ $c->grupo }}</span> {{ $c->name }}<span class="block text-xs text-texto-suave">{{ substr($c->start_time, 0, 5) }}–{{ substr($c->end_time, 0, 5) }}{{ $c->aula ? ' · '.$c->aula : '' }}</span></span>
                                        @if ($c->sesion_abierta)
                                            <x-ui.button tamano="sm" :href="route('secciones.asistencia.sesion', ['seccion' => $c->ulid, 'sesion' => $c->sesion_abierta])">{{ __('Ver sesión abierta') }}</x-ui.button>
                                        @else
                                            <x-ui.button tamano="sm" icono="qr-code" :href="route('secciones.asistencia', ['seccion' => $c->ulid])">{{ __('Abrir asistencia') }}</x-ui.button>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-texto-suave">{{ __('Hoy no tiene clases.') }}</p>
                                @endforelse
                            </x-ui.card>
                            <x-ui.card :titulo="__('Alertas de estudiantes')">
                                @forelse ($b['alertas'] as $a)
                                    <p class="flex justify-between py-1 text-sm"><span>{{ $a->first_name }} {{ $a->last_name }} · {{ $a->code }}</span><x-ui.badge :color="$a->alert_type === 'attendance_85' ? 'ambar' : 'rojo'">{{ $alertas[$a->alert_type] }}</x-ui.badge></p>
                                @empty
                                    <p class="text-sm text-texto-suave">{{ __('Sin alertas abiertas.') }}</p>
                                @endforelse
                            </x-ui.card>
                        </div>
                        @break

                    @case('coordinador')
                    @case('jefe_departamento')
                    @case('administrador')
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <x-ui.stat :etiqueta="__('Matrícula del período')" :valor="number_format($b['matricula'])" icono="users" :detalle="trans_choice('{1} 1 sección|[0,*] :count secciones', $b['secciones'])" />
                            <x-ui.stat :etiqueta="__('Asistencia')" :valor="$b['asistencia'] !== null ? $b['asistencia'].' %' : '—'" icono="clipboard-document-check" :tono="$b['asistencia'] !== null && $b['asistencia'] < 85 ? 'aviso' : 'exito'" />
                            <x-ui.stat :etiqueta="__('Estudiantes en riesgo')" :valor="$b['riesgo']" icono="exclamation-triangle" :tono="$b['riesgo'] ? 'error' : 'exito'" />
                            <x-ui.stat :etiqueta="__('Secciones sin docente')" :valor="$b['sinDocente']" icono="user-plus" :tono="$b['sinDocente'] ? 'aviso' : 'exito'" />
                        </div>
                        @if ($rol === 'coordinador')
                            <x-ui.card class="mt-4" :titulo="__('Pendientes de decisión')">
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <x-ui.button variante="secundario" :href="route('matricula.solicitudes')">{{ __('Cambios de grupo: :n', ['n' => $b['pendientes']['cambios']]) }}</x-ui.button>
                                    <x-ui.button variante="secundario" :href="route('actas')">{{ __('Actas por validar: :n', ['n' => $b['pendientes']['actas']]) }}</x-ui.button>
                                    <x-ui.button variante="secundario" :href="route('clases-canceladas')">{{ __('Cancelaciones: :n', ['n' => $b['pendientes']['cancelaciones']]) }}</x-ui.button>
                                </div>
                            </x-ui.card>
                        @elseif ($rol === 'jefe_departamento')
                            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                                <x-ui.card :titulo="__('Estado del cierre')">
                                    <p class="mb-2 text-sm">{{ __(':v de :t actas validadas', ['v' => $b['actas']['validadas'], 't' => $b['actas']['total']]) }}</p>
                                    <x-ui.progress :valor="$b['actas']['total'] ? 100 * $b['actas']['validadas'] / $b['actas']['total'] : 0" />
                                    <x-ui.button class="mt-3" tamano="sm" variante="secundario" :href="route('cierre')">{{ __('Ir al cierre') }}</x-ui.button>
                                </x-ui.card>
                                <x-ui.card :titulo="__('Auditoría reciente')">
                                    @forelse ($b['auditoria'] as $a)<p class="py-1 font-mono text-xs">{{ $fecha($a->occurred_at)->format('d/m H:i') }} · {{ $a->event_type ?: $a->entity_type }}</p>@empty<p class="text-sm text-texto-suave">{{ __('Sin eventos.') }}</p>@endforelse
                                </x-ui.card>
                            </div>
                        @else
                            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                <x-ui.stat :etiqueta="__('Estado del período')" :valor="$b['periodo']?->name ?? '—'" icono="calendar-days" :detalle="__('Cierres: :a de :d departamentos', ['a' => $b['cierres']['autorizados'], 'd' => $b['cierres']['departamentos']])" />
                                <x-ui.stat :etiqueta="__('Actividad en la plataforma')" :valor="number_format($b['usuarios']['accesosHoy'])" icono="users" :detalle="__(':n cuentas activas', ['n' => number_format($b['usuarios']['activos'])])" />
                                <x-ui.stat :etiqueta="__('Estado técnico')" :valor="$b['colas']" icono="queue-list" :tono="$b['colas'] ? 'error' : 'exito'" :detalle="__('trabajos fallidos en colas')" />
                            </div>
                        @endif
                        @break

                    @case('soporte_tecnico')
                        <div class="grid gap-3 sm:grid-cols-3">
                            <a href="{{ route('dispositivos') }}" wire:navigate><x-ui.stat :etiqueta="__('Solicitudes de teléfono pendientes')" :valor="$b['solicitudes']" icono="device-phone-mobile" :tono="$b['solicitudes'] ? 'aviso' : 'exito'" /></a>
                            <a href="{{ route('asistencia.diagnostico') }}" wire:navigate><x-ui.stat :etiqueta="__('Rechazos de asistencia de hoy')" :valor="array_sum($b['rechazosHoy'])" icono="signal" :tono="array_sum($b['rechazosHoy']) ? 'aviso' : 'exito'" /></a>
                            <x-ui.stat :etiqueta="__('Estudiantes sin teléfono')" :valor="$b['sinTelefono']" icono="exclamation-triangle" />
                        </div>
                        @break
                @endswitch
            </x-ui.accordion.item>
        @endforeach
    </x-ui.accordion>
</div>
