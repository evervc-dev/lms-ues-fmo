{{-- Vista de sección › Actividades (RF15, RF16). --}}
@php($estados = ['proxima' => ['azul', __('Próxima')], 'abierta' => ['verde', __('Abierta')], 'gracia' => ['ambar', __('En gracia')], 'cerrada' => ['gris', __('Cerrada')]])
<div class="flex flex-col gap-5">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />
    @if ($gestiona)
        <div class="flex justify-end gap-2">
            <x-ui.button variante="secundario" icono="plus" :href="route('secciones.cuestionarios.crear', ['seccion' => $seccion])">{{ __('Nuevo cuestionario') }}</x-ui.button>
            <x-ui.button icono="plus" :href="route('secciones.tareas.crear', ['seccion' => $seccion])">{{ __('Nueva tarea') }}</x-ui.button>
        </div>
    @endif

    @forelse ($computos as $c)
        <x-ui.card :titulo="$c->name.' · '.rtrim(rtrim(number_format((float) $c->weight_percent, 2, '.', ''), '0'), '.').' %'" :descripcion="\Illuminate\Support\Carbon::parse($c->starts_on)->format('d/m').' – '.\Illuminate\Support\Carbon::parse($c->ends_on)->format('d/m/Y')">
            @if ($c->actividades->isEmpty())
                <p class="text-sm text-texto-suave">{{ __('Sin actividades en este cómputo.') }}</p>
            @else
                <ul class="divide-y divide-borde">
                    @foreach ($c->actividades as $a)
                        @php($estado = $servicio->estado($a))
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3" wire:key="act-{{ $a->id }}">
                            <a href="{{ route($a->assessment_type === 'quiz' ? 'secciones.cuestionarios.show' : 'secciones.tareas.show', ['seccion' => $seccion, $a->assessment_type === 'quiz' ? 'cuestionario' : 'tarea' => $a->ulid]) }}" wire:navigate class="min-w-0">
                                <span class="flex items-center gap-2 font-medium text-texto hover:text-marca-700">
                                    <x-ui.icon :name="$a->assessment_type === 'quiz' ? 'clipboard-document-check' : 'document-chart-bar'" class="size-4 text-marca-600" />{{ $a->title }}
                                    @if ($a->is_anonymous)<x-ui.badge>{{ __('Anónima') }}</x-ui.badge>@endif
                                </span>
                                <span class="text-xs text-texto-suave">{{ __('Cierra :f · :p % del cómputo', ['f' => \Illuminate\Support\Carbon::parse($a->closes_at)->timezone('America/El_Salvador')->format('d/m/Y H:i'), 'p' => rtrim(rtrim(number_format((float) $a->weight_percent, 2, '.', ''), '0'), '.')]) }}</span>
                            </a>
                            <span class="flex items-center gap-2">
                                <x-ui.badge :color="$estados[$estado][0]">{{ $estados[$estado][1] }}</x-ui.badge>
                                @isset($a->hecha)
                                    @if ($a->nota !== null)<x-ui.badge color="marca">{{ __('Nota :n', ['n' => number_format((float) $a->nota, 1)]) }}</x-ui.badge>
                                    @elseif ($a->hecha)<x-ui.badge color="verde">{{ __('Entregada') }}</x-ui.badge>
                                    @else<x-ui.badge>{{ __('Pendiente') }}</x-ui.badge>@endif
                                @else
                                    <span class="text-xs text-texto-suave">{{ $a->assessment_type === 'quiz' ? trans_choice('{1} 1 intento|[0,*] :count intentos', $a->intentos) : trans_choice('{1} 1 entrega|[0,*] :count entregas', $a->entregas) }}</span>
                                @endisset
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state icono="clipboard-document-list" :titulo="__('La sección no tiene cómputos configurados')" /></x-ui.card>
    @endforelse
</div>
