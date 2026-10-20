{{-- Notificaciones (RF23). --}}
@php
    $iconos = ['grade.published' => 'chart-bar', 'deadline.upcoming' => 'clock', 'resource.published' => 'book-open', 'academic_alert.opened' => 'exclamation-triangle', 'grade_review.requested' => 'clipboard-document-check', 'grade_review.resolved' => 'check-circle', 'feedback.available' => 'clipboard-document-check', 'extension.granted' => 'clock'];
@endphp
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Notificaciones')" :subtitulo="trans_choice('{0} No tiene avisos sin leer.|{1} Tiene 1 aviso sin leer.|[2,*] Tiene :count avisos sin leer.', $pendientes)">
        <x-slot:acciones>
            <label class="flex items-center gap-2 text-sm text-texto"><input type="checkbox" wire:model.live="sinLeer" class="size-4 rounded border-borde text-marca-600 focus:ring-marca-600"> {{ __('Solo sin leer') }}</label>
            @if ($pendientes > 0)
                <x-ui.button variante="secundario" tamano="sm" wire:click="marcarTodas">{{ __('Marcar todas como leídas') }}</x-ui.button>
            @endif
        </x-slot:acciones>
    </x-ui.encabezado>

    <x-ui.card>
        @if ($avisos->isEmpty())
            <x-ui.empty-state icono="bell" :titulo="__('No hay avisos')">{{ __('Aquí aparecerán las notas publicadas, los vencimientos y los materiales nuevos.') }}</x-ui.empty-state>
        @else
            <ul class="divide-y divide-borde">
                @foreach ($avisos as $aviso)
                    <li wire:key="aviso-{{ $aviso->id }}" @class(['flex gap-3 py-3', 'opacity-70' => $aviso->read_at])>
                        <span @class(['mt-0.5 rounded-lg p-2', 'bg-marca-50 text-marca-600' => ! $aviso->read_at, 'bg-zinc-100 text-texto-suave' => $aviso->read_at])>
                            <x-ui.icon :name="$iconos[$aviso->event_code] ?? 'bell'" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p @class(['text-sm text-texto', 'font-semibold' => ! $aviso->read_at])>{{ $aviso->data['title'] ?? __('Aviso') }}</p>
                            @if (! empty($aviso->data['body']))
                                <p class="text-sm text-texto-suave">{{ $aviso->data['body'] }}</p>
                            @endif
                            <p class="mt-1 text-xs text-texto-suave">
                                {{ $aviso->created_at->diffForHumans() }}
                                @if (! empty($aviso->data['url']))
                                    · <a href="{{ $aviso->data['url'] }}" wire:navigate class="font-medium text-marca-700 hover:underline">{{ __('Ver') }}</a>
                                @endif
                            </p>
                        </div>
                        @unless ($aviso->read_at)
                            <x-ui.button tamano="sm" variante="fantasma" wire:click="marcarLeida('{{ $aviso->id }}')">{{ __('Marcar leída') }}</x-ui.button>
                        @endunless
                    </li>
                @endforeach
            </ul>
            {{ $avisos->links() }}
        @endif
    </x-ui.card>
</div>
