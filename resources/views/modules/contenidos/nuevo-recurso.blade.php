{{-- Agregar un recurso a una unidad (RF11, RF12, maqueta 06). --}}
<div class="flex flex-col gap-5">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />

    <x-ui.formulario accion="agregar" :volver="route('secciones.contenidos', ['seccion' => $seccion])" :enviar="__('Publicar')">
        <x-ui.card :titulo="__('Agregar recurso')" :descripcion="__('Se publica en la unidad :u.', ['u' => $unidad->title])">
            <div class="flex flex-col gap-4">
                <x-ui.field :etiqueta="__('Tipo')" para="tipo" error="tipo">
                    <x-ui.select id="tipo" wire:model.live="tipo">@foreach (['file', 'page', 'link', 'video'] as $t)<option value="{{ $t }}">{{ __($tipos[$t]) }}</option>@endforeach</x-ui.select>
                </x-ui.field>

                <x-ui.field :etiqueta="__('Título')" para="tituloRecurso" error="tituloRecurso" requerido>
                    <x-ui.input id="tituloRecurso" wire:model="tituloRecurso" />
                </x-ui.field>

                <x-ui.field :etiqueta="__('Descripción')" para="descripcion" error="descripcion">
                    <x-ui.textarea id="descripcion" wire:model="descripcion" rows="2" />
                </x-ui.field>

                @if ($tipo === 'file')
                    <x-ui.field :etiqueta="__('Archivo')" para="archivo" error="archivo" :ayuda="__('Máximo 50 MB.')" requerido>
                        <input id="archivo" type="file" wire:model="archivo" class="text-sm">
                        <p wire:loading wire:target="archivo" class="mt-1 text-xs text-texto-suave">{{ __('Subiendo el archivo…') }}</p>
                    </x-ui.field>
                    <x-ui.field :etiqueta="__('Si es PDF')" para="pdf">
                        <x-ui.select id="pdf" wire:model="pdf"><option value="viewer">{{ __('Ver en la plataforma') }}</option><option value="download">{{ __('Solo descargar') }}</option></x-ui.select>
                    </x-ui.field>
                @elseif ($tipo === 'page')
                    <x-ui.field :etiqueta="__('Contenido')" para="texto" error="texto" :ayuda="__('Texto de la lectura. Se marca como completada al abrirla.')">
                        <x-ui.textarea id="texto" wire:model="texto" rows="12" />
                    </x-ui.field>
                @else
                    <x-ui.field :etiqueta="$tipo === 'video' ? __('Enlace del video (YouTube o Drive)') : __('Enlace')" para="url" error="url" requerido>
                        <x-ui.input id="url" type="url" wire:model="url" placeholder="https://" />
                    </x-ui.field>
                @endif
            </div>
        </x-ui.card>
    </x-ui.formulario>
</div>
