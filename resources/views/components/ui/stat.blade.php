{{--
    Indicador (KPI) de las maquetas de panel.
    <x-ui.stat etiqueta="Secciones planificadas" valor="32" detalle="100 % de la oferta" icono="squares-2x2" tono="exito|aviso|error|neutro" />
--}}
@props(['etiqueta', 'valor', 'detalle' => null, 'icono' => null, 'tono' => 'neutro'])

@php
    $colorDetalle = match ($tono) { 'exito' => 'text-emerald-700', 'aviso' => 'text-amber-700', 'error' => 'text-red-700', default => 'text-texto-suave' };
@endphp

<div {{ $attributes->class(['flex flex-col gap-2 rounded-xl bg-white p-4 ring-1 ring-borde']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-xs font-semibold uppercase tracking-wide text-texto-suave">{{ $etiqueta }}</p>
        @if ($icono)
            <span class="rounded-lg bg-marca-50 p-2 text-marca-600"><x-ui.icon :name="$icono" /></span>
        @endif
    </div>
    <p class="text-3xl font-semibold text-texto">{{ $valor }}</p>
    @if ($detalle)
        <p class="text-xs font-medium {{ $colorDetalle }}">{{ $detalle }}</p>
    @endif
    {{ $slot }}
</div>
