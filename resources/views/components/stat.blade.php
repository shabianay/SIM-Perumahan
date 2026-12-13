@props(['label', 'value', 'hint' => null, 'tone' => 'default'])
<div {{ $attributes->merge(['class' => 'min-w-0 bg-white p-4 sm:p-5']) }}>
    <p class="text-xs font-medium text-ink-soft sm:text-sm">{{ $label }}</p>
    <p @class([
        'mt-1.5 text-xl font-extrabold tracking-tight tabular sm:text-2xl',
        'text-ink' => $tone === 'default',
        'text-red-700' => $tone === 'danger',
        'text-forest-700' => $tone === 'good',
        'text-clay-600' => $tone === 'accent',
    ])>{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-ink-soft">{{ $hint }}</p>
    @endif
    {{ $slot }}
</div>
