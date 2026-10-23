{{-- Campana de la cabecera (RF23, ADR-010): se actualiza por Reverb; sin conexión, consulta cada 15 s. --}}
<div
    x-data="{
        sonar: false,
        temporizador: null,
        init() {
            this.temporizador = setInterval(() => {
                if (window.Echo?.connector?.pusher?.connection?.state !== 'connected') {
                    $wire.refrescar();
                }
            }, 15000);
        },
        destroy() { clearInterval(this.temporizador); },
    }"
    x-on:campana-nueva.window="sonar = false; $nextTick(() => sonar = true)"
>
    <a
        @if (Route::has('notificaciones')) href="{{ route('notificaciones') }}" wire:navigate @else aria-disabled="true" @endif
        class="relative block rounded-lg p-2 text-texto-suave hover:bg-zinc-100"
        aria-label="{{ trans_choice('{0} Notificaciones|{1} Notificaciones: 1 sin leer|[2,*] Notificaciones: :count sin leer', $sinLeer) }}"
    >
        <span class="block origin-top" :class="sonar && 'motion-safe:animate-campana'" x-on:animationend="sonar = false">
            <x-ui.icon name="bell" class="size-6" />
        </span>
        @if ($sinLeer > 0)
            <span wire:key="contador-{{ $sinLeer }}" class="absolute right-1 top-1 grid min-w-4 place-items-center rounded-full bg-marca-600 px-1 text-[10px] font-bold leading-4 text-white motion-safe:animate-numero">{{ $sinLeer > 99 ? '99+' : $sinLeer }}</span>
        @endif
    </a>
</div>
