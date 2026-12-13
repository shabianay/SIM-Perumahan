@props(['color' => 'gray'])
@php
    $colors = [
        'gray' => 'bg-paper-2 text-ink-soft',
        'green' => 'bg-forest-50 text-forest-700 ring-1 ring-forest-100',
        'amber' => 'bg-booked-soft text-[#7a5507]',
        'red' => 'bg-red-50 text-red-700 ring-1 ring-red-100',
        'clay' => 'bg-clay-50 text-clay-700',
        'blue' => 'bg-sky-50 text-sky-800',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'chip '.($colors[$color] ?? $colors['gray'])]) }}>{{ $slot }}</span>
