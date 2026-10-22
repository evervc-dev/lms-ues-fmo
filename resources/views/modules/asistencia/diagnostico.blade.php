{{-- Diagnóstico de asistencia (RF20, maqueta 31). --}}
<div class="flex flex-col gap-5 lg:h-full">
    <x-ui.encabezado :titulo="__('Diagnóstico de asistencia')" :subtitulo="__('Cada intento de marcación con su motivo exacto y la distancia al área. Solo lectura: no se puede cambiar la asistencia desde aquí.')" />

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat :etiqueta="__('Registros de hoy')" :valor="$hoy['ok'] ?? 0" icono="check-circle" tono="exito" />
        <x-ui.stat :etiqueta="__('Código vencido')" :valor="$hoy['token_expired'] ?? 0" icono="clock" tono="aviso" />
        <x-ui.stat :etiqueta="__('Fuera del área')" :valor="$hoy['out_of_range'] ?? 0" icono="map-pin" tono="error" />
        <x-ui.stat :etiqueta="__('Dispositivo inválido')" :valor="$hoy['invalid_device'] ?? 0" icono="device-phone-mobile" tono="error" />
    </div>

    <x-ui.card ajustar>
        <x-ui.search class="mb-4" wire:model.live.debounce.300ms="buscar" :placeholder="__('Buscar estudiante por correo, carné o nombre…')" />
        <p class="mb-3 text-sm text-texto-suave">{{ $buscar === '' ? __('Mostrando los intentos rechazados de hoy.') : __('Intentos del estudiante buscado (últimos 100).') }}</p>

        <x-ui.table ajustar :vacio="$buscar === '' ? __('No hay rechazos hoy.') : __('No hay intentos para esa búsqueda.')">
            <x-slot:cabecera><th>{{ __('Fecha y hora') }}</th><th>{{ __('Estudiante') }}</th><th>{{ __('Sesión') }}</th><th>{{ __('Resultado') }}</th><th class="text-right">{{ __('Distancia') }}</th></x-slot:cabecera>
            @foreach ($intentos as $i)
                <tr wire:key="intento-{{ $i->id }}">
                    <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($i->occurred_at)->timezone('America/El_Salvador')->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $i->first_name }} {{ $i->last_name }}<p class="text-xs text-texto-suave">{{ $i->student_code ?? $i->institutional_email }}</p></td>
                    <td>{{ $i->materia }} · {{ $i->grupo }}<p class="text-xs text-texto-suave">{{ \Illuminate\Support\Carbon::parse($i->session_date)->format('d/m/Y') }}</p></td>
                    <td><x-ui.badge :color="$i->result === 'ok' ? 'verde' : ($i->result === 'token_expired' ? 'ambar' : 'rojo')">{{ __($motivos[$i->result] ?? $i->result) }}</x-ui.badge></td>
                    <td class="text-right">{{ $i->distance_m !== null ? number_format($i->distance_m).' m' : '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</div>
