{{--
    Botón o enlace con aspecto de botón.
    <x-ui.button variante="primario|secundario|peligro|fantasma" tamano="sm|md" icono="plus" href="…">Texto</x-ui.button>
--}}
@props(['variante' => 'primario', 'tamano' => 'md', 'icono' => null, 'href' => null, 'type' => 'button'])

@php
    $clases = [
        'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-marca-600 disabled:cursor-not-allowed disabled:opacity-50 data-loading:opacity-60',
        match ($tamano) {
            'sm' => 'px-3 py-1.5 text-sm',
            default => 'px-4 py-2 text-sm',
        },
        match ($variante) {
            'secundario' => 'bg-white text-zinc-800 ring-1 ring-inset ring-zinc-300 hover:bg-zinc-50',
            'peligro' => 'bg-red-600 text-white hover:bg-red-700',
            'fantasma' => 'text-zinc-700 hover:bg-zinc-100',
            default => 'bg-marca-700 text-white hover:bg-marca-800',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($clases) }}>
        @if ($icono)
            <x-ui.icon :name="$icono" class="size-4" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($clases) }}>
        @if ($icono)
            <x-ui.icon :name="$icono" class="size-4" />
        @endif
        {{ $slot }}
    </button>
@endif
