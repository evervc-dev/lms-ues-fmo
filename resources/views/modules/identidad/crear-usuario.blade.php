{{-- Crear cuenta institucional (RF04, maqueta 29). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado
        :titulo="__('Nuevo usuario')"
        :subtitulo="__('La cuenta debe ser institucional @ues.edu.sv. Se crea activa y con el rol que elija; los roles se cambian después desde la ficha.')"
    />

    <x-ui.formulario accion="crear" :volver="route('usuarios')" :enviar="__('Crear cuenta')">
        <x-ui.card :titulo="__('Datos de la cuenta')">
            <div class="flex flex-col gap-4">
                <x-ui.field :etiqueta="__('Correo institucional')" para="correo" error="correo" :ayuda="__('Debe terminar en @ues.edu.sv.')" requerido>
                    <x-ui.input id="correo" type="email" wire:model="correo" placeholder="gs21004@ues.edu.sv" />
                </x-ui.field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field :etiqueta="__('Nombres')" para="nombres" error="nombres" requerido><x-ui.input id="nombres" wire:model="nombres" /></x-ui.field>
                    <x-ui.field :etiqueta="__('Apellidos')" para="apellidos" error="apellidos" requerido><x-ui.input id="apellidos" wire:model="apellidos" /></x-ui.field>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :titulo="__('Rol y asignación')" :descripcion="__('Cada rol pide los datos de su ámbito: la carrera, el departamento o el plan de estudios.')">
            <div class="flex flex-col gap-4">
                <x-ui.field :etiqueta="__('Rol')" para="rolNuevo" error="rolNuevo" requerido>
                    <x-ui.select id="rolNuevo" wire:model.live="rolNuevo">
                        @foreach ($this->rolesCreables as $opcion)
                            <option value="{{ $opcion }}">{{ __('roles.'.$opcion) }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                @include('modules.identidad.partials.asignacion', [
                    'rolAsignacion' => $rolNuevo,
                    'carneFijo' => false,
                    'opciones' => $this->opciones,
                    'prefijoError' => 'asignacion',
                ])
            </div>
        </x-ui.card>
    </x-ui.formulario>
</div>
