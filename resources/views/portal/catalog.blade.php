@extends('layouts.public', ['title' => 'Katalog unit'])

@section('content')
    @php $activeFilters = count(array_filter(\Illuminate\Support\Arr::except($filters, 'sort'))); @endphp
    <div class="shell pt-8 sm:pt-10">
        <h1 class="text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">Cari unit sesuai kebutuhan</h1>
        <p class="mt-2 text-ink-soft">Gabungkan filter lokasi blok, tipe, harga, dan ketersediaan.</p>

        <div x-data="{ open: false }" class="mt-6 sm:mt-8">
        <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="filter-unit"
            class="btn btn-secondary w-full justify-between lg:hidden">
            <span class="inline-flex items-center gap-2"><x-icon name="filter" class="size-4" /> Filter
                @if ($activeFilters)<span class="grid size-5 place-items-center rounded-full bg-forest-700 text-[11px] text-white tabular">{{ $activeFilters }}</span>@endif
            </span>
            <x-icon name="chevron-down" class="size-4 transition-transform" ::class="open && 'rotate-180'" />
        </button>
        <form method="GET" id="filter-unit" class="card mt-2 hidden gap-4 p-4 sm:grid-cols-2 lg:mt-0 lg:!grid lg:grid-cols-6 lg:items-end" :class="open && '!grid'">
            <x-field label="Lokasi (blok)" name="block">
                <select name="block" id="block" class="input">
                    <option value="">Semua blok</option>
                    @foreach ($blocks as $b)
                        <option value="{{ $b }}" @selected(($filters['block'] ?? '') === $b)>Blok {{ $b }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Tipe" name="type">
                <select name="type" id="type" class="input">
                    <option value="">Semua tipe</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->id }}" @selected((string) ($filters['type'] ?? '') === (string) $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Ketersediaan" name="stock">
                <select name="stock" id="stock" class="input">
                    <option value="">Ready & indent</option>
                    @foreach (config('sim.unit.stock_status') as $k => $v)
                        <option value="{{ $k }}" @selected(($filters['stock'] ?? '') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Status" name="status">
                <select name="status" id="status" class="input">
                    <option value="">Semua status</option>
                    @foreach (config('sim.unit.sales_status') as $k => $v)
                        <option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Harga maksimal" name="max_price">
                <select name="max_price" id="max_price" class="input">
                    <option value="">Berapa pun</option>
                    @foreach ([150_000_000, 160_000_000, 175_000_000, 200_000_000, 250_000_000] as $p)
                        <option value="{{ $p }}" @selected((string) ($filters['max_price'] ?? '') === (string) $p)>≤ {{ rupiah_short($p) }}</option>
                    @endforeach
                </select>
            </x-field>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <button class="btn btn-primary flex-1"><x-icon name="filter" class="size-4" /> Terapkan</button>
                @if (array_filter($filters))
                    <a href="{{ route('portal.catalog') }}" class="btn btn-ghost" title="Hapus filter"><x-icon name="x" class="size-4" /></a>
                @endif
            </div>
        </form>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink-soft"><strong class="text-ink tabular">{{ $units->total() }}</strong> unit ditemukan</p>
            <form method="GET" class="flex items-center gap-2 text-sm">
                @foreach (\Illuminate\Support\Arr::except($filters, 'sort') as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <label for="sort" class="text-ink-soft">Urutkan</label>
                <select id="sort" name="sort" class="input w-auto py-1.5" data-autosubmit>
                    @foreach (['kode' => 'Blok & nomor', 'harga_naik' => 'Harga termurah', 'harga_turun' => 'Harga termahal', 'progres' => 'Progres tertinggi'] as $k => $v)
                        <option value="{{ $k }}" @selected(($filters['sort'] ?? 'kode') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($units->isEmpty())
            <x-empty class="mt-6" icon="search" title="Tidak ada unit yang cocok" text="Coba longgarkan filter, misalnya pilih semua blok atau semua status.">
                <a href="{{ route('portal.catalog') }}" class="btn btn-secondary mt-4">Hapus semua filter</a>
            </x-empty>
        @else
            <div class="mt-4 grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-4">
                @foreach ($units as $unit)
                    @include('portal.partials.unit-card')
                @endforeach
            </div>
            <div class="mt-8">{{ $units->links() }}</div>
        @endif
    </div>
@endsection
