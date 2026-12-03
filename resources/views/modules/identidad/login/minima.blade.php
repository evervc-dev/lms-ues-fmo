{{-- Variante «Mínima»: fondo blanco, escudo grande, un solo botón; sin tarjeta ni adornos. --}}
@extends('modules.identidad.login.pagina')

@section('contenido')
    <div class="flex min-h-screen flex-col bg-white">
        <div class="h-1.5 bg-gradient-to-r from-marca-600 via-marca-500 to-marca-800" aria-hidden="true"></div>
        <main class="flex flex-1 items-center justify-center px-4 py-16">
            <div class="w-full max-w-sm text-center">
                <img src="{{ asset('img/escudo-ues.svg') }}" alt="{{ __('Escudo de la Universidad de El Salvador') }}" class="mx-auto h-32 w-auto">
                <h1 class="mt-8 text-3xl font-bold tracking-tight text-texto">{{ __('Aula virtual') }}</h1>
                <p class="mt-1 text-base text-texto-suave">{{ __('Ingeniería de Sistemas Informáticos · UES FMO') }}</p>
                <div class="mt-10 text-left">
                    @include('modules.identidad.login.acciones')
                </div>
            </div>
        </main>
        <footer class="pb-20 text-center text-xs text-texto-suave">
            © {{ now()->year }} {{ __('Universidad de El Salvador · Facultad Multidisciplinaria Oriental') }}
            · <a href="{{ route('equipo') }}" class="hover:text-marca-700 hover:underline">{{ __('Equipo') }}</a>
        </footer>
    </div>
@endsection
