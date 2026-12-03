{{-- Variante «Dividida»: panel institucional rojo a la izquierda con lo que ofrece el aula; formulario a la derecha. --}}
@extends('modules.identidad.login.pagina')

@section('contenido')
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-marca-700 via-marca-800 to-marca-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -right-32 -top-32 size-[28rem] rounded-full bg-white/5" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 size-80 rounded-full bg-white/5" aria-hidden="true"></div>

            <div class="relative flex items-center gap-3">
                <span class="grid size-14 place-items-center rounded-2xl bg-white p-1.5 shadow">
                    <img src="{{ asset('img/escudo-ues.svg') }}" alt="" class="h-full w-auto">
                </span>
                <div class="leading-tight">
                    <p class="text-sm font-semibold uppercase tracking-wide">{{ __('Universidad de El Salvador') }}</p>
                    <p class="text-xs text-white/70">{{ __('Facultad Multidisciplinaria Oriental') }}</p>
                </div>
            </div>

            <div class="relative max-w-md">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-marca-200">{{ __('Ingeniería de Sistemas Informáticos') }}</p>
                <h2 class="mt-3 text-4xl font-bold leading-tight tracking-tight">{{ __('Su carrera, en un solo lugar') }}</h2>
                <ul class="mt-8 space-y-4 text-sm text-white/85">
                    @foreach ([
                        ['book-open', __('Materiales y lecciones de cada asignatura')],
                        ['clipboard-document-check', __('Tareas, exámenes y sus calificaciones')],
                        ['qr-code', __('Asistencia con código QR desde su celular')],
                        ['bell', __('Avisos de sus docentes al instante')],
                    ] as [$icono, $texto])
                        <li class="flex items-center gap-3">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white/10 ring-1 ring-white/15">
                                <x-ui.icon :name="$icono" class="size-5" />
                            </span>
                            {{ $texto }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-xs text-white/50">© {{ now()->year }} {{ __('Universidad de El Salvador · Facultad Multidisciplinaria Oriental') }}</p>
        </aside>

        <main class="flex items-center justify-center px-4 py-12 sm:px-8">
            <div class="w-full max-w-sm">
                <img src="{{ asset('img/escudo-ues.svg') }}" alt="{{ __('Escudo de la Universidad de El Salvador') }}" class="mx-auto mb-6 h-20 w-auto lg:hidden">
                <h1 class="text-2xl font-bold tracking-tight text-texto">{{ __('Iniciar sesión') }}</h1>
                <p class="mb-6 mt-2 text-sm leading-relaxed text-texto-suave">{{ __('Ingrese con su cuenta institucional de la Universidad de El Salvador para acceder a sus asignaturas, evaluaciones y asistencia.') }}</p>
                @include('modules.identidad.login.acciones')
                <p class="mt-8 text-center text-xs text-texto-suave">
                    <a href="{{ route('equipo') }}" class="hover:text-marca-700 hover:underline">{{ __('Conozca al equipo que lo desarrolló') }}</a>
                </p>
            </div>
        </main>
    </div>
@endsection
