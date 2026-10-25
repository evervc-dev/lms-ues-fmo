{{-- Entregas de una tarea (RF15). --}}
<div class="flex flex-col gap-5 lg:h-full">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />
    <x-ui.card ajustar :titulo="__('Entregas · :t', ['t' => $tarea->title])" :descripcion="$anonima ? __('Calificación anónima: los nombres aparecen al publicar las notas.') : null">
        <x-slot:acciones>
            <livewire:evaluaciones.prorrogas :seccion="$seccion" :actividad="$tarea->ulid" :key="'prorrogas-'.$tarea->ulid" />
            @unless ($tarea->is_published)<x-ui.button tamano="sm" wire:click="publicar" wire:confirm="{{ __('Los estudiantes verán sus notas. ¿Publicar?') }}">{{ __('Publicar notas') }}</x-ui.button>@else<x-ui.badge color="verde">{{ __('Notas publicadas') }}</x-ui.badge>@endunless
        </x-slot:acciones>
        <x-ui.table ajustar :vacio="__('Aún no hay entregas.')">
            <x-slot:cabecera><th>{{ __('Estudiante') }}</th><th>{{ __('Entregada') }}</th><th>{{ __('Archivo') }}</th><th class="text-right">{{ __('Nota') }}</th><th></th></x-slot:cabecera>
            @foreach ($entregas as $e)
                <tr wire:key="entrega-{{ $e->id }}">
                    <td class="font-medium">{{ $e->nombre }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($e->submitted_at)->timezone('America/El_Salvador')->format('d/m/Y H:i') }} @if ($e->is_late)<x-ui.badge color="ambar">{{ __('Tardía') }}</x-ui.badge>@endif</td>
                    <td class="max-w-48 truncate text-texto-suave">{{ $e->archivo }}</td>
                    <td class="text-right">{{ $e->score !== null ? number_format((float) $e->score, 2) : '—' }}</td>
                    <td class="text-right"><x-ui.button tamano="sm" :variante="$e->score === null ? 'primario' : 'secundario'" wire:click="abrir({{ $e->id }})">{{ $e->score === null ? __('Calificar') : __('Cambiar') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <x-ui.modal nombre="calificar" :titulo="__('Calificar entrega')" ancho="lg">
        <form wire:submit="calificar" id="form-calificar" class="flex flex-col gap-4">
            @if ($rubrica->isNotEmpty())
                @foreach ($rubrica as $criterio)
                    <x-ui.field :etiqueta="$criterio->name.' ('.rtrim(rtrim(number_format((float) $criterio->max_points, 2, '.', ''), '0'), '.').' pts)'" :para="'crit-'.$criterio->id">
                        <x-ui.select :id="'crit-'.$criterio->id" wire:model="niveles.{{ $criterio->id }}"><option value="">{{ __('Elija nivel…') }}</option>@foreach ($criterio->niveles as $n)<option value="{{ $n->id }}">{{ $n->name }} · {{ rtrim(rtrim(number_format((float) $n->points, 2, '.', ''), '0'), '.') }}</option>@endforeach</x-ui.select>
                    </x-ui.field>
                @endforeach
                <p class="text-xs text-texto-suave">{{ __('La nota es la suma de los niveles elegidos.') }}</p>
            @else
                <x-ui.field :etiqueta="__('Nota (0 a 10)')" para="notaEntrega" error="nota" requerido><x-ui.input id="notaEntrega" type="number" step="0.1" min="0" max="10" wire:model="nota" /></x-ui.field>
            @endif
            @error('nota')<p class="text-xs font-medium text-red-700">{{ $message }}</p>@enderror
            <x-ui.field :etiqueta="__('Retroalimentación')" para="comentario"><x-ui.textarea id="comentario" wire:model="comentario" rows="3" /></x-ui.field>
            <p class="text-xs text-texto-suave">{{ __('Si la entrega fue tardía con penalización, se descuenta automáticamente.') }}</p>
        </form>
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'calificar')">{{ __('Cancelar') }}</x-ui.button>
            <x-ui.button type="submit" form="form-calificar">{{ __('Guardar') }}</x-ui.button>
        </x-slot:pie>
    </x-ui.modal>
</div>
