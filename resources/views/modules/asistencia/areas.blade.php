{{-- Áreas de asistencia (RF26, maqueta 34). --}}
<div class="flex flex-col gap-5 lg:h-full">
    <x-ui.encabezado :titulo="__('Áreas de asistencia')" :subtitulo="__('El estudiante debe estar dentro de un área activa para marcar con QR. Incluya un margen por la imprecisión del GPS.')">
        <x-slot:acciones><x-ui.button icono="plus" wire:click="nueva">{{ __('Nueva área') }}</x-ui.button></x-slot:acciones>
    </x-ui.encabezado>
    <x-ui.alert tipo="info">{{ __('El mapa interactivo y las áreas por polígono se habilitan cuando se apruebe la librería de mapas (Leaflet).') }}</x-ui.alert>
    <x-ui.table ajustar :vacio="__('No hay áreas configuradas.')">
        <x-slot:cabecera><th>{{ __('Área') }}</th><th>{{ __('Centro') }}</th><th class="text-right">{{ __('Radio') }}</th><th>{{ __('Estado') }}</th><th class="text-right">{{ __('Acciones') }}</th></x-slot:cabecera>
        @foreach ($areas as $a)
            <tr wire:key="area-{{ $a->id }}">
                <td class="font-medium">{{ $a->name }}</td>
                <td class="font-mono text-xs">{{ number_format((float) $a->center_lat, 5) }}, {{ number_format((float) $a->center_lng, 5) }}</td>
                <td class="text-right">{{ $a->radius_m }} m</td>
                <td><x-ui.badge :color="$a->is_active ? 'verde' : 'gris'">{{ $a->is_active ? __('Activa') : __('Inactiva') }}</x-ui.badge></td>
                <td class="text-right whitespace-nowrap">
                    <x-ui.button tamano="sm" variante="fantasma" wire:click="editar({{ $a->id }})">{{ __('Editar') }}</x-ui.button>
                    <x-ui.button tamano="sm" variante="secundario" wire:click="alternar({{ $a->id }})">{{ $a->is_active ? __('Desactivar') : __('Activar') }}</x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.modal nombre="area" :titulo="$areaId ? __('Editar área') : __('Nueva área')">
        <form wire:submit="guardar" id="form-area" class="flex flex-col gap-4">
            <x-ui.field :etiqueta="__('Nombre')" para="nombreArea" error="nombre" requerido><x-ui.input id="nombreArea" wire:model="nombre" /></x-ui.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field :etiqueta="__('Latitud')" para="latitud" error="latitud" requerido><x-ui.input id="latitud" wire:model="latitud" placeholder="13.4393" /></x-ui.field>
                <x-ui.field :etiqueta="__('Longitud')" para="longitud" error="longitud" requerido><x-ui.input id="longitud" wire:model="longitud" placeholder="-88.1597" /></x-ui.field>
            </div>
            {{-- Centro con el GPS de este dispositivo: conviene tomarlo de pie en el centro del aula o del edificio. --}}
            <div class="flex flex-wrap items-center gap-3" x-data="{
                ubicando: false, mensaje: '', error: false,
                textos: @js(['sinGps' => __('Este navegador no da la ubicación.'), 'buscando' => __('Obteniendo su ubicación…'),
                    'precision' => __('Precisión del GPS: ±:n m. El radio debería cubrir ese margen.'),
                    'fallo' => __('No se pudo obtener su ubicación. Permita el acceso a la ubicación en su navegador.')]),
                usar() {
                    if (!('geolocation' in navigator)) { this.error = true; this.mensaje = this.textos.sinGps; return; }
                    this.ubicando = true; this.error = false; this.mensaje = this.textos.buscando;
                    navigator.geolocation.getCurrentPosition((p) => {
                        this.$wire.set('latitud', p.coords.latitude.toFixed(7));
                        this.$wire.set('longitud', p.coords.longitude.toFixed(7));
                        this.ubicando = false;
                        this.mensaje = this.textos.precision.replace(':n', Math.round(p.coords.accuracy));
                    }, () => { this.ubicando = false; this.error = true; this.mensaje = this.textos.fallo; },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
                },
            }">
                <x-ui.button variante="secundario" tamano="sm" icono="map-pin" x-bind:disabled="ubicando" x-on:click="usar()">{{ __('Usar mi ubicación') }}</x-ui.button>
                <p class="text-xs" :class="error ? 'text-red-700' : 'text-texto-suave'" x-show="mensaje" x-text="mensaje"></p>
            </div>
            <x-ui.field :etiqueta="__('Radio (metros)')" para="radio" error="radio" :ayuda="__('Entre 10 y 5 000 m, con margen para el GPS.')" requerido><x-ui.input id="radio" type="number" wire:model="radio" /></x-ui.field>
        </form>
        <x-slot:pie>
            <x-ui.button variante="secundario" x-on:click="$dispatch('cerrar-modal', 'area')">{{ __('Cancelar') }}</x-ui.button>
            <x-ui.button type="submit" form="form-area">{{ __('Guardar') }}</x-ui.button>
        </x-slot:pie>
    </x-ui.modal>
</div>
