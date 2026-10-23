{{-- Papelera de la sección (RF11). --}}
<div class="flex flex-col gap-5 lg:h-full">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />
    <x-ui.card ajustar :titulo="__('Papelera')" :descripcion="__('Lo que elimine se puede restaurar durante 30 días.')">
        <x-ui.table ajustar :vacio="__('La papelera está vacía.')">
            <x-slot:cabecera><th>{{ __('Recurso') }}</th><th>{{ __('Unidad') }}</th><th>{{ __('Eliminado') }}</th><th class="text-right">{{ __('Quedan') }}</th><th></th></x-slot:cabecera>
            @foreach ($eliminados as $r)
                @php($eliminado = \Illuminate\Support\Carbon::parse($r->deleted_at))
                <tr wire:key="papelera-{{ $r->id }}">
                    <td class="font-medium">{{ $r->title }}</td><td>{{ $r->unidad }}</td><td>{{ $eliminado->format('d/m/Y') }}</td>
                    <td class="text-right">{{ trans_choice('{1} 1 día|[0,*] :count días', max(0, 30 - (int) $eliminado->diffInDays(now()))) }}</td>
                    <td class="text-right"><x-ui.button tamano="sm" variante="secundario" wire:click="restaurar({{ $r->id }})">{{ __('Restaurar') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</div>
