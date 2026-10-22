{{-- Vista de sección › Revisiones (RF35). --}}
@php
    $fecha = fn ($f) => \Illuminate\Support\Carbon::parse($f)->timezone('America/El_Salvador')->format('d/m/Y H:i');
    $num = fn ($n) => $n === null ? '—' : rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $colores = ['pending' => 'ambar', 'resolved_changed' => 'verde', 'resolved_unchanged' => 'gris'];
@endphp
<div class="flex flex-col gap-5 lg:h-full">
    <x-seccion.encabezado :resumen="$resumen" :pestanas="$pestanas" />

    <x-ui.card ajustar :titulo="__('Solicitudes de revisión')" :descripcion="__('Los estudiantes pueden pedir revisión durante :d días desde que se publica la nota y antes de publicar el acta.', ['d' => \App\Modules\Calificaciones\Services\RevisionService::plazoDias()])">
        <x-slot:acciones>
            <x-ui.select wire:model.live="estado" :aria-label="__('Estado')">
                @foreach ($estados as $valor => $etiqueta)<option value="{{ $valor }}">{{ __($etiqueta) }}</option>@endforeach
                <option value="">{{ __('Todas') }}</option>
            </x-ui.select>
        </x-slot:acciones>
        <x-ui.table ajustar :vacio="__('No hay solicitudes con ese estado.')">
            <x-slot:cabecera><th>{{ __('Estudiante') }}</th><th>{{ __('Actividad') }}</th><th>{{ __('Ítems') }}</th><th>{{ __('Nota') }}</th><th>{{ __('Estado') }}</th><th class="text-right">{{ __('Acciones') }}</th></x-slot:cabecera>
            @foreach ($solicitudes as $s)
                <tr wire:key="sol-{{ $s->ulid }}">
                    <td>{{ $s->first_name }} {{ $s->last_name }}<p class="text-xs text-texto-suave">{{ $fecha($s->requested_at) }}</p></td>
                    <td>{{ $s->title }}<p class="text-xs text-texto-suave">{{ $s->assessment_type === 'quiz' ? __('Cuestionario') : __('Tarea') }}</p></td>
                    <td>{{ $s->total_items }}</td>
                    <td>{{ $num($s->score_before) }}@if ($s->score_after !== null) → {{ $num($s->score_after) }}@endif</td>
                    <td><x-ui.badge :color="$colores[$s->status]">{{ __($estados[$s->status]) }}</x-ui.badge></td>
                    <td class="text-right"><x-ui.button tamano="sm" :variante="$s->status === 'pending' ? 'primario' : 'secundario'" wire:click="abrir('{{ $s->ulid }}')">{{ $s->status === 'pending' ? __('Revisar') : __('Ver') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <x-ui.modal nombre="resolver-revision" :titulo="__('Solicitud de revisión')" ancho="lg">
        @if ($detalle)
            @php($s = $detalle['solicitud'])
            <form wire:submit="resolver" id="form-resolver-revision" class="flex flex-col gap-4 text-sm">
                @error('solicitud')<x-ui.alert tipo="error">{{ $message }}</x-ui.alert>@enderror
                <div>
                    <p class="font-medium">{{ $s->first_name }} {{ $s->last_name }} · {{ $s->title }}</p>
                    <p class="text-texto-suave">{{ __('Nota actual: :n', ['n' => $num($s->score_before)]) }}</p>
                    <p class="mt-2 whitespace-pre-line rounded-md bg-zinc-50 p-2">{{ $s->reason }}</p>
                </div>
                @foreach ($detalle['items'] as $item)
                    <div class="flex flex-col gap-2 rounded-lg p-3 ring-1 ring-borde" wire:key="res-{{ $item->id }}">
                        <p class="font-medium">{{ $item->etiqueta }} <span class="font-normal text-texto-suave">· {{ __('actual: :p', ['p' => $num($item->points_before)]) }}</span></p>
                        @if ($item->tipo === 'pregunta')
                            <p class="text-texto">{{ $item->statement }}</p>
                            <p><span class="text-texto-suave">{{ __('Respondió:') }}</span> {{ $item->respuestaEstudiante ?? '—' }}</p>
                            @if ($item->correcta)<p><span class="text-texto-suave">{{ __('Correcta:') }}</span> {{ $item->correcta }}</p>@endif
                        @endif
                        <p class="rounded-md bg-amber-50 p-2"><span class="text-texto-suave">{{ __('Estudiante:') }}</span> {{ $item->student_comment }}</p>

                        @if ($detalle['puedeResolver'])
                            <label class="flex items-center gap-2"><input type="checkbox" id="ajustar-{{ $item->id }}" wire:model.live="decisiones.{{ $item->id }}.cambiar" class="size-4 rounded border-borde text-marca-600 focus:ring-marca-600"> {{ __('Ajustar') }}</label>
                            @if ($decisiones[$item->id]['cambiar'] ?? false)
                                <x-ui.field :etiqueta="match ($item->tipo) { 'pregunta' => __('Puntos de la pregunta (0 a 1)'), 'criterio' => __('Nivel'), default => __('Nota (0 a 10)') }" :para="'valor-'.$item->id" :error="'decisiones.'.$item->id.'.valor'" requerido>
                                    @if ($item->tipo === 'criterio')
                                        <x-ui.select :id="'valor-'.$item->id" wire:model="decisiones.{{ $item->id }}.valor"><option value="">{{ __('Elija nivel…') }}</option>@foreach ($item->niveles as $n)<option value="{{ $n->id }}">{{ $n->name }} · {{ $num($n->points) }}</option>@endforeach</x-ui.select>
                                    @else
                                        <x-ui.input :id="'valor-'.$item->id" type="number" step="0.01" min="0" :max="$item->tipo === 'pregunta' ? 1 : 10" wire:model="decisiones.{{ $item->id }}.valor" />
                                    @endif
                                </x-ui.field>
                            @endif
                            <x-ui.field :etiqueta="__('Respuesta al estudiante')" :para="'resp-'.$item->id" :error="'decisiones.'.$item->id.'.respuesta'" requerido>
                                <x-ui.textarea :id="'resp-'.$item->id" wire:model="decisiones.{{ $item->id }}.respuesta" rows="2" />
                            </x-ui.field>
                        @elseif ($item->decision)
                            <p><x-ui.badge :color="$item->decision === 'changed' ? 'verde' : 'gris'">{{ $item->decision === 'changed' ? __('Ajustado: :a → :b', ['a' => $num($item->points_before), 'b' => $num($item->points_after)]) : __('Se mantiene') }}</x-ui.badge> {{ $item->teacher_response }}</p>
                        @endif
                    </div>
                @endforeach
                @if ($detalle['puedeResolver'])
                    <x-ui.field :etiqueta="__('Comentario general (opcional)')" para="respuesta" error="respuesta">
                        <x-ui.textarea id="respuesta" wire:model="respuesta" rows="2" />
                    </x-ui.field>
                @elseif ($s->status === 'pending')
                    <x-ui.alert tipo="info">{{ __('Solo el docente de la sección resuelve, y antes de publicar el acta.') }}</x-ui.alert>
                @endif
            </form>
        @endif
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'resolver-revision')">{{ __('Cerrar') }}</x-ui.button>
            @if ($detalle && $detalle['puedeResolver'])
                <x-ui.button type="submit" form="form-resolver-revision">{{ __('Resolver') }}</x-ui.button>
            @endif
        </x-slot:pie>
    </x-ui.modal>
</div>
