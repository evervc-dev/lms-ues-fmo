{{--
    Formulario en página (docs/13 Layout/Layout base.md): el contenido y, al pie, Cancelar y el botón de envío.
    Para los formularios que no caben en un modal, de más de 6 campos o con campos que crecen con los datos.

    <x-ui.formulario accion="crear" :volver="route('usuarios')" :enviar="__('Crear cuenta')">
        <x-ui.card>…campos…</x-ui.card>
    </x-ui.formulario>

    El botón de envío se desactiva mientras la acción está en curso, así no se envía dos veces.
    Con `:enviar="false"` no se dibuja: es el caso de solo lectura, cuando quien mira no puede guardar.
--}}
@props(['accion', 'volver', 'enviar' => null, 'cancelar' => null])

<form wire:submit="{{ $accion }}" {{ $attributes->class(['flex flex-col gap-5']) }}>
    {{ $slot }}

    <div class="flex flex-wrap items-center justify-end gap-2">
        <x-ui.button variante="secundario" :href="$volver">{{ $cancelar ?? ($enviar === false ? __('Volver') : __('Cancelar')) }}</x-ui.button>
        @if ($enviar !== false)
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="{{ $accion }}">{{ $enviar ?? __('Guardar') }}</x-ui.button>
        @endif
    </div>
</form>
