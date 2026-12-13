@props(['light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 32 32" class="size-8 shrink-0" aria-hidden="true">
        <rect width="32" height="32" rx="9" fill="{{ $light ? '#ffffff' : '#1f4d3a' }}" />
        <path d="M7 16.5 16 9l9 7.5" fill="none" stroke="{{ $light ? '#1f4d3a' : '#f5f2ea' }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
        <rect x="11" y="16" width="10" height="8" rx="1.2" fill="#c8643b" />
    </svg>
    <span class="leading-tight">
        <span class="block text-[15px] font-extrabold tracking-tight {{ $light ? 'text-white' : 'text-ink' }}">{{ \App\Models\Setting::get('estate_name') }}</span>
        {{ $slot }}
    </span>
</span>
