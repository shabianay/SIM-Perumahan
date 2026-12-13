@extends('layouts.public', ['title' => 'Lokasi'])

@push('head')
    @vite('resources/js/map.js')
@endpush

@section('content')
    <div class="shell pt-8 sm:pt-10">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Di mana {{ \App\Models\Setting::get('estate_name') }}?</h1>
        <p class="mt-2 flex items-start gap-2 text-ink-soft"><x-icon name="pin" class="mt-0.5 size-5 shrink-0 text-clay-500" /> {{ \App\Models\Setting::get('estate_address') }}</p>

        <div class="mt-6 grid gap-5 sm:mt-8 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="card overflow-hidden">
                <div class="h-[60vh] min-h-80 lg:h-[560px]" data-map data-zoom="17" data-center="{{ json_encode($center) }}" data-estate-label="{{ \App\Models\Setting::get('estate_name') }}"
                    data-units="{{ json_encode($markers) }}"></div>
            </div>
            <div class="space-y-4">
                <div class="card card-pad">
                    <p class="font-bold">Arah ke lokasi</p>
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $center[0] }},{{ $center[1] }}" target="_blank" rel="noopener" class="btn btn-primary mt-3 w-full"><x-icon name="map" class="size-4" /> Buka di Google Maps</a>
                </div>
                <div class="card card-pad text-sm">
                    <p class="font-bold">Arti warna titik</p>
                    <ul class="mt-3 space-y-2">
                        <li class="flex items-center gap-2"><span class="size-3 rounded-full bg-avail"></span> Tersedia</li>
                        <li class="flex items-center gap-2"><span class="size-3 rounded-full bg-booked"></span> Dipesan</li>
                        <li class="flex items-center gap-2"><span class="size-3 rounded-full bg-sold"></span> Terjual</li>
                    </ul>
                    <p class="mt-4 text-xs text-ink-soft">Klik titik untuk membuka detail unit. Posisi titik adalah perkiraan.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
