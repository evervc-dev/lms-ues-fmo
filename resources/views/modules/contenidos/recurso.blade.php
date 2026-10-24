{{-- Ver recurso (RF11, RF12). --}}
<div class="flex flex-col gap-5">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />

    <x-ui.card :titulo="$recurso->title" :descripcion="$recurso->unidad">
        <x-slot:acciones>
            @if ($esEstudiante && $recurso->completion_mode === 'manual')
                @if ($completado)<x-ui.badge color="verde">{{ __('Completado') }}</x-ui.badge>@else<x-ui.button tamano="sm" wire:click="marcarLeido">{{ __('Ya lo leí') }}</x-ui.button>@endif
            @endif
        </x-slot:acciones>

        @if ($recurso->description)<p class="mb-4 text-sm text-texto-suave">{{ $recurso->description }}</p>@endif

        @switch($recurso->resource_type)
            @case('video')
                @if ($video)
                    <div class="aspect-video overflow-hidden rounded-lg bg-black"><iframe src="{{ $video }}" title="{{ $recurso->title }}" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>
                @else
                    <x-ui.button :href="$recurso->url" :navegar="false" target="_blank" rel="noopener" icono="presentation-chart-line">{{ __('Abrir el video') }}</x-ui.button>
                @endif
                @break
            @case('page')
                {{-- Texto plano seguro: el HTML del docente se mostrará con formato cuando se apruebe un saneador (HTMLPurifier). --}}
                <div class="max-w-prose whitespace-pre-line text-sm leading-relaxed text-texto">{{ trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</h2>', '</h3>', '</li>'], "\n", (string) $recurso->html_content)))) }}</div>
                @break
            @case('link')
                <x-ui.button :href="$recurso->url" :navegar="false" target="_blank" rel="noopener" icono="arrow-up-tray">{{ __('Abrir el enlace') }}</x-ui.button>
                <p class="mt-2 break-all text-xs text-texto-suave">{{ $recurso->url }}</p>
                @break
            @default
                @php($esPdf = $recurso->file_path && \Illuminate\Support\Str::endsWith(mb_strtolower((string) $recurso->file_path), '.pdf'))
                @if ($recurso->file_path)
                    @php($archivoUrl = route('secciones.recurso.archivo', ['seccion' => $resumen['ulid'], 'recurso' => $recurso->ulid]))
                    @if ($esPdf && $recurso->pdf_mode === 'viewer')
                        {{-- Visor incrustado: el archivo se sirve en línea desde el disco privado (RF11). --}}
                        <div class="h-[70vh] overflow-hidden rounded-lg border border-borde bg-zinc-100">
                            <iframe src="{{ $archivoUrl }}" title="{{ $recurso->title }}" class="size-full" loading="lazy"></iframe>
                        </div>
                        <x-ui.button class="mt-3" variante="secundario" tamano="sm" :href="$archivoUrl" :navegar="false" icono="arrow-up-tray">{{ __('Abrir en una pestaña nueva') }}</x-ui.button>
                    @else
                        <x-ui.button :href="$archivoUrl" :navegar="false" icono="arrow-up-tray">{{ $esPdf ? __('Descargar el PDF') : __('Descargar') }}</x-ui.button>
                    @endif
                @endif

                @if ($gestiona && $recurso->resource_type === 'file')
                    <form wire:submit="cambiarModoPdf" class="mt-4 flex flex-wrap items-end gap-3 border-t border-borde pt-4">
                        <x-ui.field class="w-64" :etiqueta="__('Cómo se abre el PDF')" para="pdf" error="pdf" :ayuda="__('Puede cambiarlo cuando quiera.')">
                            <x-ui.select id="pdf" wire:model="pdf">@foreach ($modosPdf as $valor => $etiqueta)<option value="{{ $valor }}">{{ __($etiqueta) }}</option>@endforeach</x-ui.select>
                        </x-ui.field>
                        <x-ui.button type="submit" tamano="sm" variante="secundario">{{ __('Guardar') }}</x-ui.button>
                    </form>
                @endif
                @if ($archivos->isNotEmpty())
                    <ul class="mt-3 divide-y divide-borde text-sm">
                        @foreach ($archivos as $a)<li class="flex justify-between py-2"><span>{{ $a->name }}</span><span class="text-texto-suave">{{ number_format($a->bytes / 1024, 0) }} KB</span></li>@endforeach
                    </ul>
                    <p class="mt-2 text-xs text-texto-suave">{{ __('La descarga de la carpeta completa en .zip se habilita con RF11.') }}</p>
                @endif
        @endswitch
    </x-ui.card>
</div>
