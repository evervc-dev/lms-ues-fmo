{{-- Analítica de la sección (RF13, maqueta 42). --}}
@php
    $maximo = max(1, collect($celdas)->max('aperturas') ?? 1);
    $sinAbrir = $estudiantes->filter(fn ($e) => ! collect($celdas)->contains(fn ($c) => (int) $c->enrollment_id === (int) $e->id))->count();
@endphp
<div class="flex flex-col gap-5">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />

    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.stat :etiqueta="__('Recursos publicados')" :valor="$recursos->count()" icono="book-open" />
        <x-ui.stat :etiqueta="__('Aperturas')" :valor="number_format(collect($celdas)->sum('aperturas'))" icono="eye" />
        <x-ui.stat :etiqueta="__('Estudiantes sin abrir nada')" :valor="$sinAbrir" icono="exclamation-triangle" :tono="$sinAbrir ? 'aviso' : 'exito'" />
    </div>

    <x-ui.card :titulo="__('Mapa de calor')" :descripcion="__('Aperturas por estudiante y recurso. Más oscuro = más aperturas. Pase el cursor para ver los minutos.')">
        @if ($recursos->isEmpty() || $estudiantes->isEmpty())
            <x-ui.empty-state icono="chart-bar" :titulo="__('Aún no hay datos')" />
        @else
            <div class="overflow-x-auto">
                <table class="text-xs">
                    <thead><tr><th class="sticky left-0 bg-white p-2 text-left">{{ __('Estudiante') }}</th>
                        @foreach ($recursos as $r)<th class="p-1"><span class="block w-8 truncate" title="{{ $r->unidad }} · {{ $r->title }}">{{ $loop->iteration }}</span></th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($estudiantes as $e)
                            <tr wire:key="fila-{{ $e->id }}">
                                <td class="sticky left-0 whitespace-nowrap bg-white p-2">{{ $e->last_name }}, {{ $e->first_name }}</td>
                                @foreach ($recursos as $r)
                                    @php($c = $celdas[$e->id.'-'.$r->id] ?? null)
                                    <td class="p-0.5"><span class="block size-7 rounded" title="{{ $r->title }}: {{ $c ? __(':a aperturas · :m min', ['a' => $c->aperturas, 'm' => round($c->segundos / 60)]) : __('sin abrir') }}"
                                        style="background-color: {{ $c ? 'color-mix(in srgb, #ae152d '.(15 + 85 * $c->aperturas / $maximo).'%, white)' : '#f4f4f5' }}"></span></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <ol class="mt-4 grid gap-1 text-xs text-texto-suave sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($recursos as $r)<li>{{ $loop->iteration }}. {{ $r->title }}</li>@endforeach
            </ol>
        @endif
    </x-ui.card>
</div>
