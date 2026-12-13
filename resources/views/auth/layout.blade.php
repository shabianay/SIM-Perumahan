<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.head', ['title' => 'Masuk'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden overflow-hidden bg-forest-800 lg:block">
            <svg viewBox="0 0 600 800" class="absolute inset-0 size-full opacity-[0.16]" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                @for ($r = 0; $r < 12; $r++)
                    @for ($c = 0; $c < 8; $c++)
                        <rect x="{{ 20 + $c * 72 }}" y="{{ 20 + $r * 66 }}" width="60" height="50" rx="6" fill="{{ ($r * 3 + $c) % 7 === 0 ? '#c8643b' : '#b0ccb9' }}" />
                    @endfor
                @endfor
            </svg>
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <x-logo light />
                <div>
                    <p class="max-w-md text-3xl leading-tight font-extrabold tracking-tight">Iuran, pengaduan, dan informasi lingkungan — dalam satu aplikasi.</p>
                    <p class="mt-4 max-w-md text-forest-200">Untuk warga, pengurus, bendahara, petugas keamanan, dan tim pemasaran.</p>
                </div>
                <p class="text-xs text-forest-300">Data pribadi dilindungi sesuai UU No. 27 Tahun 2022.</p>
            </div>
        </div>
        <div class="flex flex-col px-5 py-8 sm:px-10">
            <a href="{{ route('portal.home') }}" class="lg:hidden"><x-logo /></a>
            <div class="m-auto w-full max-w-sm py-10">
                @yield('content')
            </div>
            <a href="{{ route('portal.home') }}" class="mx-auto inline-flex items-center gap-1 text-sm font-medium text-ink-soft hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Ke portal pencari rumah</a>
        </div>
    </div>
</body>
</html>
