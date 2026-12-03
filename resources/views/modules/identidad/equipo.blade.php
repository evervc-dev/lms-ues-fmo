{{--
    Página pública «Equipo»: quienes desarrollaron y probaron el LMS (config/equipo.php).
    Tiene cuatro variantes de diseño que se cambian con ?variante= desde el selector flotante;
    cada una está en resources/views/modules/identidad/equipo/<variante>.blade.php.
    Sin foto se muestra la imagen de perfil genérica (public/img/equipo/sin-foto.png).
    Escudo: public/img/escudo-ues.svg, de Wikimedia Commons (CC BY-SA 3.0), sin cambios.
--}}
@php
    $variantes = [
        'clasica' => __('Clásica'),
        'circular' => __('Circular'),
        'mosaico' => __('Mosaico'),
        'fichas' => __('Fichas'),
    ];
    $variante = array_key_exists((string) request('variante'), $variantes) ? (string) request('variante') : 'clasica';
    $integrantes = collect(config('equipo.integrantes'))
        ->sortBy(fn (array $i): string => $i['apellido'].' '.$i['nombre'])
        ->map(fn (array $i): array => $i + [
            'completo' => $i['nombre'].' '.$i['apellido'],
            'src' => asset('img/equipo/'.($i['foto'] ?? 'sin-foto.png')),
        ])
        ->values();
    $tecnologias = ['Laravel 12', 'Livewire 4', 'PostgreSQL 17', 'Redis', 'Reverb', 'Tailwind CSS'];
    $volver = auth()->check() ? __('Volver al aula') : __('Iniciar sesión');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-fondo">
<head>
    @include('layouts::partials.head', ['title' => __('Equipo de desarrollo')])
</head>
<body class="min-h-full font-sans text-texto antialiased">
    @include('modules.identidad.equipo.'.$variante)

    {{-- Selector de variante: flotante abajo, se navega con enlaces (sin JavaScript). --}}
    <nav aria-label="{{ __('Variante de diseño') }}" class="fixed inset-x-0 bottom-4 z-50 flex justify-center px-4">
        <ul class="flex gap-1 rounded-full bg-white/95 p-1 shadow-lg ring-1 ring-borde backdrop-blur">
            @foreach ($variantes as $clave => $nombre)
                <li>
                    <a href="{{ route('equipo', ['variante' => $clave]) }}"
                       @if ($clave === $variante) aria-current="page" @endif
                       @class([
                           'block rounded-full px-3 py-1.5 text-xs font-medium transition-colors sm:px-4 sm:text-sm',
                           'bg-marca-600 text-white' => $clave === $variante,
                           'text-texto-suave hover:bg-zinc-100 hover:text-texto' => $clave !== $variante,
                       ])>{{ $nombre }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
</body>
</html>
