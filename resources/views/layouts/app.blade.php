<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $user = auth()->user();
    $groups = collect($menu)->groupBy(fn ($i) => $i['group'] ?? '');
    $primary = collect($menu)->where('primary', true)->take(4);
    $isActive = fn ($route) => request()->routeIs($route)
        || (substr_count($route, '.') >= 2 && request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*'));
@endphp
<body class="min-h-screen" x-data="{ drawer: false }">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    {{-- Sidebar desktop --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-line bg-white lg:flex">
        <div class="flex h-16 items-center px-5">
            <a href="{{ route('app.home') }}"><x-logo><span class="block text-xs font-medium text-ink-soft">{{ $user->roleLabel() }}</span></x-logo></a>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-6" aria-label="Menu aplikasi">
            @foreach ($groups as $group => $items)
                @if ($group)
                    <p class="mt-5 mb-1.5 px-3 text-[11px] font-bold tracking-[0.12em] text-ink-soft/80 uppercase">{{ $group }}</p>
                @endif
                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}" @class([
                        'group mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors',
                        'bg-forest-700 text-white' => $isActive($item['route']),
                        'text-ink-soft hover:bg-paper hover:text-ink' => ! $isActive($item['route']),
                    ])>
                        <x-icon :name="$item['icon']" class="size-[18px]" /> {{ $item['label'] }}
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="border-t border-line p-3">
            <a href="{{ route('portal.home') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-ink-soft hover:bg-paper hover:text-ink">
                <x-icon name="external" class="size-[18px]" /> Portal publik
            </a>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Topbar --}}
        <header class="sticky top-0 z-20 border-b border-line bg-paper/90 backdrop-blur">
            <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 2xl:px-12">
                <a href="{{ route('app.home') }}" class="lg:hidden"><x-logo /></a>
                <div class="hidden lg:block"></div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('notifications.index') }}" class="relative grid size-10 place-items-center rounded-xl text-ink-soft hover:bg-paper-2 hover:text-ink" aria-label="Notifikasi{{ $unreadCount ? ', '.$unreadCount.' belum dibaca' : '' }}">
                        <x-icon name="bell" />
                        @if ($unreadCount)
                            <span class="absolute top-1.5 right-1.5 grid min-w-[18px] place-items-center rounded-full bg-clay-500 px-1 text-[10px] leading-[18px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                        @endif
                    </a>
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" @click.outside="open = false" class="flex items-center gap-2 rounded-xl py-1.5 pr-2 pl-1.5 hover:bg-paper-2" :aria-expanded="open">
                            <span class="grid size-8 place-items-center rounded-full bg-forest-100 text-sm font-bold text-forest-800">{{ mb_substr($user->name, 0, 1) }}</span>
                            <span class="hidden text-left sm:block">
                                <span class="block max-w-[160px] truncate text-sm font-semibold">{{ $user->name }}</span>
                                <span class="block text-xs text-ink-soft">{{ $user->hasRole('warga') && $user->unit() ? 'Unit '.$user->unit()->code : $user->roleLabel() }}</span>
                            </span>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 mt-2 w-56 rounded-xl border border-line bg-white p-1.5 shadow-lg shadow-ink/5">
                            <p class="px-3 py-2 text-xs text-ink-soft">Masuk sebagai {{ $user->roleLabel() }}<br><span class="tabular">{{ $user->maskedPhone() }}</span></p>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"><x-icon name="logout" class="size-4" /> Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main id="konten" class="w-full max-w-[110rem] px-4 pt-5 pb-28 sm:px-6 sm:pt-6 lg:px-8 lg:pb-12 2xl:px-12">
            <x-flash />
            @yield('content')
        </main>
    </div>

    {{-- Navigasi bawah (ponsel) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Menu cepat">
        <div class="mx-auto grid max-w-md grid-cols-5">
            @foreach ($primary as $item)
                <a href="{{ route($item['route']) }}" @class([
                    'flex flex-col items-center gap-1 py-2.5 text-[11px] font-semibold',
                    'text-forest-700' => $isActive($item['route']),
                    'text-ink-soft' => ! $isActive($item['route']),
                ])>
                    <x-icon :name="$item['icon']" class="size-[22px]" />
                    <span class="max-w-full truncate px-1">{{ $item['label'] }}</span>
                </a>
            @endforeach
            @for ($i = $primary->count(); $i < 4; $i++)
                <span></span>
            @endfor
            <button type="button" @click="drawer = true" class="flex flex-col items-center gap-1 py-2.5 text-[11px] font-semibold text-ink-soft">
                <x-icon name="menu" class="size-[22px]" /> Lainnya
            </button>
        </div>
    </nav>

    {{-- Laci menu lengkap (ponsel) --}}
    <div x-show="drawer" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Semua menu">
        <div class="absolute inset-0 bg-ink/40" @click="drawer = false" x-transition.opacity></div>
        <div class="absolute inset-x-0 bottom-0 max-h-[80vh] overflow-y-auto rounded-t-3xl bg-white p-4 pb-8" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full">
            <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-line"></div>
            @foreach ($groups as $group => $items)
                @if ($group)
                    <p class="mt-3 mb-1 px-2 text-[11px] font-bold tracking-[0.12em] text-ink-soft uppercase">{{ $group }}</p>
                @endif
                <div class="grid grid-cols-2 gap-1">
                    @foreach ($items as $item)
                        <a href="{{ route($item['route']) }}" class="flex items-center gap-2.5 rounded-xl px-3 py-3 text-sm font-semibold text-ink hover:bg-paper"><x-icon :name="$item['icon']" class="size-[18px] text-forest-600" /> {{ $item['label'] }}</a>
                    @endforeach
                </div>
            @endforeach
            <a href="{{ route('portal.home') }}" class="mt-3 flex items-center gap-2.5 rounded-xl px-3 py-3 text-sm font-semibold text-ink-soft hover:bg-paper"><x-icon name="external" class="size-[18px]" /> Portal publik</a>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
