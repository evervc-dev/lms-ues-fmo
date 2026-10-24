{{-- Marcar asistencia (RF20, RF28, maqueta 04). --}}
<div class="mx-auto flex w-full max-w-md flex-col gap-5"
    x-data="lectorAsistencia(@js($qrInicial), @js(['camara' => __('No se pudo abrir la cámara. Permita el acceso a la cámara en su navegador o pida un código temporal a su docente.')]))"
    x-on:dispositivo-registrado.window="try { localStorage.setItem('device_token', $event.detail.token) } catch {}">
    <x-ui.encabezado :titulo="__('Registro de asistencia')" :subtitulo="__('Escanee el QR que proyecta su docente o ingrese el código temporal que le dictó.')" />

    <div class="relative flex aspect-square flex-col items-center justify-center gap-3 overflow-hidden rounded-2xl bg-marca-950 p-6 text-center text-white">
        <video id="lector-qr-video" x-ref="video" x-show="estado === 'leyendo'" x-cloak muted playsinline class="absolute inset-0 size-full object-cover"></video>

        <template x-if="estado === 'inicio'">
            <div class="flex flex-col items-center gap-3">
                <x-ui.icon name="qr-code" class="size-16 text-marca-300" />
                <p class="text-sm text-marca-200">{{ __('Use el teléfono que registró en Mi perfil. Se le pedirá permiso para la ubicación y la cámara.') }}</p>
                <x-ui.button icono="qr-code" x-on:click="empezar()">{{ $qrInicial !== '' ? __('Registrar asistencia') : __('Escanear QR') }}</x-ui.button>
            </div>
        </template>
        <template x-if="estado === 'ubicando'">
            <div class="flex flex-col items-center gap-3">
                <x-ui.icon name="map-pin" class="size-16 animate-pulse text-marca-300" />
                <p class="text-sm text-marca-200">{{ __('Obteniendo su ubicación…') }}</p>
            </div>
        </template>
        <template x-if="estado === 'leyendo'">
            <div class="absolute inset-x-0 bottom-0 flex flex-col items-center gap-2 bg-black/50 p-3">
                <p class="text-sm" x-text="tocar ? @js(__('Toque la imagen para iniciar la cámara.')) : @js(__('Apunte la cámara al QR proyectado.'))"></p>
                <x-ui.button variante="secundario" tamano="sm" x-on:click="cancelar()">{{ __('Cancelar') }}</x-ui.button>
            </div>
        </template>
        <template x-if="estado === 'enviando'">
            <p class="text-sm text-marca-200">{{ __('Registrando…') }}</p>
        </template>
    </div>

    <template x-if="error">
        <x-ui.alert tipo="error"><span x-text="error"></span></x-ui.alert>
    </template>
    @error('qr')
        <x-ui.alert tipo="error">{{ $message }}</x-ui.alert>
    @enderror

    @if ($resultado)
        @if ($resultado['resultado'] === 'ok')
            <x-ui.alert tipo="exito" :titulo="__('Asistencia registrada')">{{ $resultado['hora'] }}</x-ui.alert>
        @else
            <x-ui.alert tipo="error" :titulo="__($resultado['mensaje'])">
                @if ($resultado['intentosRestantes'] > 0 && ! in_array($resultado['resultado'], ['already_recorded', 'session_closed', 'not_enrolled'], true))
                    {{ trans_choice('Le queda :n intento.|Le quedan :n intentos.', $resultado['intentosRestantes'], ['n' => $resultado['intentosRestantes']]) }}
                @endif
            </x-ui.alert>
        @endif
    @endif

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
