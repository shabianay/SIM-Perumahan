@extends('layouts.public')

@section('main-class', '')

@section('content')
    {{-- Hero: denah adalah produknya --}}
    <section class="shell grid items-center gap-8 pt-8 pb-12 sm:pt-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-14 lg:pt-16 lg:pb-20">
        <div>
            <h1 class="text-[2.25rem] leading-[1.05] font-extrabold tracking-tight text-balance text-ink sm:text-5xl xl:text-[3.75rem]">
                Cek unit yang masih tersedia, langsung dari denahnya.
            </h1>
            <p class="mt-5 max-w-[34rem] text-base leading-relaxed text-ink-soft sm:text-lg">
                Harga, luas, progres pembangunan, dan status setiap kavling di {{ \App\Models\Setting::get('estate_name') }} diperbarui oleh pengelola dan tampil di sini dalam hitungan detik.
            </p>
            <div class="actions mt-7 sm:mt-8">
                <a href="{{ route('portal.siteplan') }}" class="btn btn-primary btn-lg"><x-icon name="map" /> Buka site plan</a>
                <a href="{{ route('portal.catalog', ['status' => 'tersedia']) }}" class="btn btn-secondary btn-lg">Unit tersedia</a>
            </div>
        </div>

        <figure>
            <a href="{{ route('portal.siteplan') }}" class="group block rounded-3xl border border-line bg-white p-2 shadow-[0_24px_48px_-24px_rgb(16_40_31/0.25)] transition-colors hover:border-forest-300 sm:p-3" aria-label="Buka site plan interaktif">
                @include('portal.partials.siteplan-svg', ['units' => $siteUnits, 'class' => 'h-auto w-full rounded-2xl'])
            </a>
            <figcaption class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 px-1 text-sm text-ink-soft">
                @foreach (['tersedia' => 'bg-avail', 'dipesan' => 'bg-booked', 'terjual' => 'bg-sold'] as $s => $dot)
                    <span class="inline-flex items-center gap-2">
                        <span class="size-2.5 rounded-sm {{ $dot }}"></span>
                        <strong class="font-bold text-ink tabular">{{ $counts[$s] ?? 0 }}</strong> {{ strtolower(config("sim.unit.sales_status.$s")) }}
                    </span>
                @endforeach
                <a href="{{ route('portal.siteplan') }}" class="ml-auto hidden items-center gap-1 font-semibold text-forest-700 hover:text-forest-900 sm:inline-flex">Klik kavling untuk detail <x-icon name="arrow-right" class="size-4" /></a>
            </figcaption>
        </figure>
    </section>

    {{-- Tipe rumah: tabel pembanding, bukan deretan kartu --}}
    <section class="border-y border-line bg-white" aria-labelledby="tipe-rumah">
        <div class="shell py-12 sm:py-16">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="tipe-rumah" class="text-2xl font-extrabold tracking-tight sm:text-3xl">Pilih ukuran yang pas</h2>
                <a href="{{ route('portal.catalog') }}" class="inline-flex items-center gap-1 text-sm font-bold text-forest-700 hover:text-forest-900">Semua unit <x-icon name="arrow-right" class="size-4" /></a>
            </div>

            <div class="mt-6 hidden grid-cols-[minmax(0,2.4fr)_repeat(4,minmax(0,1fr))_auto] gap-6 border-b border-line pb-3 text-xs font-semibold text-ink-soft md:grid">
                <span>Tipe</span><span>Luas tanah</span><span>Luas bangunan</span><span>Kamar</span><span>Harga mulai</span><span class="w-28 text-right">Ketersediaan</span>
            </div>
            <ul class="mt-4 divide-y divide-line border-y border-line md:mt-0 md:border-t-0">
                @foreach ($types as $type)
                    <li>
                        <a href="{{ route('portal.catalog', ['type' => $type->id]) }}" class="group -mx-4 grid gap-x-6 gap-y-3 px-4 py-5 transition-colors hover:bg-forest-50/60 sm:-mx-6 sm:px-6 md:mx-0 md:grid-cols-[minmax(0,2.4fr)_repeat(4,minmax(0,1fr))_auto] md:items-center md:px-0">
                            <div class="min-w-0">
                                <div class="flex items-center justify-between gap-3 md:block">
                                    <h3 class="text-lg font-extrabold tracking-tight group-hover:text-forest-800">{{ $type->name }}</h3>
                                    <span class="md:hidden">
                                        @if ($type->available_count)
                                            <x-badge color="green">{{ $type->available_count }} tersedia</x-badge>
                                        @else
                                            <x-badge>Habis</x-badge>
                                        @endif
                                    </span>
                                </div>
                                <p class="mt-1 line-clamp-2 max-w-[48ch] text-sm leading-relaxed text-ink-soft">{{ $type->description }}</p>
                            </div>
                            <dl class="grid grid-cols-4 gap-3 text-sm md:contents">
                                <div><dt class="text-xs text-ink-soft md:sr-only">Tanah</dt><dd class="font-bold tabular">{{ (float) $type->land_area }} m²</dd></div>
                                <div><dt class="text-xs text-ink-soft md:sr-only">Bangunan</dt><dd class="font-bold tabular">{{ (float) $type->building_area }} m²</dd></div>
                                <div><dt class="text-xs text-ink-soft md:sr-only">Kamar</dt><dd class="font-bold">{{ $type->bedrooms }} KT · {{ $type->bathrooms }} KM</dd></div>
                                <div><dt class="text-xs text-ink-soft md:sr-only">Mulai</dt><dd class="font-bold text-clay-600">{{ $type->min_price ? rupiah_short($type->min_price) : '—' }}</dd></div>
                            </dl>
                            <span class="hidden w-28 items-center justify-end gap-2 md:flex">
                                @if ($type->available_count)
                                    <x-badge color="green">{{ $type->available_count }} tersedia</x-badge>
                                @else
                                    <x-badge>Habis</x-badge>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Unit unggulan: geser di ponsel, grid di layar lebar --}}
    @if ($featured->isNotEmpty())
        <section class="shell py-12 sm:py-16" aria-labelledby="unit-unggulan">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="unit-unggulan" class="text-2xl font-extrabold tracking-tight sm:text-3xl">Unit tersedia dengan progres tertinggi</h2>
                <a href="{{ route('portal.catalog', ['status' => 'tersedia', 'sort' => 'progres']) }}" class="inline-flex items-center gap-1 text-sm font-bold text-forest-700 hover:text-forest-900">Lihat semua <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="-mx-4 mt-6 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-4 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 2xl:grid-cols-6">
                @foreach ($featured as $unit)
                    @include('portal.partials.unit-card', ['cardClass' => 'w-[78%] shrink-0 snap-start sm:w-auto'])
                @endforeach
            </div>
        </section>
    @endif

    {{-- Kenapa portal ini --}}
    <section class="bg-forest-800 text-forest-50" aria-labelledby="kenapa">
        <div class="shell grid gap-8 py-12 sm:py-16 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-14">
            <div>
                <h2 id="kenapa" class="text-2xl font-extrabold tracking-tight text-balance text-white sm:text-3xl">Data yang sama dengan yang dipegang pengelola</h2>
                <p class="mt-3 max-w-md leading-relaxed text-forest-200">Tidak perlu menunggu balasan chat untuk tahu apakah unit masih ada.</p>
            </div>
            <dl class="grid gap-6 sm:grid-cols-2 sm:gap-8">
                @foreach ([['Diperbarui realtime', 'Begitu admin mengubah status, harga, atau progres, perubahan tampil di site plan tanpa muat ulang.'], ['Progres bisa dicek', 'Setiap unit menampilkan persentase pembangunan, foto, dan tanggal pembaruan terakhir.']] as [$t, $d])
                    <div class="border-t border-white/15 pt-4">
                        <dt class="font-bold text-white">{{ $t }}</dt>
                        <dd class="mt-1.5 text-sm leading-relaxed text-forest-200">{{ $d }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endsection
