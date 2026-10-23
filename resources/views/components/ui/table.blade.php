{{--
    Tabla con desplazamiento horizontal en pantallas angostas.
    <x-ui.table vacio="No hay solicitudes pendientes.">
        <x-slot:cabecera><th>Estudiante</th><th>Motivo</th></x-slot:cabecera>
        <tr>…</tr>
    </x-ui.table>

    Con `ajustar`, y desde 1024 px, la tabla ocupa el alto que queda en la pantalla y se desplaza por dentro,
    con los nombres de columna fijos arriba; así el título y los indicadores siempre quedan a la vista
    (docs/13 Layout/Layout base.md). Requiere un contenedor en columna con alto definido: la tarjeta con
    `ajustar` o el div raíz de la pantalla con `lg:h-full`. En teléfono y tableta no cambia nada.
--}}
@props(['vacio' => null, 'ajustar' => false])

<div {{ $attributes->class([
    'rounded-xl bg-white ring-1 ring-zinc-200',
    'overflow-x-auto' => ! $ajustar,
    'overflow-auto lg:min-h-0 lg:flex-1' => $ajustar,
]) }}>
    <table class="min-w-full divide-y divide-zinc-200 text-sm">
        @isset($cabecera)
            <thead @class([
                'bg-zinc-50 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 [&_th]:px-4 [&_th]:py-3',
                // El borde va en cada th: el de la tabla no acompaña a la cabecera fija al desplazarse.
                'lg:sticky lg:top-0 lg:z-10 lg:[&_th]:border-b lg:[&_th]:border-zinc-200' => $ajustar,
            ])>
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
