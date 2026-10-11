{{--
    Layout Aplicación (docs/13 Layout/Layout base.md): cabecera, menú lateral, migas de pan y contenido.
    Desde 1024 px el menú queda fijo y se puede contraer; por debajo, ☰ lo abre sobre el contenido (ADR-034).
    Las variables $usuario, $iniciales, $menu, $periodoActivo y $avisosSinLeer vienen de App\Support\Navegacion\Cabecera.

    <x-layouts::app title="Mis materias" :migas="[…]" ayuda="estudiante#3-inscribirse-en-una-materia-con-clave">
        <x-slot:acciones>…</x-slot:acciones>
        contenido
    </x-layouts::app>
--}}
@props(['title' => null, 'migas' => [], 'ayuda' => null])

@php
    extract(app(\App\Support\Navegacion\Cabecera::class)->datos());
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-zinc-50">
<head>
    @include('layouts::partials.head')
</head>
<body class="h-full font-sans text-zinc-900 antialiased">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">{{ __('Saltar al contenido') }}</a>

    <div x-data="{ menuAbierto: false, contraido: $persist(false).as('lms.menu.contraido') }" class="min-h-full">
        <header class="fixed inset-x-0 top-0 z-30 flex flex-col">
            @if ($usuario->is_emergency)
                <div role="alert" class="bg-red-700 px-4 py-1.5 text-center text-sm font-semibold text-white">{{ __('Está usando la cuenta de emergencia') }}</div>
            @endif
            <div class="flex h-14 items-center gap-2 border-b border-zinc-200 bg-white px-3 sm:gap-3 sm:px-4">
                <button
                    type="button"
                    x-on:click="window.matchMedia('(min-width: 1024px)').matches ? contraido = ! contraido : menuAbierto = true"
                    class="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
                    aria-controls="menu-lateral"
                    :aria-expanded="(window.matchMedia('(min-width: 1024px)').matches ? ! contraido : menuAbierto).toString()"
                    aria-label="{{ __('Menú') }}"
                >
                    <x-ui.icon name="bars-3" class="size-6" />
                </button>

                <a href="{{ route('inicio') }}" class="flex items-center gap-2 font-semibold text-marca-800">
                    <span class="grid size-8 place-items-center rounded-lg bg-marca-700 text-xs font-bold text-white">UES</span>
                    <span class="hidden sm:inline">LMS UES FMO</span>
                </a>

                <div class="ml-auto flex items-center gap-1 sm:gap-2">
                    <x-ui.badge :color="$periodoActivo ? 'marca' : 'gris'" class="hidden md:inline-flex">
                        {{ $periodoActivo ? __('Período :periodo · en curso', ['periodo' => $periodoActivo]) : __('Sin período activo') }}
                    </x-ui.badge>

                    @if ($ayuda && Route::has('ayuda'))
                        <a href="{{ route('ayuda', ['manual' => $ayuda]) }}" class="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100" aria-label="{{ __('Ayuda de esta pantalla') }}">
                            <x-ui.icon name="question-mark-circle" class="size-6" />
                        </a>
                    @endif

                    <a
                        @if (Route::has('notificaciones')) href="{{ route('notificaciones') }}" @else aria-disabled="true" @endif
                        class="relative rounded-lg p-2 text-zinc-600 hover:bg-zinc-100"
                        aria-label="{{ trans_choice('{0} Notificaciones|{1} Notificaciones: 1 sin leer|[2,*] Notificaciones: :count sin leer', $avisosSinLeer) }}"
                    >
                        <x-ui.icon name="bell" class="size-6" />
                        @if ($avisosSinLeer > 0)
                            <span class="absolute right-1 top-1 grid min-w-4 place-items-center rounded-full bg-marca-700 px-1 text-[10px] font-bold leading-4 text-white">{{ $avisosSinLeer > 99 ? '99+' : $avisosSinLeer }}</span>
                        @endif
                    </a>

                    <div x-data="{ abierto: false }" class="relative" x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">
                        <button type="button" x-on:click="abierto = ! abierto" :aria-expanded="abierto.toString()" aria-haspopup="menu" class="flex items-center gap-2 rounded-lg p-1 hover:bg-zinc-100">
                            <span class="grid size-8 place-items-center rounded-full bg-zinc-200 text-xs font-semibold text-zinc-700" aria-hidden="true">{{ $iniciales }}</span>
                            <span class="sr-only">{{ __('Menú de usuario') }}</span>
                            <x-ui.icon name="chevron-down" class="hidden size-4 text-zinc-500 sm:block" />
                        </button>
                        <div x-show="abierto" x-transition x-cloak role="menu" class="absolute right-0 mt-2 w-64 rounded-xl bg-white p-2 shadow-lg ring-1 ring-zinc-200">
                            <div class="border-b border-zinc-100 px-3 pb-2 pt-1">
                                <p class="truncate text-sm font-semibold text-zinc-900">{{ $usuario->fullName() }}</p>
                                <p class="truncate text-xs text-zinc-500">{{ $usuario->institutional_email }}</p>
                            </div>
                            @if (Route::has('perfil'))
                                <a role="menuitem" href="{{ route('perfil') }}" class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-100"><x-ui.icon name="user-circle" class="size-4" />{{ __('Mi perfil') }}</a>
                            @endif
                            @if (Route::has('ayuda'))
                                <a role="menuitem" href="{{ route('ayuda') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-100"><x-ui.icon name="question-mark-circle" class="size-4" />{{ __('Ayuda') }}</a>
                            @endif
                            @if (Route::has('logout'))
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button role="menuitem" type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-100"><x-ui.icon name="arrow-right-start-on-rectangle" class="size-4" />{{ __('Cerrar sesión') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Menú en el teléfono y la tableta: se abre sobre el contenido. --}}
        <div x-show="menuAbierto" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('Menú principal') }}">
            <div x-show="menuAbierto" x-transition.opacity class="fixed inset-0 bg-zinc-900/50" x-on:click="menuAbierto = false"></div>
            <div
                x-show="menuAbierto"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                x-trap.noscroll="menuAbierto"
                x-on:keydown.escape.window="menuAbierto = false"
                x-data="{ contraido: false }"
                class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-white shadow-xl"
            >
                <div class="flex h-14 items-center justify-between border-b border-zinc-200 px-4">
                    <span class="font-semibold text-marca-800">LMS UES FMO</span>
                    <button type="button" x-on:click="menuAbierto = false" class="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100" aria-label="{{ __('Cerrar menú') }}">
                        <x-ui.icon name="x-mark" class="size-6" />
                    </button>
                </div>
                @include('layouts::partials.menu')
            </div>
        </div>

        {{-- Menú fijo desde 1024 px. --}}
        <aside
            id="menu-lateral"
            @class(['fixed bottom-0 left-0 z-20 hidden flex-col border-r border-zinc-200 bg-white transition-[width] lg:flex', 'top-[5.5rem]' => $usuario->is_emergency, 'top-14' => ! $usuario->is_emergency])
            :class="contraido ? 'w-16' : 'w-64'"
        >
            @include('layouts::partials.menu')
        </aside>

        <div @class(['transition-[padding]', 'pt-[5.5rem]' => $usuario->is_emergency, 'pt-14' => ! $usuario->is_emergency]) :class="contraido ? 'lg:pl-16' : 'lg:pl-64'">
            <main id="contenido" class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 sm:px-6 lg:px-8">
                <x-ui.breadcrumbs :migas="$migas" />
                @if ($title || isset($acciones))
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        @if ($title)
                            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">{{ $title }}</h1>
                        @endif
                        @isset($acciones)
                            <div class="flex flex-wrap items-center gap-2">{{ $acciones }}</div>
                        @endisset
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>

        <x-ui.toasts />
    </div>

    @livewireScripts
</body>
</html>
