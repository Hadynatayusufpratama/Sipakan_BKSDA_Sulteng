@props(['status'])

@php
    $badgeClasses = match ($status) {
        'Selesai' => 'border-emerald-200 bg-emerald-100 text-emerald-900',
        'Tidak Selesai' => 'border-rose-200 bg-rose-100 text-rose-900',
        'Pending', 'Belum Diberi Makan' => 'border-amber-200 bg-amber-100 text-amber-950',
        'Berhalangan' => 'border-amber-300 bg-amber-100 text-amber-950',
        default => 'border-slate-200 bg-slate-100 text-slate-800',
    };
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center rounded-full border px-2.5 py-1 text-[10px] font-bold', $badgeClasses]) }}>
    {{ $status }}
</span>
