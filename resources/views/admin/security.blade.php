@extends('layouts.app', ['title' => 'Cek penghuni'])

@section('content')
    <div class="max-w-2xl">
        <x-page-header title="Cek penghuni & kendaraan" subtitle="Ketik nomor polisi, nomor unit, atau nama penghuni." />
        <form method="GET" class="relative">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
            <input type="search" name="q" value="{{ $q }}" autofocus autocomplete="off" placeholder="mis. B 1234 XYZ, A-01, atau Budi" class="input py-4 pl-12 text-lg">
        </form>

        @if (mb_strlen($q) >= 2)
            <section class="mt-6" aria-labelledby="kendaraan">
                <h2 id="kendaraan" class="section-title">Kendaraan</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($vehicles as $v)
                        <div class="card flex items-center justify-between gap-3 p-4">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-lg bg-forest-50 text-forest-700"><x-icon name="car" /></span>
                                <div><p class="text-lg font-extrabold tracking-wide">{{ $v->plate_number }}</p><p class="text-xs text-ink-soft">{{ $v->typeLabel() }} · {{ $v->brand }} {{ $v->color }}</p></div>
                            </div>
                            <span class="rounded-lg bg-forest-700 px-3 py-1.5 font-bold text-white">{{ $v->unit->code }}</span>
                        </div>
                    @empty
                        <p class="card p-4 text-sm text-ink-soft">Tidak ada kendaraan terdaftar dengan nomor itu. <strong class="text-red-700">Kendaraan bukan milik penghuni.</strong></p>
                    @endforelse
                </div>
            </section>

            <section class="mt-6" aria-labelledby="unit">
                <h2 id="unit" class="section-title">Unit & penghuni</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($units as $u)
                        <div class="card p-4">
                            <div class="flex items-center justify-between"><p class="text-lg font-extrabold">{{ $u->code }}</p><x-badge>{{ $u->occupancyLabel() }}</x-badge></div>
                            <ul class="mt-2 text-sm">
                                @foreach ($u->residents as $r)<li>{{ $r->name }} <span class="text-xs text-ink-soft">· {{ $r->relationLabel() }}</span></li>@endforeach
                            </ul>
                            @if ($u->vehicles->isNotEmpty())
                                <p class="mt-2 text-xs text-ink-soft">Kendaraan: {{ $u->vehicles->pluck('plate_number')->implode(', ') }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="card p-4 text-sm text-ink-soft">Tidak ada unit atau penghuni yang cocok.</p>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
@endsection
