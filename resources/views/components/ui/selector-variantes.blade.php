{{--
    Selector flotante de variantes de diseño de una página pública (login, equipo): enlaces con ?variante=, sin JavaScript.
    <x-ui.selector-variantes ruta="login" :variantes="['clasica' => 'Clásica', ...]" actual="clasica" />
--}}
@props(['ruta', 'variantes', 'actual'])

<div class="h-16 shrink-0" aria-hidden="true"></div>
<nav aria-label="{{ __('Variante de diseño') }}" class="fixed inset-x-0 bottom-4 z-50 flex justify-center px-4">
    <ul class="flex gap-1 rounded-full bg-white/95 p-1 shadow-lg ring-1 ring-borde backdrop-blur">
        @foreach ($variantes as $clave => $nombre)
            <li>
                <a href="{{ route($ruta, ['variante' => $clave]) }}"
                   @if ($clave === $actual) aria-current="page" @endif
                   @class([
                       'block rounded-full px-3 py-1.5 text-xs font-medium transition-colors sm:px-4 sm:text-sm',
                       'bg-marca-600 text-white' => $clave === $actual,
                       'text-texto-suave hover:bg-zinc-100 hover:text-texto' => $clave !== $actual,
                   ])>{{ $nombre }}</a>
            </li>
        @endforeach
    </ul>
</nav>
