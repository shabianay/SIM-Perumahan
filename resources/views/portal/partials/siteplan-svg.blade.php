{{-- Denah perumahan. $interactive = true → terikat ke komponen Alpine siteplan() --}}
@php
    $interactive = $interactive ?? false;
    $staticFill = ['tersedia' => 'var(--color-avail)', 'dipesan' => 'var(--color-booked)', 'terjual' => 'var(--color-sold)'];
    $blocks = $units->groupBy('block');
@endphp
<svg viewBox="0 0 1000 760" class="{{ $class ?? 'h-auto w-full' }}" role="img" aria-label="Site plan perumahan, {{ $units->count() }} kavling">
    <defs>
        <pattern id="grass" width="14" height="14" patternUnits="userSpaceOnUse">
            <rect width="14" height="14" fill="#e6ecdf" />
            <circle cx="3" cy="4" r="0.9" fill="#d3dccb" />
            <circle cx="10" cy="11" r="0.9" fill="#d3dccb" />
        </pattern>
    </defs>
    <rect width="1000" height="760" rx="18" fill="url(#grass)" />

    {{-- jalan --}}
    <g fill="#d8d2c4">
        @foreach ($blocks->keys()->values() as $b => $block)
            @if (! $loop->last)
                <rect x="20" y="{{ 40 + $b * 142 + 100 }}" width="720" height="38" />
            @endif
        @endforeach
        <rect x="700" y="12" width="40" height="736" />
        <rect x="700" y="704" width="300" height="40" />
    </g>
    <g stroke="#f5f2ea" stroke-width="2" stroke-dasharray="10 10" fill="none">
        @foreach ($blocks->keys()->values() as $b => $block)
            @if (! $loop->last)
                <line x1="24" y1="{{ 40 + $b * 142 + 119 }}" x2="700" y2="{{ 40 + $b * 142 + 119 }}" />
            @endif
        @endforeach
        <line x1="720" y1="16" x2="720" y2="704" />
        <line x1="740" y1="724" x2="996" y2="724" />
    </g>

    {{-- fasilitas --}}
    <g font-family="inherit" font-weight="700" font-size="15" fill="#1f4d3a">
        <rect x="762" y="28" width="220" height="128" rx="10" fill="#f5f2ea" stroke="#b0ccb9" />
        <text x="872" y="88" text-anchor="middle">Balai Warga</text>
        <text x="872" y="108" text-anchor="middle" font-size="11" font-weight="500" fill="#4d5751">ruang serbaguna</text>

        <rect x="762" y="174" width="220" height="176" rx="10" fill="#cfe0c8" stroke="#9fbf95" />
        <rect x="782" y="194" width="180" height="136" fill="none" stroke="#f5f2ea" stroke-width="2" />
        <line x1="872" y1="194" x2="872" y2="330" stroke="#f5f2ea" stroke-width="2" />
        <circle cx="872" cy="262" r="18" fill="none" stroke="#f5f2ea" stroke-width="2" />
        <text x="872" y="368" text-anchor="middle" font-size="13">Lapangan Serbaguna</text>

        <rect x="762" y="386" width="220" height="140" rx="10" fill="#d9e8d2" stroke="#9fbf95" />
        @foreach ([[800, 420], [840, 470], [930, 430], [900, 490], [950, 480]] as [$tx, $ty])
            <circle cx="{{ $tx }}" cy="{{ $ty }}" r="13" fill="#9fbf95" />
        @endforeach
        <text x="872" y="460" text-anchor="middle" font-size="13">Taman & RTH</text>

        <rect x="762" y="544" width="220" height="140" rx="10" fill="#f5f2ea" stroke="#b0ccb9" />
        <text x="872" y="618" text-anchor="middle">Masjid</text>

        <rect x="948" y="690" width="40" height="14" rx="3" fill="#c8643b" />
        <text x="990" y="684" text-anchor="end" font-size="12" fill="#8c4126">Gerbang & pos satpam →</text>
    </g>

    {{-- kavling --}}
    @foreach ($blocks as $block => $lots)
        @php $top = $lots->min('plan_y'); @endphp
        <text x="21" y="{{ $top + 56 }}" font-size="22" font-weight="800" fill="#1f4d3a" opacity=".6" text-anchor="middle">{{ $block }}</text>
        @foreach ($lots as $u)
            @if ($interactive)
                <rect class="lot" data-lot="{{ $u->code }}"
                    x="{{ $u->plan_x }}" y="{{ $u->plan_y }}" width="{{ $u->plan_w }}" height="{{ $u->plan_h }}" rx="4"
                    stroke="#ffffff" stroke-width="1.5"
                    :fill="fill('{{ $u->code }}')" :class="selected === '{{ $u->code }}' && 'is-selected'"
                    @click="select('{{ $u->code }}')" @keydown.enter.prevent="select('{{ $u->code }}')" @keydown.space.prevent="select('{{ $u->code }}')"
                    tabindex="0" role="button" aria-label="Unit {{ $u->code }}"
                    fill="{{ $staticFill[$u->sales_status] }}"></rect>
            @else
                <rect x="{{ $u->plan_x }}" y="{{ $u->plan_y }}" width="{{ $u->plan_w }}" height="{{ $u->plan_h }}" rx="4" stroke="#ffffff" stroke-width="1.5"
                    fill="{{ ($highlight ?? null) === $u->code ? 'var(--color-clay-500)' : $staticFill[$u->sales_status] }}"></rect>
            @endif
            <text data-lot-label="{{ $u->code }}" x="{{ $u->plan_x + $u->plan_w / 2 }}" y="{{ $u->plan_y + $u->plan_h / 2 + 4 }}" text-anchor="middle" font-size="12" font-weight="700"
                fill="#ffffff" pointer-events="none" style="paint-order: stroke" stroke="rgba(0,0,0,.12)" stroke-width="2">{{ $u->code }}</text>
        @endforeach
    @endforeach
</svg>
