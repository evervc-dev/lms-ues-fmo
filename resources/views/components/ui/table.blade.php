{{--
    Tabla con desplazamiento horizontal en pantallas angostas.
    <x-ui.table vacio="No hay solicitudes pendientes.">
        <x-slot:cabecera><th>Estudiante</th><th>Motivo</th></x-slot:cabecera>
        <tr>…</tr>
    </x-ui.table>
--}}
@props(['vacio' => null])

<div {{ $attributes->class(['overflow-x-auto rounded-xl bg-white ring-1 ring-zinc-200']) }}>
    <table class="min-w-full divide-y divide-zinc-200 text-sm">
        @isset($cabecera)
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 [&_th]:px-4 [&_th]:py-3">
                <tr>{{ $cabecera }}</tr>
            </thead>
        @endisset
        <tbody class="divide-y divide-zinc-100 text-zinc-800 [&_td]:px-4 [&_td]:py-3">
            @if ($slot->isEmpty() && $vacio)
                <tr><td colspan="100" class="text-center text-zinc-500">{{ $vacio }}</td></tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
