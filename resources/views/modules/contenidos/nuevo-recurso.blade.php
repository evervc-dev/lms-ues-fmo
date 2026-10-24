{{-- Agregar un recurso a una unidad (RF11, RF12, maqueta 06). Formulario por pasos. --}}
<div class="flex flex-col gap-5">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />

    <x-ui.formulario accion="agregar" :volver="route('secciones.contenidos', ['seccion' => $seccion])" :enviar="__('Publicar')" :pasos="$this->pasos()" :paso="$paso">
        <x-ui.formulario.paso :numero="1">
            <x-ui.card :titulo="__('Qué es')" :descripcion="__('Se publicará en la unidad :u.', ['u' => $unidad->title])">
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
                </div>
            </x-ui.card>
        </x-ui.formulario.paso>

        <x-ui.formulario.paso :numero="2">
            <x-ui.card :titulo="__('Contenido')" :descripcion="__('Recurso de tipo :t.', ['t' => __($tipos[$tipo])])">
                <div class="flex flex-col gap-4">
                    @if ($tipo === 'file')
                        <x-ui.field :etiqueta="__('Archivo')" para="archivo" error="archivo" :ayuda="__('Admite :tipos. Máximo :mb MB.', ['tipos' => implode(', ', $extensiones), 'mb' => $maximoMb])" requerido>
                            {{-- Arrastrar y soltar con wire:drop: los archivos soltados entran por la misma subida temporal que el input. --}}
                            <div wire:drop.file="$upload('archivo')"
                                class="flex flex-col items-center gap-2 rounded-lg border-2 border-dashed border-borde bg-zinc-50 px-4 py-6 text-center data-dragging:border-marca-600 data-dragging:bg-marca-50">
                                <x-ui.icon name="arrow-up-tray" class="size-6 text-texto-suave" />
                                <p class="text-sm text-texto-suave">{{ __('Arrastre el archivo aquí o elíjalo desde su equipo.') }}</p>
                                <input id="archivo" type="file" wire:model="archivo" accept="{{ $accept }}" class="text-sm">
                                <p wire:loading wire:target="archivo" class="text-xs text-texto-suave">{{ __('Subiendo el archivo…') }}</p>
                                @if ($archivo)
                                    <p class="text-xs font-medium text-texto">{{ __('Archivo elegido: :nombre', ['nombre' => $archivo->getClientOriginalName()]) }}</p>
                                @endif
                            </div>
                        </x-ui.field>
                        <x-ui.field :etiqueta="__('Si es PDF')" para="pdf" :ayuda="__('Después puede cambiarlo desde el recurso.')">
                            <x-ui.select id="pdf" wire:model="pdf">@foreach ($modosPdf as $valor => $etiqueta)<option value="{{ $valor }}">{{ __($etiqueta) }}</option>@endforeach</x-ui.select>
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
        </x-ui.formulario.paso>

        <x-ui.formulario.paso :numero="3">
            <x-ui.card :titulo="__('Revisar y publicar')" :descripcion="__('Si algo no está bien, vuelva al paso correspondiente desde el indicador de arriba.')">
                <dl class="flex flex-col gap-4 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-texto-suave">{{ __('Recurso') }}</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-2 text-texto">
                            <x-ui.badge color="marca">{{ __($tipos[$tipo]) }}</x-ui.badge>
                            {{ $tituloRecurso }}
                        </dd>
                    </div>

                    @if ($descripcion)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-texto-suave">{{ __('Descripción') }}</dt>
                            <dd class="mt-1 whitespace-pre-line text-texto">{{ $descripcion }}</dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-texto-suave">{{ __('Contenido') }}</dt>
                        <dd class="mt-1 break-words text-texto">
                            @switch($tipo)
                                @case('file') {{ $archivo?->getClientOriginalName() ?? __('sin archivo') }} @break
                                @case('page') {{ \Illuminate\Support\Str::limit($texto, 160) ?: '—' }} @break
                                @default {{ $url ?: '—' }}
                            @endswitch
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-texto-suave">{{ __('Unidad') }}</dt>
                        <dd class="mt-1 text-texto">{{ $unidad->title }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </x-ui.formulario.paso>
    </x-ui.formulario>
</div>
