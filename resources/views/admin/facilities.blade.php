@extends('layouts.app', ['title' => 'Fasilitas'])

@section('content')
    <x-page-header title="Fasilitas & reservasi" />
    <div class="grid gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">
        <div class="space-y-3">
            @foreach ($facilities as $f)
                <form method="POST" action="{{ route('admin.facilities.update', $f) }}" class="card card-pad space-y-2">
                    @csrf @method('PUT')
                    <div class="flex items-center justify-between"><p class="font-bold">{{ $f->name }}</p><x-badge>{{ $f->reservations_count }} jadwal</x-badge></div>
                    <input name="name" value="{{ $f->name }}" class="input" aria-label="Nama">
                    <input name="description" value="{{ $f->description }}" class="input" placeholder="Deskripsi" aria-label="Deskripsi">
                    <div class="flex items-center gap-3">
                        <input name="capacity" type="number" value="{{ $f->capacity }}" class="input w-28" placeholder="Kapasitas" aria-label="Kapasitas">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($f->is_active) class="rounded"> Aktif</label>
                        <button class="btn btn-secondary btn-sm ml-auto">Simpan</button>
                    </div>
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.facilities.store') }}" class="card card-pad space-y-2 border-dashed">
                @csrf
                <p class="font-bold">Tambah fasilitas</p>
                <input name="name" class="input" placeholder="Nama fasilitas" required aria-label="Nama">
                <input name="capacity" type="number" class="input" placeholder="Kapasitas" aria-label="Kapasitas">
                <button class="btn btn-primary btn-sm">Tambah</button>
            </form>
        </div>
        <div class="table-wrap h-fit">
            <table class="table">
                <thead><tr><th>Waktu</th><th>Fasilitas</th><th>Keperluan</th><th>Pemohon</th><th></th></tr></thead>
                <tbody>
                    @forelse ($reservations as $r)
                        <tr @class(['opacity-50' => $r->status === 'dibatalkan'])>
                            <td class="whitespace-nowrap">{{ tanggal($r->start_at, 'D, j M') }}<span class="block text-xs text-ink-soft tabular">{{ $r->start_at->format('H:i') }}–{{ $r->end_at->format('H:i') }}</span></td>
                            <td>{{ $r->facility->name }}</td>
                            <td>{{ $r->purpose }}</td>
                            <td>{{ $r->user->name }}<span class="block text-xs text-ink-soft">{{ $r->unit?->code }}</span></td>
                            <td class="text-right">
                                @if ($r->status === 'disetujui' && $r->end_at->isFuture())
                                    <form method="POST" action="{{ route('admin.reservations.cancel', $r) }}" x-data="confirmSubmit('Batalkan reservasi ini?')" @submit="submit">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Batalkan</button></form>
                                @else
                                    <x-badge>{{ $r->status === 'dibatalkan' ? 'Dibatalkan' : 'Selesai' }}</x-badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-ink-soft">Belum ada reservasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
