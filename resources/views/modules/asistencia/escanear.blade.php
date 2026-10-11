{{-- Escanear QR (RF20, RF28, maqueta 04). --}}
<div class="mx-auto flex w-full max-w-md flex-col gap-5">
    <x-ui.encabezado :titulo="__('Registro de asistencia')" :subtitulo="__('Escanee el QR que proyecta su docente o ingrese el código temporal que le dictó.')" />

    <div class="flex aspect-square flex-col items-center justify-center gap-3 rounded-2xl bg-marca-950 p-6 text-center text-white">
        <x-ui.icon name="qr-code" class="size-16 text-marca-300" />
        <p class="font-medium">{{ __('Lector de QR') }}</p>
        <p class="text-sm text-marca-200">{{ __('La lectura con la cámara, el GPS y su teléfono registrado se habilita con RF20. Mientras tanto, use el código temporal.') }}</p>
    </div>

    @if ($registrado)
        <x-ui.alert tipo="exito" :titulo="__('Asistencia registrada')">{{ __(':m · :h', ['m' => $registrado, 'h' => now()->timezone('America/El_Salvador')->format('H:i')]) }}</x-ui.alert>
    @endif

    <x-ui.card :titulo="__('Ingresar código temporal')">
        <form wire:submit="usarCodigo" class="flex items-end gap-2">
            <x-ui.field class="flex-1" :etiqueta="__('Código de 6 dígitos')" para="codigo" error="codigo">
                <x-ui.input id="codigo" wire:model="codigo" inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="font-mono text-lg tracking-widest" />
            </x-ui.field>
            <x-ui.button type="submit">{{ __('Registrar') }}</x-ui.button>
        </form>
        <p class="mt-2 text-xs text-texto-suave">{{ __('El código vence a los 30 segundos y solo sirve para usted.') }}</p>
    </x-ui.card>
</div>
