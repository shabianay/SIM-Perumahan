@props(['status', 'size' => 'sm'])
@php
    $map = [
        'tersedia' => 'bg-avail-soft text-avail',
        'dipesan' => 'bg-booked-soft text-[#8a6208]',
        'terjual' => 'bg-sold-soft text-ink-soft',
    ];
    $dot = ['tersedia' => 'bg-avail', 'dipesan' => 'bg-booked', 'terjual' => 'bg-sold'];
@endphp
<span {{ $attributes->merge(['class' => 'chip '.($map[$status] ?? 'bg-paper-2 text-ink-soft').($size === 'lg' ? ' px-3 py-1 text-sm' : '')]) }}>
    <span class="size-1.5 rounded-full {{ $dot[$status] ?? 'bg-ink-soft' }}"></span>
    {{ config("sim.unit.sales_status.$status", $status) }}
</span>
