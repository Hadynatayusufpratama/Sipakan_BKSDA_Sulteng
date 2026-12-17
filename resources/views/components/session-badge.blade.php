@props(['session'])

@php
    $normalizedSession = \App\Models\JadwalPakan::normalizeSession($session);
    $badgeClasses = $normalizedSession === \App\Models\JadwalPakan::SESSION_SORE
        ? 'border-amber-200 bg-amber-100 text-amber-950'
        : 'border-emerald-200 bg-emerald-100 text-emerald-950';
@endphp

<span {{ $attributes->class(['inline-flex max-w-full items-center rounded-full border px-2.5 py-1 text-[10px] font-semibold tabular-nums', $badgeClasses]) }}>
    @if(trim((string) $slot) !== '')
        {{ $slot }}
    @else
        {{ $normalizedSession }}
    @endif
</span>
