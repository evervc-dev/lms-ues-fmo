{{-- Detalle de usuario (RF04). --}}
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center gap-4">
        <x-ui.avatar :iniciales="$usuario->iniciales()" :foto="$usuario->avatar_url" tamano="lg" />
        <x-ui.encabezado :titulo="$usuario->fullName()" :subtitulo="$usuario->institutional_email" class="flex-1">
            <div class="mt-2 flex flex-wrap gap-1">
                @foreach ($usuario->roles as $rol)
                    <x-ui.badge color="marca">{{ __('roles.'.$rol->name) }}</x-ui.badge>
                @endforeach
                <x-ui.badge :color="$usuario->is_active ? 'verde' : 'gris'">{{ $usuario->is_active ? __('Activo') : __('Inactivo') }}</x-ui.badge>
                @if ($esEmergencia)
                    <x-ui.badge color="rojo">{{ __('Cuenta de emergencia') }}</x-ui.badge>
                @endif
                @if ($creaDocentes)
                    <x-ui.badge color="ambar">{{ __('Puede crear docentes') }}</x-ui.badge>
                @endif
            </div>
            @if ($editaDatos || $cambiaRoles || $concedeCrearDocente)
                <x-slot:acciones>
                    @if ($concedeCrearDocente)
                        <x-ui.button variante="secundario" icono="academic-cap" wire:click="permitirCrearDocentes({{ $creaDocentes ? 'false' : 'true' }})">
                            {{ $creaDocentes ? __('Retirar «crear docentes»') : __('Permitir crear docentes') }}
                        </x-ui.button>
                    @endif
                    @if ($editaDatos)
                        <x-ui.button variante="secundario" icono="user-circle" wire:click="editarDatos">{{ __('Editar datos') }}</x-ui.button>
                    @endif
                    @if ($cambiaRoles && ! ($esEmergencia || $esPropio))
                        <x-ui.button icono="shield-check" wire:click="editarRoles">{{ __('Roles y asignaciones') }}</x-ui.button>
                    @endif
                </x-slot:acciones>
            @endif
        </x-ui.encabezado>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <x-ui.card :titulo="__('Asignaciones vigentes')">
            <dl class="flex flex-col gap-3 text-sm">
                @if ($estudiante)
                    <div><dt class="text-texto-suave">{{ __('Estudiante') }}</dt><dd>{{ $estudiante->carrera }} · {{ $estudiante->plan }} · {{ __('ciclo :ciclo', ['ciclo' => $estudiante->ciclo]) }} · {{ __('carné :carne', ['carne' => $estudiante->carne]) }}</dd></div>
                @endif
                @if ($docenteEn && in_array('docente', $rolesActuales, true))
                    <div><dt class="text-texto-suave">{{ __('Docente del departamento') }}</dt><dd>{{ $docenteEn }}</dd></div>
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
                @if (! $estudiante && ! ($docenteEn && in_array('docente', $rolesActuales, true)) && ! $coordina && ! $dirige && $secciones->isEmpty())
                    <p class="text-texto-suave">{{ __('Sin asignaciones vigentes.') }}</p>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card :titulo="__('Cuenta')">
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-texto-suave">{{ __('Último acceso') }}</dt><dd>{{ $usuario->last_login_at?->timezone('America/El_Salvador')->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-texto-suave">{{ __('Creada') }}</dt><dd>{{ $usuario->created_at?->timezone('America/El_Salvador')->format('d/m/Y') }}</dd></div>
                @if ($verAccesos)
                    <div><dt class="text-texto-suave">{{ __('Teléfono de asistencia') }}</dt><dd>{{ $dispositivo ? __('Registrado el :fecha', ['fecha' => \Illuminate\Support\Carbon::parse($dispositivo->created_at)->format('d/m/Y')]) : '—' }}</dd></div>
                @endif
                <div><dt class="text-texto-suave">{{ __('Desactivada') }}</dt><dd>{{ $usuario->deactivated_at?->format('d/m/Y') ?? '—' }}</dd></div>
            </dl>
        </x-ui.card>
    </div>

    @if ($verAccesos)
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
    @endif

    @if ($editaDatos)
        <x-ui.modal nombre="editar-datos" :titulo="__('Editar datos')">
            <form wire:submit="guardarDatos" id="form-editar-datos" class="flex flex-col gap-4">
                <x-ui.field :etiqueta="__('Correo institucional')" para="correo-fijo" :ayuda="__('El correo institucional no se puede modificar.')">
                    <x-ui.input id="correo-fijo" :value="$usuario->institutional_email" disabled />
                </x-ui.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field :etiqueta="__('Nombres')" para="nombres" error="nombres" requerido><x-ui.input id="nombres" wire:model="nombres" maxlength="80" /></x-ui.field>
                    <x-ui.field :etiqueta="__('Apellidos')" para="apellidos" error="apellidos" requerido><x-ui.input id="apellidos" wire:model="apellidos" maxlength="80" /></x-ui.field>
                </div>
            </form>
            <x-slot:pie>
                <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'editar-datos')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" form="form-editar-datos">{{ __('Guardar') }}</x-ui.button>
            </x-slot:pie>
        </x-ui.modal>
    @endif

    @if ($cambiaRoles && ! ($esEmergencia || $esPropio))
            <x-ui.modal nombre="editar-roles" :titulo="__('Roles y asignaciones')" ancho="lg">
                <form wire:submit="guardarRoles" id="form-editar-roles" class="flex flex-col gap-4">
                    <fieldset>
                        <legend class="text-sm font-medium text-zinc-800">{{ __('Roles') }}</legend>
                        <p class="mt-1 text-xs text-texto-suave">{{ __('Los roles con ámbito requieren su asignación. Al quitar Coordinador o Jefe se cierra su vigencia; los perfiles docente y de estudiante se conservan como historial.') }}</p>
                        @if (count($rolesAsignables) < count($rolesDisponibles))
                            <p class="mt-1 text-xs text-texto-suave">{{ __('Solo puede cambiar los roles que tiene habilitados; los demás se muestran sin edición.') }}</p>
                        @endif
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach ($rolesDisponibles as $opcion)
                                <label class="flex items-center gap-2 text-sm" wire:key="rol-{{ $opcion }}">
                                    <input type="checkbox" value="{{ $opcion }}" wire:model.live="roles" @disabled(! in_array($opcion, $rolesAsignables, true)) class="size-4 rounded border-borde text-marca-600 focus:ring-marca-600 disabled:opacity-50">
                                    {{ __('roles.'.$opcion) }}
                                </label>
                            @endforeach
                        </div>
                        @error('roles')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    @foreach (['coordinador', 'jefe_departamento', 'docente', 'estudiante'] as $rolAsignacion)
                        @if (in_array($rolAsignacion, $roles, true) && in_array($rolAsignacion, $rolesAsignables, true))
                            <div class="flex flex-col gap-3 rounded-lg border border-borde p-3" wire:key="asignacion-{{ $rolAsignacion }}">
                                <p class="text-sm font-medium text-texto">{{ __('roles.'.$rolAsignacion) }}</p>
                                @include('modules.identidad.partials.asignacion', ['rolAsignacion' => $rolAsignacion, 'opciones' => $this->opciones, 'prefijoError' => 'asignaciones.'.$rolAsignacion])
                            </div>
                        @endif
                    @endforeach
                </form>
                <x-slot:pie>
                    <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'editar-roles')">{{ __('Cancelar') }}</x-ui.button>
                    <x-ui.button type="submit" form="form-editar-roles">{{ __('Guardar') }}</x-ui.button>
                </x-slot:pie>
            </x-ui.modal>
    @endif
</div>
