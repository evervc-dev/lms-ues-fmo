{{--
    Tarjeta con título, descripción y acciones opcionales.
    <x-ui.card titulo="…" descripcion="…"><x-slot:acciones>…</x-slot:acciones>contenido</x-ui.card>
--}}
@props(['titulo' => null, 'descripcion' => null])

<section {{ $attributes->class(['rounded-xl bg-white shadow-sm ring-1 ring-zinc-200']) }}>
    @if ($titulo || isset($acciones))
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-100 px-4 py-3 sm:px-5">
            <div class="min-w-0">
                @if ($titulo)
                    <h2 class="text-base font-semibold text-zinc-900">{{ $titulo }}</h2>
                @endif
                @if ($descripcion)
                    <p class="mt-0.5 text-sm text-zinc-600">{{ $descripcion }}</p>
                @endif
            </div>
            @isset($acciones)
                <div class="flex shrink-0 items-center gap-2">{{ $acciones }}</div>
            @endisset
        </header>
    @endif
    <div class="px-4 py-4 sm:px-5">{{ $slot }}</div>
</section>
