{{-- Variante «Mosaico»: fondo oscuro, fotos a sangre en blanco y negro que toman color al pasar el puntero. --}}
<div class="min-h-screen bg-zinc-950 text-white">
    <header class="mx-auto max-w-7xl px-4 pb-10 pt-8 sm:px-6 lg:px-8">
        <nav class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white p-1.5">
                    <img src="{{ asset('img/escudo-ues.svg') }}" alt="{{ __('Escudo de la Universidad de El Salvador') }}" class="h-full w-auto">
                </span>
                <div class="flex flex-col leading-tight">
                    <span class="text-sm font-semibold uppercase tracking-wide">{{ __('UES · FMO') }}</span>
                    <span class="text-xs text-white/60">{{ __('Ingeniería de Sistemas Informáticos') }}</span>
                </div>
            </div>
            <a href="{{ url('/') }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-white/80 ring-1 ring-white/20 transition-colors hover:bg-white/10 hover:text-white">
                <x-ui.icon name="arrow-left" class="size-4" />
                {{ $volver }}
            </a>
        </nav>
        <div class="mt-14 flex flex-wrap items-end justify-between gap-6">
            <h1 class="max-w-3xl text-4xl font-bold leading-none tracking-tight sm:text-6xl">
                {{ __('Hecho por') }} <span class="text-marca-400">{{ __('estudiantes') }}</span> {{ __('de la FMO') }}
            </h1>
            <p class="max-w-sm text-sm leading-relaxed text-white/60">{{ __('Diseñaron, desarrollaron y probaron el aula virtual de Ingeniería de Sistemas Informáticos.') }}</p>
        </div>
    </header>

    <main class="pb-28">
        <ul class="grid grid-cols-2 gap-px bg-white/10 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($integrantes as $integrante)
                <li class="group relative aspect-[4/5] overflow-hidden bg-zinc-900">
                    <img src="{{ $integrante['src'] }}" alt="{{ $integrante['foto'] ? __('Foto de :nombre', ['nombre' => $integrante['completo']]) : __('Sin foto') }}"
                         width="400" height="400" loading="lazy"
                         class="size-full object-cover grayscale transition duration-500 group-hover:grayscale-0 motion-safe:group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/10 to-transparent" aria-hidden="true"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4">
                        <div class="mb-2 h-0.5 w-8 bg-marca-500 transition-all duration-300 group-hover:w-14" aria-hidden="true"></div>
                        <p class="text-sm font-semibold sm:text-base">{{ $integrante['nombre'] }}</p>
                        <p class="text-xs text-white/70 sm:text-sm">{{ $integrante['apellido'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>

        <ul class="mx-auto mt-10 flex max-w-7xl flex-wrap justify-center gap-2 px-4" aria-label="{{ __('Tecnologías') }}">
            @foreach ($tecnologias as $tecnologia)
                <li class="rounded-full px-3 py-1 text-xs text-white/60 ring-1 ring-white/15">{{ $tecnologia }}</li>
            @endforeach
        </ul>
        <p class="mt-6 text-center text-xs text-white/40">© {{ now()->year }} {{ __('Universidad de El Salvador · Facultad Multidisciplinaria Oriental') }}</p>
    </main>
</div>
