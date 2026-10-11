{{-- Vista de sección › Contenidos (RF11, RF18, maquetas 06 y 07). --}}
@php($iconos = ['file' => 'document-chart-bar', 'page' => 'book-open', 'link' => 'arrow-up-tray', 'video' => 'presentation-chart-line', 'folder' => 'rectangle-stack'])
<div class="flex flex-col gap-5">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.search class="w-full max-w-sm" wire:model.live.debounce.300ms="buscar" :placeholder="__('Buscar material por nombre…')" />
        <div class="flex flex-wrap gap-2">
            @if ($gestiona)
                <x-ui.button variante="fantasma" icono="x-circle" :href="route('secciones.papelera', ['seccion' => $seccion])">{{ __('Papelera') }}</x-ui.button>
                <x-ui.button variante="secundario" icono="arrow-up-tray" :href="route('secciones.importar', ['seccion' => $seccion])">{{ __('Importar de un período anterior') }}</x-ui.button>
                <x-ui.button icono="plus" x-on:click="$dispatch('abrir-modal', 'nueva-unidad')">{{ __('Nueva unidad') }}</x-ui.button>
            @endif
        </div>
    </div>

    @if ($esEstudiante)
        <x-ui.card><p class="mb-2 text-sm font-medium text-texto">{{ __('Su avance en la materia') }}</p><x-ui.progress :valor="$avance" :etiqueta="__('Avance')" /></x-ui.card>
    @endif

    @if ($unidades->isEmpty())
        <x-ui.card><x-ui.empty-state icono="book-open" :titulo="$buscar ? __('No hay materiales con ese nombre') : __('Aún no hay materiales')">
            {{ $gestiona ? __('Cree la primera unidad o importe el contenido de un período anterior.') : __('Su docente todavía no publicó materiales.') }}
        </x-ui.empty-state></x-ui.card>
    @else
        <x-ui.accordion>
            @foreach ($unidades as $u)
                <x-ui.accordion.item :titulo="$u->title" :abierto="$loop->first || $buscar !== ''" wire:key="unidad-{{ $u->id }}">
                    <ul class="flex flex-col divide-y divide-borde">
                        @forelse ($u->recursos as $r)
                            <li class="flex items-center gap-3 py-2.5" wire:key="recurso-{{ $r->id }}">
                                <span class="rounded-lg bg-marca-50 p-2 text-marca-600"><x-ui.icon :name="$iconos[$r->resource_type] ?? 'book-open'" class="size-4" /></span>
                                <a href="{{ route('secciones.recurso', ['seccion' => $seccion, 'recurso' => $r->ulid]) }}" wire:navigate class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-texto hover:text-marca-700">{{ $r->title }}</span>
                                    <span class="text-xs text-texto-suave">{{ __($tipos[$r->resource_type] ?? $r->resource_type) }}{{ $r->description ? ' · '.\Illuminate\Support\Str::limit($r->description, 60) : '' }}</span>
                                </a>
                                @if ($esEstudiante)
                                    @if ($r->completado)
                                        <x-ui.badge color="verde"><x-ui.icon name="check-circle" class="size-3.5" /> {{ __('Completado') }}</x-ui.badge>
                                    @elseif ($r->completion_mode === 'manual')
                                        <x-ui.button tamano="sm" variante="secundario" wire:click="marcarLeido({{ $r->id }})">{{ __('Ya lo leí') }}</x-ui.button>
                                    @endif
                                @endif
                                @if ($gestiona)
                                    <button type="button" wire:click="eliminar({{ $r->id }})" wire:confirm="{{ __('¿Mover este recurso a la papelera?') }}" class="rounded p-1 text-texto-suave hover:text-red-700" aria-label="{{ __('Eliminar recurso') }}"><x-ui.icon name="x-mark" class="size-4" /></button>
                                @endif
                            </li>
                        @empty
                            <li class="py-2 text-sm text-texto-suave">{{ __('Unidad sin materiales.') }}</li>
                        @endforelse
                    </ul>
                    @if ($gestiona)
                        <x-ui.button tamano="sm" variante="fantasma" icono="plus" class="mt-2" wire:click="nuevoRecurso({{ $u->id }})">{{ __('Agregar recurso') }}</x-ui.button>
                    @endif
                </x-ui.accordion.item>
            @endforeach
        </x-ui.accordion>
    @endif

    @if ($gestiona)
        <x-ui.modal nombre="nueva-unidad" :titulo="__('Nueva unidad')">
            <form wire:submit="crearUnidad" id="form-unidad"><x-ui.field :etiqueta="__('Título')" para="tituloUnidad" error="tituloUnidad" :ayuda="__('Por semana, cómputo o tema. Ej.: Unidad 5 · Recursividad')" requerido><x-ui.input id="tituloUnidad" wire:model="tituloUnidad" /></x-ui.field></form>
            <x-slot:pie>
                <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'nueva-unidad')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" form="form-unidad">{{ __('Crear unidad') }}</x-ui.button>
            </x-slot:pie>
        </x-ui.modal>

        <x-ui.modal nombre="nuevo-recurso" :titulo="__('Agregar recurso')" ancho="lg">
            <form wire:submit="agregarRecurso" id="form-recurso" class="flex flex-col gap-4">
                <x-ui.field :etiqueta="__('Tipo')" para="tipo" error="tipo">
                    <x-ui.select id="tipo" wire:model.live="tipo">@foreach (['file', 'page', 'link', 'video'] as $t)<option value="{{ $t }}">{{ __($tipos[$t]) }}</option>@endforeach</x-ui.select>
                </x-ui.field>
                <x-ui.field :etiqueta="__('Título')" para="tituloRecurso" error="tituloRecurso" requerido><x-ui.input id="tituloRecurso" wire:model="tituloRecurso" /></x-ui.field>
                <x-ui.field :etiqueta="__('Descripción')" para="descripcion" error="descripcion"><x-ui.textarea id="descripcion" wire:model="descripcion" rows="2" /></x-ui.field>
                @if ($tipo === 'file')
                    <x-ui.field :etiqueta="__('Archivo')" para="archivo" error="archivo" :ayuda="__('Máximo 50 MB.')" requerido><input id="archivo" type="file" wire:model="archivo" class="text-sm"></x-ui.field>
                    <x-ui.field :etiqueta="__('Si es PDF')" para="pdf"><x-ui.select id="pdf" wire:model="pdf"><option value="viewer">{{ __('Ver en la plataforma') }}</option><option value="download">{{ __('Solo descargar') }}</option></x-ui.select></x-ui.field>
                @elseif ($tipo === 'page')
                    <x-ui.field :etiqueta="__('Contenido')" para="texto" error="texto" :ayuda="__('Texto de la lectura. Se marca como completada al abrirla.')"><x-ui.textarea id="texto" wire:model="texto" rows="8" /></x-ui.field>
                @else
                    <x-ui.field :etiqueta="$tipo === 'video' ? __('Enlace del video (YouTube o Drive)') : __('Enlace')" para="url" error="url" requerido><x-ui.input id="url" type="url" wire:model="url" placeholder="https://" /></x-ui.field>
                @endif
            </form>
            <x-slot:pie>
                <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'nuevo-recurso')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" form="form-recurso">{{ __('Publicar') }}</x-ui.button>
            </x-slot:pie>
        </x-ui.modal>
    @endif
</div>
