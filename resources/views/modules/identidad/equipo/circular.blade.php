{{-- Variante «Circular»: página clara y centrada, escudo grande y retratos redondos con aro de marca. --}}
<div class="h-1 bg-marca-600" aria-hidden="true"></div>
<header class="bg-white">
    <div class="mx-auto flex max-w-4xl flex-col items-center px-4 pb-12 pt-10 text-center sm:px-6">
        <img src="{{ asset('img/escudo-ues.svg') }}" alt="{{ __('Escudo de la Universidad de El Salvador') }}" class="h-28 w-auto sm:h-32">
        <p class="mt-5 text-sm font-semibold uppercase tracking-[0.18em] text-marca-700">{{ __('Universidad de El Salvador') }}</p>
        <p class="text-sm text-texto-suave">{{ __('Facultad Multidisciplinaria Oriental · Ingeniería de Sistemas Informáticos') }}</p>
        <div class="mx-auto my-6 h-px w-24 bg-marca-200" aria-hidden="true"></div>
        <h1 class="text-3xl font-bold tracking-tight text-texto sm:text-4xl">{{ __('Equipo de desarrollo') }}</h1>
        <p class="mt-3 max-w-2xl text-base leading-relaxed text-texto-suave">
            {{ __('Estudiantes que diseñaron, desarrollaron y probaron esta aula virtual.') }}
        </p>
        <a href="{{ url('/') }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-medium text-marca-700 hover:underline">
            <x-ui.icon name="arrow-left" class="size-4" />
            {{ $volver }}
        </a>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 pb-12 pt-12 sm:px-6 lg:px-8">
    <ul class="grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($integrantes as $integrante)
            <li class="group flex flex-col items-center text-center">
                <div class="rounded-full bg-gradient-to-br from-marca-500 to-marca-800 p-1 shadow-md transition duration-300 motion-safe:group-hover:scale-105">
                    <img src="{{ $integrante['src'] }}" alt="{{ $integrante['foto'] ? __('Foto de :nombre', ['nombre' => $integrante['completo']]) : __('Sin foto') }}"
                         width="400" height="400" loading="lazy" class="size-32 rounded-full border-4 border-white object-cover sm:size-36">
                </div>
                <p class="mt-4 text-sm font-semibold text-texto">{{ $integrante['nombre'] }}</p>
                <p class="text-sm text-texto-suave">{{ $integrante['apellido'] }}</p>
            </li>
        @endforeach
    </ul>
</main>

@include('modules.identidad.equipo.pie')
