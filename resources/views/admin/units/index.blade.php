@extends('layouts.app', ['title' => 'Unit & warga'])

@section('content')
    <x-page-header title="Unit & warga" subtitle="Satu sumber data unit untuk portal, tagihan, dan keamanan.">
        <x-slot:actions>
            @can('units.manage')
                <a href="{{ route('admin.units.import') }}" class="btn btn-secondary"><x-icon name="upload" class="size-4" /> Impor Excel</a>
            @endcan
            @can('units.sales')
                <a href="{{ route('admin.units.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Unit baru</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Kelengkapan data per blok (verifikasi sebelum go-live) --}}
    <details class="card mb-5 p-4" @if ($completeness->contains(fn ($c) => $c->with_resident < $c->total)) open @endif>
        <summary class="cursor-pointer text-sm font-bold">Kelengkapan data per blok</summary>
        <div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($completeness as $c)
                @php $pct = $c->total ? round($c->with_resident / $c->total * 100) : 0; @endphp
                <div class="rounded-xl border border-line p-3">
                    <p class="text-sm font-bold">Blok {{ $c->block }}</p>
                    <p class="mt-1 text-xs text-ink-soft">{{ $c->with_resident }}/{{ $c->total }} unit terjual punya data penghuni</p>
                    <x-progress :value="$pct" size="sm" class="mt-2" />
                    <p class="mt-2 text-xs text-ink-soft">{{ $c->with_account }} unit punya akun aplikasi</p>
                </div>
            @endforeach
        </div>
    </details>

    <form method="GET" class="filters mb-4">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-soft" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode unit atau nama penghuni" class="input pl-9">
        </div>
        <select name="blok" class="input w-auto" aria-label="Blok"><option value="">Semua blok</option>@foreach ($blocks as $b)<option value="{{ $b }}" @selected(request('blok') === $b)>Blok {{ $b }}</option>@endforeach</select>
        <select name="status" class="input w-auto" aria-label="Status jual"><option value="">Status jual</option>@foreach (config('sim.unit.sales_status') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="huni" class="input w-auto" aria-label="Status huni"><option value="">Status huni</option>@foreach (config('sim.unit.occupancy_status') as $k => $v)<option value="{{ $k }}" @selected(request('huni') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Unit</th><th>Tipe</th><th>Status</th><th>Huni</th><th>Pemilik / penyewa</th><th class="text-right">Kendaraan</th><th class="text-right">Harga</th></tr></thead>
            <tbody>
                @forelse ($units as $u)
                    <tr class="cursor-pointer" data-href="{{ route('admin.units.show', $u) }}">
                        <td><a href="{{ route('admin.units.show', $u) }}" class="font-bold text-forest-700">{{ $u->code }}</a></td>
                        <td class="whitespace-nowrap">{{ $u->houseType->name }}</td>
                        <td><x-status :status="$u->sales_status" /></td>
                        <td class="whitespace-nowrap text-ink-soft">{{ $u->occupancyLabel() }}</td>
                        <td>
                            {{ $u->owner?->name ?? '—' }}
                            @if ($u->tenant)<span class="block text-xs text-ink-soft">Penyewa: {{ $u->tenant->name }}</span>@endif
                        </td>
                        <td class="text-right tabular">{{ $u->vehicles_count ?: '—' }}</td>
                        <td class="text-right whitespace-nowrap tabular">{{ rupiah_short($u->price) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-ink-soft">Tidak ada unit yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $units->links() }}</div>
@endsection
