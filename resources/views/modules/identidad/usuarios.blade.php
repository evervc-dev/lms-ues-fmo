{{-- Usuarios (RF04, maqueta 29). --}}
<div class="flex flex-col gap-5 lg:h-full">
    <x-ui.encabezado :titulo="__('Usuarios')" :subtitulo="__('Cuentas institucionales @ues.edu.sv. Las cuentas se desactivan, nunca se eliminan.')">
        @if ($importa || $puedeCrear)
            <x-slot:acciones>
                @if ($importa)
                    <x-ui.button variante="secundario" icono="arrow-up-tray" :href="route('usuarios.importar')">{{ __('Importar Excel') }}</x-ui.button>
                @endif
                @if ($puedeCrear)
                    <x-ui.button icono="plus" x-on:click="$dispatch('abrir-modal', 'nuevo-usuario')">{{ __('Nuevo usuario') }}</x-ui.button>
                @endif
            </x-slot:acciones>
        @endif
    </x-ui.encabezado>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat :etiqueta="__('Cuentas')" :valor="number_format($resumen['total'])" icono="users"
            :detalle="__(':n sin rol', ['n' => $resumen['sinRol']])" />
        <x-ui.stat :etiqueta="__('Activas')" :valor="number_format($resumen['activos'])" icono="check-circle" tono="exito"
            :detalle="__(':n inactivas', ['n' => $resumen['total'] - $resumen['activos']])" />
        <x-ui.stat :etiqueta="__('Estudiantes')" :valor="number_format($resumen['porRol']['estudiante'] ?? 0)" icono="academic-cap" />
        <x-ui.stat :etiqueta="__('Docentes')" :valor="number_format($resumen['porRol']['docente'] ?? 0)" icono="book-open" />
    </div>

    <x-ui.card ajustar>
        <div class="mb-4 grid gap-3 md:grid-cols-[1fr_auto_auto]">
            <x-ui.search wire:model.live.debounce.300ms="buscar" :placeholder="__('Buscar por nombre o correo…')" />
            <x-ui.select wire:model.live="rol" :aria-label="__('Rol')">
                <option value="">{{ __('Todos los roles') }}</option>
                @foreach (['administrador', 'jefe_departamento', 'coordinador', 'docente', 'estudiante', 'soporte_tecnico'] as $opcion)
                    <option value="{{ $opcion }}">{{ __('roles.'.$opcion) }}</option>
                @endforeach
                <option value="{{ \App\Modules\Identidad\Services\UsuarioService::SIN_ROL }}">{{ __('Sin rol') }}</option>
            </x-ui.select>
            <x-ui.select wire:model.live="estado" :aria-label="__('Estado')">
                <option value="">{{ __('Todos los estados') }}</option>
                <option value="activos">{{ __('Activos') }}</option>
                <option value="inactivos">{{ __('Inactivos') }}</option>
            </x-ui.select>
        </div>

        <x-ui.table ajustar :vacio="__('No hay usuarios con esos filtros.')">
            <x-slot:cabecera>
                <th>{{ __('Usuario') }}</th><th>{{ __('Roles') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Último acceso') }}</th><th class="text-right">{{ __('Acciones') }}</th>
            </x-slot:cabecera>
            @foreach ($this->usuarios as $usuario)
                <tr wire:key="usuario-{{ $usuario->id }}">
                    <td>
                        <div class="flex items-center gap-3">
                            <x-ui.avatar :iniciales="$usuario->iniciales()" :foto="$usuario->avatar_url" tamano="sm" />
                            <div>
                                <a href="{{ route('usuarios.show', $usuario->id) }}" wire:navigate class="font-medium text-texto hover:text-marca-700 hover:underline">{{ $usuario->fullName() }}</a>
                                <p class="text-xs text-texto-suave">{{ $usuario->institutional_email }}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            @foreach ($usuario->roles as $rolUsuario)
                                <x-ui.badge color="marca">{{ __('roles.'.$rolUsuario->name) }}</x-ui.badge>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        <x-ui.badge :color="$usuario->is_active ? 'verde' : 'gris'">{{ $usuario->is_active ? __('Activo') : __('Inactivo') }}</x-ui.badge>
                    </td>
                    <td class="text-texto-suave">{{ $usuario->last_login_at?->timezone('America/El_Salvador')->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="text-right">
                        @if ($controlTotal && $usuario->id !== auth()->id())
                            @if ($usuario->is_active)
                                <x-ui.button tamano="sm" variante="peligro" wire:click="confirmarDesactivar({{ $usuario->id }})">{{ __('Desactivar') }}</x-ui.button>
                            @else
                                <x-ui.button tamano="sm" variante="secundario" wire:click="reactivar({{ $usuario->id }})">{{ __('Reactivar') }}</x-ui.button>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        {{ $this->usuarios->links() }}
    </x-ui.card>

    @if ($puedeCrear)
        <x-ui.modal nombre="nuevo-usuario" :titulo="__('Nuevo usuario')">
            <form wire:submit="crear" id="form-nuevo-usuario" class="flex flex-col gap-4">
                <x-ui.field :etiqueta="__('Correo institucional')" para="correo" error="correo" :ayuda="__('Debe terminar en @ues.edu.sv.')" requerido>
                    <x-ui.input id="correo" type="email" wire:model="correo" placeholder="gs21004@ues.edu.sv" />
                </x-ui.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field :etiqueta="__('Nombres')" para="nombres" error="nombres" requerido><x-ui.input id="nombres" wire:model="nombres" /></x-ui.field>
                    <x-ui.field :etiqueta="__('Apellidos')" para="apellidos" error="apellidos" requerido><x-ui.input id="apellidos" wire:model="apellidos" /></x-ui.field>
                </div>
                <x-ui.field :etiqueta="__('Rol')" para="rolNuevo" error="rolNuevo" requerido>
                    <x-ui.select id="rolNuevo" wire:model.live="rolNuevo">
                        @foreach (array_values(array_intersect(['estudiante', 'docente', 'coordinador', 'jefe_departamento', 'soporte_tecnico', 'administrador'], $rolesCreables)) as $opcion)
                            <option value="{{ $opcion }}">{{ __('roles.'.$opcion) }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                @include('modules.identidad.partials.asignacion', ['rolAsignacion' => $rolNuevo, 'carneFijo' => false, 'opciones' => $this->opciones, 'prefijoError' => 'asignacion'])
            </form>
            <x-slot:pie>
                <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'nuevo-usuario')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" form="form-nuevo-usuario">{{ __('Crear cuenta') }}</x-ui.button>
            </x-slot:pie>
        </x-ui.modal>
    @endif

    @if ($controlTotal)
        <x-ui.modal nombre="desactivar-usuario" :titulo="__('Desactivar cuenta')">
            <form wire:submit="desactivar" id="form-desactivar" class="flex flex-col gap-4">
                <p class="text-sm text-texto-suave">{{ __('La persona no podrá entrar. Sus notas, entregas y asistencia se conservan y el cambio queda en la auditoría.') }}</p>
                <x-ui.field :etiqueta="__('Motivo')" para="motivo" error="motivo" requerido>
                    <x-ui.textarea id="motivo" wire:model="motivo" />
                </x-ui.field>
            </form>
            <x-slot:pie>
                <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'desactivar-usuario')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" form="form-desactivar" variante="peligro-solido">{{ __('Desactivar') }}</x-ui.button>
            </x-slot:pie>
        </x-ui.modal>
    @endif
</div>
