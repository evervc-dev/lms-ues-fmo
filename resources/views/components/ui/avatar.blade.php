{{-- Avatar con iniciales (o foto). <x-ui.avatar iniciales="KR" tamano="sm|md|lg" :foto="$url" /> --}}
@props(['iniciales' => '', 'foto' => null, 'tamano' => 'md'])

@php
    $medida = match ($tamano) { 'sm' => 'size-7 text-[10px]', 'lg' => 'size-12 text-base', default => 'size-9 text-xs' };
@endphp

@if ($foto)
    <img src="{{ $foto }}" alt="" {{ $attributes->class(['rounded-full object-cover', $medida]) }}>
@else
    <span aria-hidden="true" {{ $attributes->class(['grid shrink-0 place-items-center rounded-full bg-marca-100 font-semibold text-marca-700', $medida]) }}>{{ $iniciales }}</span>
@endif
