{{-- Roles y asignaciones de una cuenta (RF04, ADR-037). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado
        :titulo="__('Roles y asignaciones')"
        :subtitulo="__('Cuenta de :nombre.', ['nombre' => $usuario->fullName()])"
    />

    <x-ui.formulario accion="guardar" :volver="route('usuarios.show', ['usuario' => $usuario->id])">
        <x-ui.card :titulo="__('Roles')" :descripcion="__('Los roles con ámbito requieren su asignación. Al quitar Coordinador o Jefe se cierra su vigencia; los perfiles docente y de estudiante se conservan como historial.')">
            <fieldset>
                <legend class="sr-only">{{ __('Roles') }}</legend>
                @if (count($rolesAsignables) < count($rolesDisponibles))
                    <p class="mb-2 text-xs text-texto-suave">{{ __('Solo puede cambiar los roles que tiene habilitados; los demás se muestran sin edición.') }}</p>
                @endif
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($rolesDisponibles as $opcion)
                        <label class="flex items-center gap-2 text-sm" wire:key="rol-{{ $opcion }}">
                            <input type="checkbox" value="{{ $opcion }}" wire:model.live="roles" @disabled(! in_array($opcion, $rolesAsignables, true)) class="size-4 rounded border-borde text-marca-600 focus:ring-marca-600 disabled:opacity-50">
                            {{ __('roles.'.$opcion) }}
                        </label>
                    @endforeach
                </div>
                @error('roles')
                    <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>
        </x-ui.card>

        @foreach (['coordinador', 'jefe_departamento', 'docente', 'estudiante'] as $rolAsignacion)
            @if (in_array($rolAsignacion, $roles, true) && in_array($rolAsignacion, $rolesAsignables, true))
                <x-ui.card :titulo="__('roles.'.$rolAsignacion)" wire:key="asignacion-{{ $rolAsignacion }}">
                    <div class="flex flex-col gap-4">
                        @include('modules.identidad.partials.asignacion', [
                            'rolAsignacion' => $rolAsignacion,
                            'opciones' => $this->opciones,
                            'prefijoError' => 'asignaciones.'.$rolAsignacion,
                        ])
                    </div>
                </x-ui.card>
            @endif
        @endforeach
    </x-ui.formulario>
</div>
