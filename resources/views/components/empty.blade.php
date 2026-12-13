@props(['icon' => 'info', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-white/60 px-6 py-12 text-center']) }}>
    <span class="grid size-11 place-items-center rounded-full bg-paper-2 text-ink-soft"><x-icon :name="$icon" /></span>
    <p class="mt-3 font-semibold text-ink">{{ $title }}</p>
    @if ($text)
        <p class="mt-1 max-w-sm text-sm text-ink-soft">{{ $text }}</p>
    @endif
    {{ $slot }}
</div>
