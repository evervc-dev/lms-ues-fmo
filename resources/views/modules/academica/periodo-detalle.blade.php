{{-- Detalle del período (RF06, RF34). --}}
@php
    $orden = array_keys($etapas);
    $actual = array_search($periodo->preparation_stage, $orden, true);
@endphp
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Período :nombre', ['nombre' => $periodo->name])"
        :subtitulo="\Illuminate\Support\Carbon::parse($periodo->start_date)->format('d/m/Y').' – '.\Illuminate\Support\Carbon::parse($periodo->end_date)->format('d/m/Y')">
        <div class="mt-2"><x-ui.badge :color="['active' => 'verde', 'planned' => 'azul', 'closed' => 'gris'][$periodo->status]">{{ __($estados[$periodo->status]) }}</x-ui.badge></div>
        <x-slot:acciones>
            <x-ui.exportar />
            @if ($periodo->status === 'planned' && $periodo->preparation_stage !== 'ready')
                <x-ui.button variante="secundario" wire:click="avanzar" wire:confirm="{{ __('¿Pasar el período a :etapa? La etapa no se devuelve desde aquí.', ['etapa' => __($etapas[$orden[$actual + 1]])]) }}">{{ __('Pasar a :etapa', ['etapa' => __($etapas[$orden[$actual + 1]])]) }}</x-ui.button>
            @endif
            @if ($periodo->status === 'planned' && $periodo->preparation_stage === 'ready')
                <x-ui.button wire:click="activar" wire:confirm="{{ __('El período quedará en curso. ¿Continuar?') }}">{{ __('Poner en curso') }}</x-ui.button>
            @endif
            @if ($periodo->status === 'active')
                <x-ui.button wire:click="cerrar" wire:confirm="{{ __('Se congelarán las notas finales y el período quedará cerrado. ¿Continuar?') }}">{{ __('Cerrar período') }}</x-ui.button>
            @endif
            @if ($periodo->status === 'closed')
                <x-ui.button variante="secundario" x-on:click="$dispatch('abrir-modal', 'reabrir-periodo')">{{ __('Reabrir período') }}</x-ui.button>
            @endif
        </x-slot:acciones>
    </x-ui.encabezado>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.stat :etiqueta="__('Secciones')" :valor="$secciones" icono="building-office" />
        <x-ui.stat :etiqueta="__('Matrículas activas')" :valor="number_format($matriculas)" icono="users" />
        <x-ui.stat :etiqueta="__('Cierres autorizados')" :valor="$cierres->where('secciones', '>', 0)->whereNotNull('authorized_at')->count().' / '.$cierres->where('secciones', '>', 0)->count()" icono="lock-closed" :tono="$todosAutorizados ? 'exito' : 'aviso'" />
    </div>

    @if ($periodo->status === 'planned')
        <x-ui.card :titulo="__('Preparación')">
            <ol class="grid gap-3 sm:grid-cols-4">
                @foreach ($etapas as $clave => $etiqueta)
                    @php($i = array_search($clave, $orden, true))
                    <li @class(['rounded-lg p-3 ring-1', 'bg-emerald-50 ring-emerald-200' => $i < $actual, 'bg-marca-50 ring-marca-200' => $i === $actual, 'ring-borde' => $i > $actual])>
                        <p class="text-xs font-semibold uppercase text-texto-suave">{{ __('Etapa :n', ['n' => $i + 1]) }}</p>
                        <p class="font-medium text-texto">{{ __($etiqueta) }}</p>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        <x-ui.card :titulo="__('Cómputos')" :descripcion="__('Pesos provisionales hasta el reglamento académico.')">
            <x-ui.table>
                <x-slot:cabecera><th>{{ __('Cómputo') }}</th><th>{{ __('Fechas') }}</th><th class="text-right">{{ __('Peso') }}</th></x-slot:cabecera>
                @foreach ($computos as $c)
                    <tr><td>{{ $c->name }}</td><td>{{ \Illuminate\Support\Carbon::parse($c->starts_on)->format('d/m') }} – {{ \Illuminate\Support\Carbon::parse($c->ends_on)->format('d/m/Y') }}</td><td class="text-right">{{ rtrim(rtrim(number_format((float) $c->weight_percent, 2, '.', ''), '0'), '.') }} %</td></tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <x-ui.card :titulo="__('Cierres departamentales')" :descripcion="__('El período solo se cierra cuando todos los departamentos autorizaron (RF34).')">
            <ul class="divide-y divide-borde text-sm">
                @foreach ($cierres as $c)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span><span class="font-medium">{{ $c->code }}</span> · {{ $c->name }}</span>
                        @if ($c->secciones === 0)
                            <x-ui.badge color="gris">{{ __('Sin secciones') }}</x-ui.badge>
                        @elseif ($c->authorized_at)
                            <x-ui.badge color="verde">{{ __('Autorizado por :quien', ['quien' => $c->autorizo]) }}</x-ui.badge>
                        @else
                            <x-ui.badge color="ambar">{{ __('Pendiente') }}</x-ui.badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>

    {{-- Calendario de evaluaciones y Google Calendar (RF06, CP-RF06-04). --}}
    <x-ui.card :titulo="__('Calendario de evaluaciones')" :descripcion="__('Al sincronizar, cada fecha llega como evento al Google Calendar de los docentes y estudiantes del período. El evento queda en su calendario.')">
        @if ($periodo->status !== 'closed')
            <x-slot:acciones>
                <x-ui.button variante="secundario" icono="plus" x-on:click="$dispatch('abrir-modal', 'agregar-fecha')">{{ __('Agregar fecha') }}</x-ui.button>
                @if ($calendarHabilitado && $calendarConectado)
                    <x-ui.button icono="calendar" wire:click="sincronizarCalendario" :disabled="$fechas->isEmpty()"
                        wire:confirm="{{ __('Se enviará cada fecha a Google Calendar y Google avisará por correo a los docentes y estudiantes del período. ¿Continuar?') }}">{{ __('Sincronizar con Google Calendar') }}</x-ui.button>
                @endif
            </x-slot:acciones>
        @endif
        @if ($periodo->status !== 'closed' && $calendarHabilitado && ! $calendarConectado)
            <x-ui.alert tipo="info" class="mb-4">
                {{ __('Para sincronizar, conecte primero su Google Calendar.') }}
                <a href="{{ route('perfil.google-calendar') }}" class="font-medium underline">{{ __('Ir a Mi perfil › Google Calendar') }}</a>
            </x-ui.alert>
        @endif
        <x-ui.table :vacio="__('Aún no hay fechas en el calendario de evaluaciones.')">
            <x-slot:cabecera><th>{{ __('Evento') }}</th><th>{{ __('Fecha') }}</th><th>{{ __('Google Calendar') }}</th>@if ($periodo->status !== 'closed')<th class="text-right">{{ __('Acciones') }}</th>@endif</x-slot:cabecera>
            @foreach ($fechas as $f)
                <tr wire:key="fecha-{{ $f->id }}">
                    <td>{{ $f->title }}</td>
                    <td class="whitespace-nowrap">
                        {{ \Illuminate\Support\Carbon::parse($f->starts_at)->timezone(config('app.timezone'))->format($f->ends_at ? 'd/m/Y H:i' : 'd/m/Y') }}
                        @if ($f->ends_at) – {{ \Illuminate\Support\Carbon::parse($f->ends_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }} @else <span class="text-texto-suave">· {{ __('todo el día') }}</span> @endif
                    </td>
                    <td>
                        @switch($f->sync_status)
                            @case('synced') <x-ui.badge color="verde">{{ __('Sincronizada') }}</x-ui.badge> @break
                            @case('pending') <x-ui.badge color="azul">{{ __('Enviando…') }}</x-ui.badge> @break
                            @case('failed') <x-ui.badge color="rojo" :title="$f->last_error">{{ __('Falló') }}</x-ui.badge>
                                @if ($f->last_error)<p class="mt-1 max-w-xs text-xs text-red-700">{{ \Illuminate\Support\Str::limit($f->last_error, 120) }}</p>@endif
                                @break
                            @default <x-ui.badge color="gris">{{ __('Sin sincronizar') }}</x-ui.badge>
                        @endswitch
                    </td>
                    @if ($periodo->status !== 'closed')
                        <td class="text-right"><x-ui.button tamano="sm" variante="peligro" wire:click="eliminarFecha({{ $f->id }})"
                            wire:confirm="{{ __('¿Eliminar esta fecha? Si estaba en Google Calendar, se borrará el evento y se avisará a los invitados.') }}">{{ __('Eliminar') }}</x-ui.button></td>
                    @endif
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <x-ui.modal nombre="agregar-fecha" :titulo="__('Agregar fecha al calendario de evaluaciones')">
        <form wire:submit="agregarFecha" id="form-agregar-fecha" class="flex flex-col gap-4">
            <x-ui.field :etiqueta="__('Evento')" para="fecha-titulo" error="tituloFecha" requerido><x-ui.input id="fecha-titulo" wire:model="tituloFecha" maxlength="255" :placeholder="__('Primer parcial')" /></x-ui.field>
            <x-ui.field :etiqueta="__('Inicio')" para="fecha-inicio" error="inicioFecha" requerido><x-ui.input id="fecha-inicio" type="datetime-local" wire:model="inicioFecha" /></x-ui.field>
            <x-ui.field :etiqueta="__('Fin')" para="fecha-fin" error="finFecha" :ayuda="__('Déjelo vacío para un evento de todo el día.')"><x-ui.input id="fecha-fin" type="datetime-local" wire:model="finFecha" /></x-ui.field>
        </form>
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'agregar-fecha')">{{ __('Cancelar') }}</x-ui.button>
            <x-ui.button type="submit" form="form-agregar-fecha">{{ __('Agregar') }}</x-ui.button>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.modal nombre="reabrir-periodo" :titulo="__('Reabrir período')">
        <form wire:submit="reabrir" id="form-reabrir" class="flex flex-col gap-4">
            <x-ui.field :etiqueta="__('Motivo de la reapertura')" para="motivoReapertura" error="motivo" requerido><x-ui.textarea id="motivoReapertura" wire:model="motivo" /></x-ui.field>
            <p class="text-xs text-texto-suave">{{ __('El período volverá a estar en curso y se avisará a los Coordinadores. Las autorizaciones de cierre se conservan; al cerrarlo de nuevo se recalculan las notas finales.') }}</p>
        </form>
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'reabrir-periodo')">{{ __('Cancelar') }}</x-ui.button>
            <x-ui.button type="submit" form="form-reabrir">{{ __('Reabrir período') }}</x-ui.button>
        </x-slot:pie>
    </x-ui.modal>
</div>
