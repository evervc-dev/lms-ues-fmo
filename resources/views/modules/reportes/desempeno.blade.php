{{-- Desempeño docente (RF33, maqueta 27). --}}
@php($pct = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.').' %')
<div class="flex flex-col gap-5 lg:h-full">
    <x-ui.encabezado :titulo="__('Desempeño docente')" :subtitulo="__('Docentes de su departamento en el período elegido.')">
        <x-slot:acciones>
            <x-ui.select wire:model.live="periodo" :aria-label="__('Período')">
                @foreach ($periodos as $p)
                    <option value="{{ $p->status === 'active' ? '' : $p->id }}">{{ $p->name }}{{ $p->status === 'active' ? ' · '.__('en curso') : '' }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select wire:model.live="orden" :aria-label="__('Ordenar por')">
                <option value="last_name">{{ __('Ordenar por nombre') }}</option><option value="puntualidad">{{ __('Puntualidad') }}</option><option value="recursos">{{ __('Recursos') }}</option>
                <option value="revisionHoras">{{ __('Tiempo de revisión') }}</option><option value="publicadas">{{ __('Notas publicadas') }}</option>
            </x-ui.select>
            <x-ui.button variante="secundario" icono="arrow-up-tray" wire:click="exportar">{{ __('Exportar CSV') }}</x-ui.button>
        </x-slot:acciones>
    </x-ui.encabezado>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.stat :etiqueta="__('Puntualidad promedio')" :valor="$pct($promedios['puntualidad'])" icono="clock" />
        <x-ui.stat :etiqueta="__('Recursos por docente')" :valor="$promedios['recursos'] === null ? '—' : round($promedios['recursos'])" icono="book-open" />
        <x-ui.stat :etiqueta="__('Revisión promedio')" :valor="$promedios['revision'] === null ? '—' : round($promedios['revision']).' h'" icono="inbox-stack" />
    </div>

    <x-ui.alert tipo="aviso" :titulo="__('Indicadores provisionales')">{{ __('Puntualidad: sesiones de asistencia abiertas hasta 15 min después del inicio. Revisión: horas entre la entrega y su nota. RF33 tiene pendiente la definición oficial de los KPI.') }}</x-ui.alert>

    <x-ui.table ajustar :vacio="__('No hay docentes con secciones en el período.')">
        <x-slot:cabecera><th>{{ __('Docente') }}</th><th>{{ __('Depto.') }}</th><th class="text-right">{{ __('Secciones') }}</th><th class="text-right">{{ __('Puntualidad') }}</th><th class="text-right">{{ __('Recursos') }}</th><th class="text-right">{{ __('Revisión') }}</th><th class="text-right">{{ __('Notas publicadas') }}</th></x-slot:cabecera>
        @foreach ($filas as $f)
            <tr wire:key="doc-{{ $f->id }}">
                <td>{{ $f->last_name }}, {{ $f->first_name }}</td><td>{{ $f->departamento }}</td><td class="text-right">{{ $f->secciones }}</td>
                <td @class(['text-right', 'text-red-700' => $f->puntualidad !== null && $f->puntualidad < 70])>{{ $pct($f->puntualidad) }}</td>
                <td class="text-right">{{ $f->recursos }}</td>
                <td class="text-right">{{ $f->revisionHoras === null ? '—' : $f->revisionHoras.' h' }}</td>
                <td class="text-right">{{ $pct($f->publicadas) }}</td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
