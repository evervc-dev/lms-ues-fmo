{{--
    Menú unificado (ADR-034). Recibe $menu de App\Support\Navegacion\Menu.
    Dentro del layout se muestra completo o contraído a íconos según «contraido» (Alpine).
--}}
<nav aria-label="{{ __('Menú principal') }}" class="flex flex-1 flex-col gap-4 overflow-y-auto px-3 py-4">
    @foreach ($menu['grupos'] as $grupo)
        <div class="flex flex-col gap-1">
            @if ($menu['conTitulos'] && $grupo['titulo'])
                <p x-show="! contraido" class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $grupo['titulo'] }}</p>
                <hr x-show="contraido" x-cloak class="mx-2 border-zinc-200">
            @endif
            @foreach ($grupo['opciones'] as $opcion)
                @if ($opcion->disponible())
                    <a
                        href="{{ $opcion->url }}"
                        @if ($opcion->activa) aria-current="page" @endif
                        :title="contraido ? @js($opcion->etiqueta) : null"
                        @class([
                            'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-marca-50 text-marca-800' => $opcion->activa,
                            'text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900' => ! $opcion->activa,
                        ])
                    >
                        <x-ui.icon :name="$opcion->icono" @class(['text-marca-700' => $opcion->activa, 'text-zinc-500 group-hover:text-zinc-700' => ! $opcion->activa]) />
                        <span x-show="! contraido" class="truncate">{{ $opcion->etiqueta }}</span>
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        :title="contraido ? @js($opcion->etiqueta.' (pronto)') : null"
                        class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-zinc-400"
                    >
                        <x-ui.icon :name="$opcion->icono" />
                        <span x-show="! contraido" class="flex-1 truncate">{{ $opcion->etiqueta }}</span>
                        <span x-show="! contraido" class="text-[10px] font-semibold uppercase tracking-wide">{{ __('Pronto') }}</span>
                    </span>
                @endif
            @endforeach
        </div>
    @endforeach

    @if (Route::has('logout'))
        <form method="POST" action="{{ route('logout') }}" class="mt-auto">
            @csrf
            <button type="submit" :title="contraido ? @js(__('Cerrar sesión')) : null" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900">
                <x-ui.icon name="arrow-right-start-on-rectangle" class="text-zinc-500" />
                <span x-show="! contraido">{{ __('Cerrar sesión') }}</span>
            </button>
        </form>
    @endif
</nav>
