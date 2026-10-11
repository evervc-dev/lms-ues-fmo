{{--
    Inicio: panel por rol (RF24). Un bloque por cada rol del usuario, en el orden del menú (ADR-034).
    Los bloques se llenan cuando se implemente RF24; hoy muestran su estructura.
--}}
@php
    $bloques = [
        'estudiante' => ['Pendientes por fecha', 'Calendario', 'Mis materias y avance', 'Últimas notas', 'Asistencia y alertas', 'Próximas videoconferencias'],
        'docente' => ['Clases de hoy', 'Pendientes de calificar', 'Matrícula y carga académica', 'Asistencia y alertas', 'Bajo rendimiento', 'Próximas videoconferencias'],
        'coordinador' => ['Matrícula del período', 'Carga docente', 'Bajo rendimiento y asistencia', 'Actividad en la plataforma', 'Inconsistencias', 'Pendientes de decisión'],
        'jefe_departamento' => ['Estado del cierre', 'Desempeño docente', 'Matrícula y bajo rendimiento', 'Auditoría reciente'],
        'administrador' => ['Matrícula y carga docente', 'Bajo rendimiento y asistencia', 'Actividad en la plataforma', 'Inconsistencias', 'Estado del período', 'Estado técnico'],
        'soporte_tecnico' => ['Solicitudes de teléfono pendientes', 'Rechazos de asistencia de hoy', 'Estudiantes sin teléfono'],
    ];
    $roles = auth()->user()->getRoleNames();
    $mios = array_filter($bloques, fn (string $rol) => $roles->contains($rol), ARRAY_FILTER_USE_KEY);
@endphp

<x-layouts::app title="Inicio">
    <p class="text-zinc-600">{{ __('Hola, :nombre.', ['nombre' => auth()->user()->first_name]) }}</p>

    <x-ui.alert tipo="info" titulo="{{ __('Panel en construcción') }}">
        {{ __('Cada bloque se llena cuando se implemente el panel por rol (RF24).') }}
    </x-ui.alert>

    <x-ui.accordion>
        @foreach ($mios as $rol => $titulos)
            <x-ui.accordion.item :titulo="__('roles.'.$rol)" :abierto="true" :recordar="'panel.'.$rol">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($titulos as $titulo)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-dashed border-zinc-300 px-4 py-6">
                            <span class="text-sm font-medium text-zinc-700">{{ $titulo }}</span>
                            <x-ui.badge>{{ __('Pronto') }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            </x-ui.accordion.item>
        @endforeach
    </x-ui.accordion>
</x-layouts::app>
