{{-- Integraciones (RNF09, maqueta 51). --}}
<div class="flex flex-col gap-5">
    <x-ui.encabezado :titulo="__('Integraciones')" :subtitulo="__('Se guardan cifradas. Los secretos no se vuelven a mostrar: déjelos en blanco para conservar el valor guardado.')">
        <x-slot:acciones><x-ui.button variante="secundario" icono="queue-list" :href="route('horizon.index')" :navegar="false">{{ __('Monitoreo de colas') }}</x-ui.button></x-slot:acciones>
    </x-ui.encabezado>
    <div class="grid gap-5 lg:grid-cols-3">
        @foreach ($integraciones as $clave => $i)
            <x-ui.card :titulo="__($i['titulo'])" wire:key="int-{{ $clave }}">
                <x-slot:acciones><x-ui.badge :color="$i['configurada'] ? 'verde' : 'ambar'">{{ $i['configurada'] ? __('Configurada') : __('Pendiente') }}</x-ui.badge></x-slot:acciones>
                <form wire:submit="guardar('{{ $clave }}')" class="flex flex-col gap-3">
                    @foreach ($i['campos'] as $campo => $c)
                        <x-ui.field :etiqueta="__($c['etiqueta'])" :para="$clave.'-'.$campo" :ayuda="$c['secreto'] && $c['guardado'] ? __('Guardado. Escriba solo para cambiarlo.') : null">
                            <x-ui.input :id="$clave.'-'.$campo" :type="$c['secreto'] ? 'password' : 'text'" autocomplete="off" wire:model="datos.{{ $clave }}.{{ $campo }}" />
                        </x-ui.field>
                    @endforeach
                    <x-ui.button type="submit" variante="secundario">{{ __('Guardar') }}</x-ui.button>
                </form>
            </x-ui.card>
        @endforeach
    </div>
</div>
