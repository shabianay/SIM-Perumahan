@extends('layouts.public', ['title' => 'Site plan'])

@push('head')
    @vite('resources/js/siteplan.js')
@endpush

@section('content')
    <div class="shell pt-6 sm:pt-8"
        x-data="siteplan(@js($payload), '{{ route('portal.units.status') }}')">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Pilih kavling di denah</h1>
                <p class="mt-2 text-ink-soft">Klik kavling untuk melihat harga, tipe, dan progresnya. Warna berubah otomatis saat status diperbarui.</p>
            </div>
            <p class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink-soft" role="status" aria-live="polite">
                <span class="relative flex size-2">
                    <span class="absolute inline-flex size-full animate-ping rounded-full bg-avail opacity-60 motion-reduce:hidden"></span>
                    <span class="relative inline-flex size-2 rounded-full bg-avail"></span>
                </span>
                <span x-text="mode === 'realtime' ? 'Terhubung realtime' : (mode === 'polling' ? 'Diperbarui tiap 3 detik' : 'Menyambungkan…')">Menyambungkan…</span>
            </p>
        </div>

        {{-- legenda & filter --}}
        <div class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:mt-6 sm:flex-wrap sm:px-0" role="group" aria-label="Sorot status">
            <button type="button" @click="filter = 'semua'" class="chip border px-3 py-1.5 text-sm" :class="filter === 'semua' ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink'">Semua</button>
            @foreach (['tersedia' => 'bg-avail', 'dipesan' => 'bg-booked', 'terjual' => 'bg-sold'] as $s => $dot)
                <button type="button" @click="filter = filter === '{{ $s }}' ? 'semua' : '{{ $s }}'" class="chip border px-3 py-1.5 text-sm"
                    :class="filter === '{{ $s }}' ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink'" :aria-pressed="filter === '{{ $s }}'">
                    <span class="size-2.5 rounded-sm {{ $dot }}"></span> {{ config("sim.unit.sales_status.$s") }}
                    <span class="tabular opacity-70" x-text="count('{{ $s }}')"></span>
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="card overflow-x-auto p-2 sm:p-3">
                <div class="min-w-[640px]">
                    @include('portal.partials.siteplan-svg', ['units' => $units, 'interactive' => true])
                </div>
            </div>
            <p class="-mt-2 flex items-center gap-1.5 text-xs text-ink-soft lg:hidden"><x-icon name="arrow-right" class="size-3.5" /> Geser denah ke samping, lalu ketuk kavling untuk melihat detail.</p>

            {{-- panel detail --}}
            <aside class="lg:sticky lg:top-24 lg:self-start" aria-live="polite">
                <template x-if="!current">
                    <div class="card card-pad hidden text-center lg:block">
                        <span class="mx-auto grid size-12 place-items-center rounded-full bg-forest-50 text-forest-700"><x-icon name="map" /></span>
                        <p class="mt-3 font-bold">Belum ada kavling dipilih</p>
                        <p class="mt-1 text-sm text-ink-soft">Ketuk salah satu kavling di denah untuk melihat detailnya.</p>
                    </div>
                </template>
                <template x-if="current">
                    <div class="card card-pad max-lg:fixed max-lg:inset-x-3 max-lg:bottom-3 max-lg:z-30 max-lg:max-h-[70vh] max-lg:overflow-y-auto max-lg:shadow-[0_-8px_32px_-8px_rgb(16_40_31/0.3)]"
                        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="max-lg:translate-y-6 opacity-0">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-ink-soft">Kavling</p>
                                <p class="text-3xl font-extrabold tracking-tight" x-text="current.code"></p>
                            </div>
                            <button type="button" class="btn btn-ghost btn-sm" @click="selected = null" aria-label="Tutup detail"><x-icon name="x" class="size-4" /></button>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="chip"
                                :class="{ 'bg-avail-soft text-avail': current.sales_status === 'tersedia', 'bg-booked-soft text-[#8a6208]': current.sales_status === 'dipesan', 'bg-sold-soft text-ink-soft': current.sales_status === 'terjual' }"
                                x-text="current.sales_label"></span>
                            <span class="chip bg-paper-2 text-ink-soft" x-text="current.stock_label"></span>
                        </div>
                        <dl class="mt-4 space-y-3 text-sm sm:mt-5">
                            <div class="flex justify-between gap-4"><dt class="text-ink-soft">Tipe</dt><dd class="font-semibold" x-text="current.type"></dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-ink-soft">Harga</dt><dd class="font-extrabold tabular" x-text="current.price_label"></dd></div>
                            <div>
                                <div class="flex justify-between gap-4"><dt class="text-ink-soft">Progres</dt><dd class="font-semibold tabular" x-text="current.progress + '%'"></dd></div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-paper-2">
                                    <div class="h-full rounded-full transition-all duration-500" :class="current.progress >= 100 ? 'bg-avail' : 'bg-clay-500'" :style="`width:${current.progress}%`"></div>
                                </div>
                            </div>
                        </dl>
                        <a :href="current.url" class="btn btn-primary mt-5 w-full sm:mt-6">Lihat detail unit <x-icon name="arrow-right" class="size-4" /></a>
                    </div>
                </template>

                <div x-show="lastChange" x-cloak x-transition class="mt-3 hidden rounded-xl lg:block border border-clay-100 bg-clay-50 px-4 py-3 text-sm text-clay-700">
                    <strong x-text="lastChange?.code"></strong> baru saja berubah menjadi <strong x-text="lastChange?.label"></strong>.
                </div>
            </aside>
        </div>
    </div>
@endsection
