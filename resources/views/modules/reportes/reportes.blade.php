{{-- Reportes (RF25, maqueta 47). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Reportes')" :subtitulo="__('Datos del período en curso dentro de su alcance. Exporte a CSV (se abre en Excel); Excel nativo y PDF llegan con sus librerías.')">
        <x-slot:acciones><x-ui.button variante="secundario" icono="arrow-up-tray" wire:click="exportar">{{ __('Exportar CSV') }}</x-ui.button></x-slot:acciones>
    </x-ui.encabezado>

    <x-ui.tabs :pestanas="collect($tipos)->map(fn ($t, $k) => ['etiqueta' => __($t), 'url' => route('reportes', ['tipo' => $k]), 'activa' => $k === $tipo])->values()->all()" />

    <x-ui.card :titulo="__($tipos[$tipo])" :descripcion="trans_choice('{1} 1 fila|[0,*] :count filas', $reporte['filas']->count())">
        <x-ui.table :vacio="__('No hay datos para este reporte.')">
            <x-slot:cabecera>@foreach ($reporte['columnas'] as $c)<th>{{ $c }}</th>@endforeach</x-slot:cabecera>
            @foreach ($reporte['filas']->take(200) as $fila)
                <tr>@foreach ($fila as $valor)<td>{{ $valor ?? '—' }}</td>@endforeach</tr>
            @endforeach
        </x-ui.table>
        @if ($reporte['filas']->count() > 200)<p class="mt-2 text-xs text-texto-suave">{{ __('Se muestran 200 filas; el CSV incluye todas.') }}</p>@endif
    </x-ui.card>

    @if ($programa)
        <x-ui.card :titulo="__('Envío programado por correo')">
            <form wire:submit="programar" class="mb-4 flex flex-wrap items-end gap-3">
                <x-ui.field :etiqueta="__('Frecuencia')" para="frecuencia"><x-ui.select id="frecuencia" wire:model="frecuencia"><option value="weekly">{{ __('Cada lunes') }}</option><option value="monthly">{{ __('Cada inicio de mes') }}</option></x-ui.select></x-ui.field>
                <x-ui.button type="submit" variante="secundario">{{ __('Programar «:r»', ['r' => __($tipos[$tipo])]) }}</x-ui.button>
            </form>
            <x-ui.table :vacio="__('No tiene reportes programados.')">
                <x-slot:cabecera><th>{{ __('Reporte') }}</th><th>{{ __('Frecuencia') }}</th><th>{{ __('Próximo envío') }}</th><th></th></x-slot:cabecera>
                @foreach ($programados as $p)
                    <tr wire:key="prog-{{ $p->id }}"><td>{{ __($tipos[$p->report_type] ?? $p->report_type) }}</td><td>{{ $p->frequency === 'weekly' ? __('Semanal') : __('Mensual') }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($p->next_run_at)->format('d/m/Y H:i') }}</td>
                        <td class="text-right"><x-ui.button tamano="sm" variante="peligro" wire:click="cancelar({{ $p->id }})" wire:confirm="{{ __('¿Cancelar este envío programado? Dejará de llegarle por correo.') }}">{{ __('Cancelar') }}</x-ui.button></td></tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
