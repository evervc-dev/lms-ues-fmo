{{-- Mis materias (RF29, RF18, maqueta 05). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Mis materias')" :subtitulo="__('Materias del período en curso con su avance.')">
        <x-slot:acciones><x-ui.button icono="plus" x-on:click="$dispatch('abrir-modal', 'inscribirme')">{{ __('Inscribirme con clave') }}</x-ui.button></x-slot:acciones>
    </x-ui.encabezado>

    @if ($materias->isEmpty())
        <x-ui.card><x-ui.empty-state icono="book-open" :titulo="__('Aún no tiene materias')">{{ __('Inscríbase con la clave que le dio su docente o su coordinador.') }}</x-ui.empty-state></x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($materias as $m)
                <a href="{{ route('secciones.contenidos', ['seccion' => $m->ulid]) }}" wire:navigate wire:key="materia-{{ $m->id }}" class="flex flex-col gap-3 rounded-xl bg-white p-4 ring-1 ring-borde transition hover:ring-marca-300">
                    <div class="flex gap-1"><x-ui.badge color="marca">{{ $m->code }}</x-ui.badge><x-ui.badge>{{ __('Grupo :g', ['g' => $m->grupo]) }}</x-ui.badge></div>
                    <h2 class="font-semibold text-texto">{{ $m->name }}</h2>
                    <p class="text-sm text-texto-suave">{{ $m->docente ?? __('Docente por asignar') }}</p>
                    <x-ui.progress :valor="$m->recursos ? 100 * $m->completados / $m->recursos : 0" :etiqueta="__('Avance de :m', ['m' => $m->code])" />
                </a>
            @endforeach
        </div>
    @endif

    <x-ui.modal nombre="inscribirme" :titulo="__('Inscribirme con clave')">
        <div class="flex flex-col gap-4">
            <form wire:submit="buscarClave" class="flex items-end gap-2">
                <x-ui.field class="flex-1" :etiqueta="__('Clave de la asignatura')" para="clave" error="clave" :ayuda="__('Se la da su docente o su coordinador.')" requerido>
                    <x-ui.input id="clave" wire:model="clave" placeholder="PRN115-XXXXX" autocomplete="off" />
                </x-ui.field>
                <x-ui.button type="submit" variante="secundario">{{ __('Buscar') }}</x-ui.button>
            </form>

            @if ($opciones)
                <div>
                    <p class="mb-2 text-sm font-medium text-texto">{{ $opciones['asignatura']['code'] }} · {{ $opciones['asignatura']['name'] }} — {{ __('elija su sección:') }}</p>
                    <div class="flex flex-col gap-2">
                        @foreach ($opciones['secciones'] as $s)
                            @php($bloqueada = $s['llena'] || $s['choque'])
                            <label @class(['flex items-start gap-3 rounded-lg p-3 ring-1', 'ring-borde hover:bg-zinc-50' => ! $bloqueada, 'cursor-not-allowed bg-zinc-50 text-texto-desactivado ring-borde' => $bloqueada])>
                                <input type="radio" wire:model="seccionElegida" value="{{ $s['id'] }}" @disabled($bloqueada) class="mt-1 text-marca-600 focus:ring-marca-600">
                                <span class="text-sm"><span class="font-semibold">{{ __('Grupo :g', ['g' => $s['grupo']]) }}</span> · {{ $s['horario'] ?: __('sin horario') }}
                                    <span class="block text-xs">{{ $s['llena'] ? __('Sin cupo') : ($s['choque'] ? __('Choca con :s', ['s' => $s['choque']]) : __(':n cupos libres', ['n' => $s['cupo']])) }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    @error('seccionElegida')<p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
            @endif
        </div>
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'inscribirme')">{{ __('Cancelar') }}</x-ui.button>
            @if ($opciones)<x-ui.button wire:click="inscribirme">{{ __('Inscribirme') }}</x-ui.button>@endif
        </x-slot:pie>
    </x-ui.modal>
</div>
