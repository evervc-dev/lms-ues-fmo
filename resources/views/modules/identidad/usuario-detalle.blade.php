{{-- Detalle de usuario (RF04). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="$usuario->fullName()" :subtitulo="$usuario->institutional_email">
        <div class="mt-2 flex flex-wrap gap-1">
            @foreach ($usuario->roles as $rol)
                <x-ui.badge color="marca">{{ __('roles.'.$rol->name) }}</x-ui.badge>
            @endforeach
            <x-ui.badge :color="$usuario->is_active ? 'verde' : 'gris'">{{ $usuario->is_active ? __('Activo') : __('Inactivo') }}</x-ui.badge>
        </div>
    </x-ui.encabezado>

    <div class="grid gap-5 lg:grid-cols-2">
        <x-ui.card :titulo="__('Asignaciones vigentes')">
            <dl class="flex flex-col gap-3 text-sm">
                @if ($estudiante)
                    <div><dt class="text-texto-suave">{{ __('Estudiante') }}</dt><dd>{{ $estudiante->carrera }} · {{ $estudiante->plan }} · {{ __('ciclo :ciclo', ['ciclo' => $estudiante->ciclo]) }} · {{ __('carné :carne', ['carne' => $estudiante->carne]) }}</dd></div>
                @endif
                @if ($coordina)
                    <div><dt class="text-texto-suave">{{ __('Coordina') }}</dt><dd>{{ implode(', ', $coordina) }}</dd></div>
                @endif
                @if ($dirige)
                    <div><dt class="text-texto-suave">{{ __('Dirige') }}</dt><dd>{{ implode(', ', $dirige) }}</dd></div>
                @endif
                @if ($secciones->isNotEmpty())
                    <div>
                        <dt class="text-texto-suave">{{ __('Secciones del período') }}</dt>
                        <dd class="mt-1 flex flex-wrap gap-1">
                            @foreach ($secciones as $s)
                                <x-ui.badge>{{ $s->code }} · {{ $s->grupo }}{{ $s->is_responsible ? '' : ' ('.__('co-docente').')' }}</x-ui.badge>
                            @endforeach
                        </dd>
                    </div>
                @endif
                @if (! $estudiante && ! $coordina && ! $dirige && $secciones->isEmpty())
                    <p class="text-texto-suave">{{ __('Sin asignaciones vigentes.') }}</p>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card :titulo="__('Cuenta')">
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-texto-suave">{{ __('Último acceso') }}</dt><dd>{{ $usuario->last_login_at?->timezone('America/El_Salvador')->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-texto-suave">{{ __('Creada') }}</dt><dd>{{ $usuario->created_at?->timezone('America/El_Salvador')->format('d/m/Y') }}</dd></div>
                <div><dt class="text-texto-suave">{{ __('Teléfono de asistencia') }}</dt><dd>{{ $dispositivo ? __('Registrado el :fecha', ['fecha' => \Illuminate\Support\Carbon::parse($dispositivo->created_at)->format('d/m/Y')]) : '—' }}</dd></div>
                <div><dt class="text-texto-suave">{{ __('Desactivada') }}</dt><dd>{{ $usuario->deactivated_at?->format('d/m/Y') ?? '—' }}</dd></div>
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card :titulo="__('Últimos accesos')">
        <x-ui.table :vacio="__('Sin accesos registrados.')">
            <x-slot:cabecera><th>{{ __('Fecha') }}</th><th>{{ __('IP') }}</th><th>{{ __('Resultado') }}</th></x-slot:cabecera>
            @foreach ($accesos as $acceso)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($acceso->occurred_at)->timezone('America/El_Salvador')->format('d/m/Y H:i') }}</td>
                    <td class="font-mono text-xs">{{ $acceso->ip_address }}</td>
                    <td><x-ui.badge :color="$acceso->result === 'success' ? 'verde' : 'rojo'">{{ $acceso->result === 'success' ? __('Correcto') : __('Rechazado') }}</x-ui.badge></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</div>
