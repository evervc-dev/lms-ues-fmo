{{-- Editor de los criterios de la rúbrica de una tarea (RF15, ADR-065). $modelo es la propiedad Livewire con los criterios. --}}
<div class="flex flex-col gap-2">
    <p class="text-sm font-medium">{{ __('Criterios y puntos máximos (deben sumar 10)') }}</p>
    @foreach ($criterios as $i => $c)
        <div class="grid grid-cols-[1fr_6rem_auto] items-center gap-2" wire:key="{{ $modelo }}-{{ $i }}">
            <x-ui.input wire:model="{{ $modelo }}.{{ $i }}.nombre" :aria-label="__('Criterio :n', ['n' => $i + 1])" :placeholder="__('Ej.: Contenido y exactitud')" />
            <x-ui.input type="number" step="0.5" min="0.5" max="10" wire:model.live.debounce.500ms="{{ $modelo }}.{{ $i }}.maximo" :aria-label="__('Puntos del criterio :n', ['n' => $i + 1])" />
            <x-ui.button tamano="sm" variante="fantasma" icono="x-mark" wire:click="quitarCriterio({{ $i }})" :disabled="count($criterios) === 1" :aria-label="__('Quitar el criterio :n', ['n' => $i + 1])" />
        </div>
        {{-- Entrega tardía definida en la rúbrica (QA 01/12, ADR-097): el criterio de puntualidad se asigna solo al calificar. --}}
        <div class="-mt-1 mb-1 flex flex-wrap items-center gap-x-4 gap-y-1 pl-1 text-xs text-texto-suave" wire:key="{{ $modelo }}-{{ $i }}-puntualidad">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" wire:model.live="{{ $modelo }}.{{ $i }}.puntualidad" class="rounded border-borde text-marca-600 focus:ring-marca-600">
                {{ __('Es el criterio de entrega a tiempo') }}
            </label>
            @if ($c['puntualidad'] ?? false)
                <label class="inline-flex items-center gap-1.5">
                    {{ __('Puntos si la entrega es tardía') }}
                    <x-ui.input type="number" step="0.5" min="0" :max="$c['maximo'] ?? 10" class="w-20" wire:model="{{ $modelo }}.{{ $i }}.tardia" :aria-label="__('Puntos por entrega tardía del criterio :n', ['n' => $i + 1])" />
                </label>
            @endif
        </div>
    @endforeach
    @php($suma = array_sum(array_map(fn ($c) => (float) $c['maximo'], $criterios)))
    <p @class(['text-xs', 'text-texto-suave' => abs($suma - 10) < 0.001, 'font-medium text-red-700' => abs($suma - 10) >= 0.001])>{{ __('Suman :s de 10.', ['s' => rtrim(rtrim(number_format($suma, 2, '.', ''), '0'), '.')]) }}</p>
    @error('criterios')<p class="text-xs font-medium text-red-700">{{ $message }}</p>@enderror
    @error($modelo.'.*')<p class="text-xs font-medium text-red-700">{{ $message }}</p>@enderror
    <div><x-ui.button variante="fantasma" tamano="sm" icono="plus" wire:click="agregarCriterio">{{ __('Agregar criterio') }}</x-ui.button></div>
    <p class="text-xs text-texto-suave">{{ __('Al calificar, usted escribe los puntos de cada criterio, de 0 a su máximo. La nota es la suma.') }}
        {{ __('El criterio de entrega a tiempo se asigna solo: todos sus puntos si se entregó a tiempo y los de entrega tardía si no.') }}</p>
</div>
