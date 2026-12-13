@extends('layouts.app', ['title' => 'Unit saya'])

@section('content')
    <x-page-header :title="'Unit '.$unit->code" :subtitle="$unit->houseType->name.' · '.$unit->houseType->areaLabel()" />

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card card-pad">
            <h2 class="section-title">Penghuni</h2>
            <ul class="mt-4 divide-y divide-line">
                @foreach ($unit->residents->sortBy(fn ($r) => ['pemilik' => 0, 'penyewa' => 1, 'keluarga' => 2][$r->relation]) as $r)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold">{{ $r->name }}</p>
                            <p class="text-xs text-ink-soft">{{ $r->relationLabel() }}@if ($r->is_primary) · penanggung jawab tagihan @endif</p>
                        </div>
                        @if ($r->user_id)
                            <x-badge color="green">Punya akun</x-badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
        <section class="card card-pad">
            <h2 class="section-title">Kendaraan terdaftar</h2>
            <p class="mt-1 text-sm text-ink-soft">Dipakai petugas keamanan untuk memverifikasi penghuni di gerbang.</p>
            <ul class="mt-4 divide-y divide-line">
                @forelse ($unit->vehicles as $v)
                    <li class="flex items-center gap-3 py-3">
                        <span class="grid size-9 place-items-center rounded-lg bg-paper-2 text-ink-soft"><x-icon name="car" class="size-4" /></span>
                        <div>
                            <p class="font-bold tracking-wide">{{ $v->plate_number }}</p>
                            <p class="text-xs text-ink-soft">{{ $v->typeLabel() }} · {{ $v->brand }} {{ $v->color ? '· '.$v->color : '' }}</p>
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-sm text-ink-soft">Belum ada kendaraan terdaftar.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <p class="mt-6 rounded-xl bg-paper-2 px-4 py-3 text-sm text-ink-soft">
        Ada data yang tidak sesuai? <a href="{{ route('resident.tickets.create') }}" class="font-semibold text-forest-700 underline">Laporkan ke pengurus</a> dengan kategori "Lainnya".
    </p>
@endsection
