@extends('layouts.app', ['title' => 'Tipe rumah & tarif'])

@section('content')
    <x-page-header title="Tipe rumah & tarif IPL" subtitle="Tarif IPL per tipe dipakai saat tagihan bulanan dibuat. Perubahan berlaku untuk tagihan berikutnya." />
    @php $fields = [['name', 'Nama', 'text'], ['land_area', 'Luas tanah (m²)', 'number'], ['building_area', 'Luas bangunan (m²)', 'number'], ['bedrooms', 'Kamar tidur', 'number'], ['bathrooms', 'Kamar mandi', 'number'], ['ipl_amount', 'Tarif IPL / bulan (Rp)', 'number']]; @endphp
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($types as $t)
            <form method="POST" action="{{ route('admin.house-types.update', $t) }}" class="card card-pad space-y-3">
                @csrf @method('PUT')
                <div class="flex items-center justify-between"><p class="text-lg font-bold">{{ $t->name }}</p><x-badge>{{ $t->units_count }} unit</x-badge></div>
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($fields as [$f, $l, $type])
                        <label class="text-xs font-medium text-ink-soft">{{ $l }}<input type="{{ $type }}" name="{{ $f }}" value="{{ $f === 'land_area' || $f === 'building_area' ? (float) $t->$f : $t->$f }}" step="any" class="input mt-1" required></label>
                    @endforeach
                </div>
                <label class="block text-xs font-medium text-ink-soft">Deskripsi (tampil di portal)<textarea name="description" rows="2" class="input mt-1">{{ $t->description }}</textarea></label>
                <button class="btn btn-secondary btn-sm">Simpan</button>
            </form>
        @endforeach
        <form method="POST" action="{{ route('admin.house-types.store') }}" class="card card-pad space-y-3 border-dashed">
            @csrf
            <p class="text-lg font-bold">Tipe baru</p>
            <div class="grid grid-cols-2 gap-3">
                @foreach ($fields as [$f, $l, $type])
                    <label class="text-xs font-medium text-ink-soft">{{ $l }}<input type="{{ $type }}" name="{{ $f }}" step="any" class="input mt-1" required></label>
                @endforeach
            </div>
            <textarea name="description" rows="2" class="input" placeholder="Deskripsi" aria-label="Deskripsi"></textarea>
            <button class="btn btn-primary btn-sm">Tambah tipe</button>
        </form>
    </div>
@endsection
