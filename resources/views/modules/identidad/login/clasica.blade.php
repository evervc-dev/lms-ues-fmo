{{-- Variante «Clásica»: la tarjeta del Layout Invitado, ahora con el escudo y una bienvenida. --}}
<x-layouts::guest>
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-texto">{{ __('Bienvenido al aula virtual') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-texto-suave">{{ __('Ingrese con su cuenta institucional de la Universidad de El Salvador para acceder a sus asignaturas, evaluaciones y asistencia.') }}</p>
    </div>

    @include('modules.identidad.login.acciones')

    <x-slot:despues>
        <x-ui.selector-variantes ruta="login" :variantes="$variantes" :actual="$variante" />
    </x-slot:despues>
</x-layouts::guest>
