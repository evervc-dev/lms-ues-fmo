{{--
    Página pública «Equipo»: quienes desarrollaron y probaron el LMS (config/equipo.php).
    Sin foto se muestra la imagen de perfil genérica (public/img/equipo/sin-foto.webp).
    Escudo: public/img/escudo-ues.svg, de Wikimedia Commons (CC BY-SA 3.0), sin cambios.
--}}
@php
    $integrantes = collect(config('equipo.integrantes'))
        ->sortBy(fn (array $i): string => $i['apellido'].' '.$i['nombre'])
        ->map(fn (array $i): array => $i + [
            'completo' => $i['nombre'].' '.$i['apellido'],
            'src' => asset('img/equipo/'.($i['foto'] ?? 'sin-foto.webp')),
        ])
        ->values();
    $volver = auth()->check() ? __('Volver al aula') : __('Iniciar sesión');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-fondo">
<head>
    @include('layouts::partials.head', ['title' => __('Equipo de desarrollo')])
</head>
<body class="min-h-full font-sans text-texto antialiased">
    <header class="relative overflow-hidden bg-gradient-to-br from-marca-700 via-marca-800 to-marca-950 text-white">
        <div class="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-white/5" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-40 left-1/3 size-80 rounded-full bg-white/5" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
            <nav class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white p-1.5 shadow">
                        <img src="{{ asset('img/escudo-ues.svg') }}" alt="{{ __('Escudo de la Universidad de El Salvador') }}" class="h-full w-auto">
                    </span>
                    <div class="hidden flex-col leading-tight sm:flex">
                        <span class="text-sm font-semibold uppercase tracking-wide">{{ __('Universidad de El Salvador') }}</span>
                        <span class="text-xs text-white/70">{{ __('Facultad Multidisciplinaria Oriental') }}</span>
                    </div>
                </div>
                <a href="{{ url('/') }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-white/90 ring-1 ring-white/25 transition-colors hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <x-ui.icon name="arrow-left" class="size-4" />
                    {{ $volver }}
                </a>
            </nav>

            <div class="mt-12 max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-marca-200">{{ __('Ingeniería de Sistemas Informáticos') }}</p>
                <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-5xl">{{ __('El equipo detrás del aula virtual') }}</h1>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-white/80 sm:text-lg">
                    {{ __('Estudiantes de la UES FMO que diseñaron, desarrollaron y probaron este LMS: asignaturas, contenidos, evaluaciones, calificaciones, asistencia con QR y reportes, en un solo lugar.') }}
                </p>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 pb-16 pt-12 sm:px-6 lg:px-8">
        <div class="mb-8">
            <div>
                <h2 class="text-xl font-semibold text-texto sm:text-2xl">{{ __('Integrantes') }}</h2>
                <p class="mt-1 text-sm text-texto-suave">{{ __('En orden alfabético por apellido.') }}</p>
            </div>
        </div>

        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4 xl:grid-cols-5">
            @foreach ($integrantes as $integrante)
                <li class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-borde transition duration-200 hover:shadow-lg hover:ring-marca-200 motion-safe:hover:-translate-y-1">
                    <div class="relative aspect-square overflow-hidden bg-zinc-100">
                        <img src="{{ $integrante['src'] }}" alt="{{ $integrante['foto'] ? __('Foto de :nombre', ['nombre' => $integrante['completo']]) : __('Sin foto') }}"
                             width="400" height="400" loading="lazy" class="size-full object-cover transition duration-300 motion-safe:group-hover:scale-105">
                        <div class="absolute inset-x-0 bottom-0 h-1 origin-left scale-x-0 bg-marca-600 transition-transform duration-300 group-hover:scale-x-100" aria-hidden="true"></div>
                    </div>
                    <div class="px-3 py-3 sm:px-4">
                        <p class="truncate text-sm font-semibold text-texto" title="{{ $integrante['nombre'] }}">{{ $integrante['nombre'] }}</p>
                        <p class="truncate text-sm text-texto-suave" title="{{ $integrante['apellido'] }}">{{ $integrante['apellido'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </main>

    <footer class="border-t border-borde bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-center text-xs text-texto-suave sm:flex-row sm:px-6 sm:text-left lg:px-8">
            <p>{{ __('LMS UES FMO · Aula virtual de Ingeniería de Sistemas Informáticos') }}</p>
            <p>© {{ now()->year }} {{ __('Universidad de El Salvador · Facultad Multidisciplinaria Oriental') }}</p>
        </div>
    </footer>
</body>
</html>
