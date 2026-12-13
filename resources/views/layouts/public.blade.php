<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    <header x-data="{ open: false }" class="sticky top-0 z-30 border-b border-line/80 bg-paper/90 backdrop-blur">
        <div class="shell flex h-16 items-center justify-between gap-4">
            <a href="{{ route('portal.home') }}" aria-label="Beranda"><x-logo /></a>

            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                @foreach ([['portal.catalog', 'Katalog unit'], ['portal.siteplan', 'Site plan'], ['portal.location', 'Lokasi']] as [$r, $l])
                    <a href="{{ route($r) }}" @class([
                        'rounded-lg px-3 py-2 text-sm font-semibold transition-colors',
                        'bg-forest-50 text-forest-700' => request()->routeIs($r),
                        'text-ink-soft hover:text-ink' => ! request()->routeIs($r),
                    ])>{{ $l }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('app.home') }}" class="btn btn-primary btn-sm hidden sm:inline-flex">Buka aplikasi</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-sm hidden sm:inline-flex">Masuk warga & pengelola</a>
                @endauth
                <button type="button" class="btn btn-ghost btn-sm md:hidden" @click="open = !open" :aria-expanded="open" aria-label="Menu">
                    <x-icon name="menu" x-show="!open" /><x-icon name="x" x-show="open" x-cloak />
                </button>
            </div>
        </div>
        <nav x-show="open" x-cloak x-transition.opacity class="border-t border-line bg-paper px-4 pb-4 md:hidden">
            @foreach ([['portal.catalog', 'Katalog unit'], ['portal.siteplan', 'Site plan'], ['portal.location', 'Lokasi']] as [$r, $l])
                <a href="{{ route($r) }}" class="block rounded-lg px-3 py-3 font-semibold text-ink hover:bg-paper-2">{{ $l }}</a>
            @endforeach
            <a href="{{ auth()->check() ? route('app.home') : route('login') }}" class="btn btn-primary mt-2 w-full">{{ auth()->check() ? 'Buka aplikasi' : 'Masuk warga & pengelola' }}</a>
        </nav>
    </header>

    <main id="konten" class="@yield('main-class', 'pb-16 sm:pb-20')">
        @yield('content')
    </main>

    <footer class="bg-forest-900 text-forest-100 @yield('footer-class')">
        <div class="shell grid gap-8 py-12 md:grid-cols-3">
            <div>
                <x-logo light />
                <p class="mt-4 font-semibold text-white">{{ \App\Models\Setting::get('estate_tagline') }}</p>
                <p class="mt-2 max-w-xs text-sm leading-relaxed text-forest-200">{{ \App\Models\Setting::get('estate_address') }}</p>
            </div>
            <div class="text-sm">
                <p class="font-bold text-white">Jelajahi</p>
                <ul class="mt-3 space-y-2 text-forest-200">
                    <li><a class="hover:text-white" href="{{ route('portal.catalog') }}">Katalog unit</a></li>
                    <li><a class="hover:text-white" href="{{ route('portal.siteplan') }}">Site plan interaktif</a></li>
                    <li><a class="hover:text-white" href="{{ route('portal.location') }}">Lokasi & akses</a></li>
                    <li><a class="hover:text-white" href="{{ route('portal.privacy') }}">Kebijakan privasi</a></li>
                </ul>
            </div>
            <div class="text-sm">
                <p class="font-bold text-white">Tanya tim pemasaran</p>
                <a href="https://wa.me/{{ \App\Models\Setting::get('marketing_whatsapp') }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 font-semibold text-white hover:bg-white/15">
                    <x-icon name="whatsapp" class="size-4" /> Chat WhatsApp
                </a>
                <p class="mt-4 text-xs leading-relaxed text-forest-300">Informasi di portal ini hanya untuk referensi. Pemesanan dan transaksi unit dilakukan langsung bersama tim pemasaran.</p>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
