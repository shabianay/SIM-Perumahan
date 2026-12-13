@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-5 flex flex-col gap-4 sm:mb-6 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-sm font-medium text-ink-soft hover:text-ink">
                <x-icon name="arrow-left" class="size-4" /> Kembali
            </a>
        @endif
        <h1 class="text-2xl font-extrabold tracking-tight text-balance text-ink sm:text-[1.75rem]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-ink-soft">{{ $subtitle }}</p>
        @endif
    </div>
    @if (isset($actions))
        <div class="actions">{{ $actions }}</div>
    @endif
</div>
