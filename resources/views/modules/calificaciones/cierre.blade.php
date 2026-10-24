{{-- Cierre del período (RF34, maqueta 26). --}}
@php($estados = ['draft' => ['gris', __('Sin publicar')], 'published' => ['azul', __('Por validar')], 'returned' => ['ambar', __('Devuelta')], 'validated' => ['verde', __('Validada')]])
<div class="flex flex-col gap-5 lg:h-full">
    <x-ui.encabezado :titulo="__('Cierre del período :p', ['p' => $periodo?->name ?? '—'])" :subtitulo="__('Autorice el cierre de su departamento cuando todas las actas estén validadas por los coordinadores.')">
        <x-slot:acciones>
            @if ($autorizado)
                <x-ui.badge color="verde">{{ __('Autorizado el :f', ['f' => \Illuminate\Support\Carbon::parse($autorizado->authorized_at)->format('d/m/Y')]) }}</x-ui.badge>
            @else
                <x-ui.button icono="lock-closed" :disabled="$total === 0 || $validadas < $total" wire:click="autorizar" wire:confirm="{{ __('Se autorizará el cierre del departamento. ¿Continuar?') }}">{{ __('Autorizar cierre') }}</x-ui.button>
            @endif
        </x-slot:acciones>
    </x-ui.encabezado>

    <x-ui.card>
        <p class="mb-2 text-sm font-medium">{{ __(':v de :t actas validadas', ['v' => $validadas, 't' => $total]) }}</p>
        <x-ui.progress :valor="$total ? 100 * $validadas / $total : 0" :tono="$validadas === $total && $total > 0 ? 'exito' : 'marca'" />
    </x-ui.card>

    @foreach ($carreras as $carrera => $secciones)
        <x-ui.card ajustar :titulo="__('Carrera :c', ['c' => $carrera])" :descripcion="__(':v de :t validadas', ['v' => $secciones->where('estado', 'validated')->count(), 't' => $secciones->count()])">
            <x-ui.table ajustar>
                <x-slot:cabecera><th>{{ __('Sección') }}</th><th>{{ __('Asignatura') }}</th><th>{{ __('Acta') }}</th></x-slot:cabecera>
                @foreach ($secciones->sortBy(fn ($s) => $s->estado === 'validated' ? 1 : 0)->values() as $s)
                    <tr @class(['bg-amber-50' => $s->estado !== 'validated'])><td class="font-semibold">{{ $s->code }} · {{ $s->grupo }}</td><td>{{ $s->name }}</td><td><x-ui.badge :color="$estados[$s->estado][0]">{{ $estados[$s->estado][1] }}</x-ui.badge></td></tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endforeach
</div>
