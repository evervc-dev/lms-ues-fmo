{{-- Variante «Fichas»: encabezado institucional en dos columnas y fichas horizontales, foto a la izquierda. --}}
<header class="border-b border-borde bg-white">
    <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 sm:px-6 md:grid-cols-[auto_1fr] lg:px-8">
        <img src="{{ asset('img/escudo-ues.svg') }}" alt="{{ __('Escudo de la Universidad de El Salvador') }}" class="mx-auto h-32 w-auto md:mx-0 md:h-40">
        <div class="text-center md:border-l-4 md:border-marca-600 md:pl-8 md:text-left">
            <p class="text-sm font-semibold uppercase tracking-wide text-marca-700">{{ __('Universidad de El Salvador · Facultad Multidisciplinaria Oriental') }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-texto sm:text-4xl">{{ __('Equipo de desarrollo del LMS') }}</h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-texto-suave">{{ __('Aula virtual de Ingeniería de Sistemas Informáticos, diseñada, desarrollada y probada por estudiantes de la carrera.') }}</p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2 md:justify-start">
                @foreach ($tecnologias as $tecnologia)
                    <span class="rounded-md bg-marca-50 px-2 py-1 text-xs font-medium text-marca-800">{{ $tecnologia }}</span>
                @endforeach
            </div>
        </div>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 pb-12 pt-10 sm:px-6 lg:px-8">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-texto">{{ __('Integrantes') }} <span class="font-normal text-texto-suave">({{ $integrantes->count() }})</span></h2>
        <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-marca-700 hover:underline">
            <x-ui.icon name="arrow-left" class="size-4" />
            {{ $volver }}
        </a>
    </div>

    <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($integrantes as $integrante)
            <li class="flex items-center gap-4 rounded-xl bg-white p-3 shadow-sm ring-1 ring-borde transition hover:ring-marca-300">
                <img src="{{ $integrante['src'] }}" alt="{{ $integrante['foto'] ? __('Foto de :nombre', ['nombre' => $integrante['completo']]) : __('Sin foto') }}"
                     width="400" height="400" loading="lazy" class="size-16 shrink-0 rounded-lg object-cover">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-texto">{{ $integrante['nombre'] }}</p>
                    <p class="truncate text-sm text-texto-suave">{{ $integrante['apellido'] }}</p>
                </div>
                <span class="self-start font-mono text-xs text-texto-desactivado">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
            </li>
        @endforeach
    </ol>
</main>

@include('modules.identidad.equipo.pie')
