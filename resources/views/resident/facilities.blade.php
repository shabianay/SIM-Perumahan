@extends('layouts.app', ['title' => 'Fasilitas'])

@section('content')
    <x-page-header title="Reservasi fasilitas" subtitle="Pinjam balai warga atau lapangan. Jadwal yang bentrok otomatis ditolak." />

    <div class="grid gap-6 lg:grid-cols-[380px_minmax(0,1fr)]">
        <form method="POST" action="{{ route('resident.facilities.store') }}" class="card card-pad h-fit space-y-4">
            @csrf
            <h2 class="section-title">Ajukan reservasi</h2>
            <x-field label="Fasilitas" name="facility_id">
                <select id="facility_id" name="facility_id" class="input" required>
                    @foreach ($facilities as $f)
                        <option value="{{ $f->id }}" @selected(old('facility_id') == $f->id)>{{ $f->name }}{{ $f->capacity ? ' (±'.$f->capacity.' orang)' : '' }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Tanggal" name="date">
                <input type="date" id="date" name="date" value="{{ old('date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="input" required>
            </x-field>
            <div class="grid grid-cols-2 gap-3">
                <x-field label="Mulai" name="start"><input type="time" id="start" name="start" value="{{ old('start', '16:00') }}" class="input" required></x-field>
                <x-field label="Selesai" name="end"><input type="time" id="end" name="end" value="{{ old('end', '18:00') }}" class="input" required></x-field>
            </div>
            <x-field label="Keperluan" name="purpose">
                <input id="purpose" name="purpose" value="{{ old('purpose') }}" class="input" placeholder="mis. Arisan Blok A" required>
            </x-field>
            <button class="btn btn-primary w-full">Ajukan</button>
        </form>

        <div class="space-y-6">
            <section>
                <h2 class="section-title">Jadwal terpakai</h2>
                <div class="table-wrap mt-3">
                    <table class="table">
                        <thead><tr><th>Waktu</th><th>Fasilitas</th><th>Keperluan</th><th>Unit</th></tr></thead>
                        <tbody>
                            @forelse ($upcoming as $r)
                                <tr>
                                    <td class="whitespace-nowrap">{{ tanggal($r->start_at, 'D, j M') }}<br><span class="text-xs text-ink-soft tabular">{{ $r->start_at->format('H:i') }}–{{ $r->end_at->format('H:i') }}</span></td>
                                    <td>{{ $r->facility->name }}</td>
                                    <td>{{ $r->purpose }}</td>
                                    <td>{{ $r->unit?->code }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-ink-soft">Belum ada jadwal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            @if ($mine->isNotEmpty())
                <section>
                    <h2 class="section-title">Reservasi saya</h2>
                    <ul class="list-card mt-3">
                        @foreach ($mine as $r)
                            <li class="flex items-center justify-between gap-3 p-4 sm:px-5">
                                <div>
                                    <p class="font-semibold">{{ $r->facility->name }} · {{ $r->purpose }}</p>
                                    <p class="text-xs text-ink-soft">{{ tanggal($r->start_at, 'l, j M Y H:i') }}–{{ $r->end_at->format('H:i') }}</p>
                                </div>
                                @if ($r->status === 'disetujui' && $r->start_at->isFuture())
                                    <form method="POST" action="{{ route('resident.facilities.cancel', $r) }}" x-data="confirmSubmit('Batalkan reservasi ini?')" @submit="submit">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">Batalkan</button>
                                    </form>
                                @else
                                    <x-badge>{{ $r->status === 'dibatalkan' ? 'Dibatalkan' : 'Selesai' }}</x-badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection
