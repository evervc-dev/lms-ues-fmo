{{-- Rúbricas (RF15). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Rúbricas')" :subtitulo="__('Se asocian a las tareas: la nota es la suma de los niveles elegidos.')">
        <x-slot:acciones><x-ui.button icono="plus" x-on:click="$dispatch('abrir-modal', 'nueva-rubrica')">{{ __('Nueva rúbrica') }}</x-ui.button></x-slot:acciones>
    </x-ui.encabezado>

    @forelse ($rubricas as $r)
        <x-ui.card :titulo="$r->title" wire:key="rub-{{ $r->id }}">
            <x-ui.table>
                <x-slot:cabecera><th>{{ __('Criterio') }}</th>@foreach ($r->criterios->first()?->niveles ?? [] as $n)<th class="text-right">{{ $n->name }}</th>@endforeach</x-slot:cabecera>
                @foreach ($r->criterios as $c)
                    <tr><td>{{ $c->name }}</td>@foreach ($c->niveles as $n)<td class="text-right">{{ rtrim(rtrim(number_format((float) $n->points, 2, '.', ''), '0'), '.') }}</td>@endforeach</tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state icono="table-cells" :titulo="__('Aún no tiene rúbricas')" /></x-ui.card>
    @endforelse

    <x-ui.modal nombre="nueva-rubrica" :titulo="__('Nueva rúbrica')" ancho="lg">
        <form wire:submit="crear" id="form-rubrica" class="flex flex-col gap-4">
            <x-ui.field :etiqueta="__('Título')" para="tituloRubrica" error="titulo" requerido><x-ui.input id="tituloRubrica" wire:model="titulo" /></x-ui.field>
            <div class="flex flex-col gap-2">
                <p class="text-sm font-medium">{{ __('Criterios y puntos máximos (deben sumar 10)') }}</p>
                @foreach ($criterios as $i => $c)
                    <div class="grid grid-cols-[1fr_6rem] gap-2" wire:key="crit-{{ $i }}">
                        <x-ui.input wire:model="criterios.{{ $i }}.nombre" :placeholder="__('Ej.: Contenido y exactitud')" />
                        <x-ui.input type="number" step="0.5" wire:model="criterios.{{ $i }}.maximo" />
                    </div>
                @endforeach
                @error('criterios')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                <x-ui.button variante="fantasma" tamano="sm" icono="plus" wire:click="agregarCriterio">{{ __('Agregar criterio') }}</x-ui.button>
            </div>
            <p class="text-xs text-texto-suave">{{ __('Cada criterio tiene tres niveles: Excelente (100 %), Bueno (70 %) y Regular (40 %) de su máximo.') }}</p>
        </form>
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'nueva-rubrica')">{{ __('Cancelar') }}</x-ui.button>
            <x-ui.button type="submit" form="form-rubrica">{{ __('Crear rúbrica') }}</x-ui.button>
        </x-slot:pie>
    </x-ui.modal>
</div>
