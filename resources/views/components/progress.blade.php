@props(['value', 'size' => 'md'])
<div {{ $attributes->merge(['class' => 'w-full']) }}>
    <div @class(['overflow-hidden rounded-full bg-paper-2', 'h-1.5' => $size === 'sm', 'h-2.5' => $size === 'md'])
        role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full {{ $value >= 100 ? 'bg-avail' : 'bg-clay-500' }}" style="width: {{ max(0, min(100, $value)) }}%"></div>
    </div>
</div>
