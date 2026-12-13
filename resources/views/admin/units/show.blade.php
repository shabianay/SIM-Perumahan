@extends('layouts.app', ['title' => 'Unit '.$unit->code])

@section('content')
    @php $canSales = auth()->user()->can('units.sales'); $canManage = auth()->user()->can('units.manage'); @endphp
    <x-page-header :title="'Unit '.$unit->code" :subtitle="$unit->houseType->name.' · '.$unit->houseType->areaLabel()" :back="route('admin.units.index')">
        <x-slot:actions>
            <x-status :status="$unit->sales_status" size="lg" />
            <a href="{{ route('portal.unit', $unit->code) }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="external" class="size-3.5" /> Lihat di portal</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <div class="space-y-6">
            {{-- Penghuni --}}
            <section class="card card-pad" aria-labelledby="penghuni">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="penghuni" class="section-title">Penghuni</h2>
                    @if ($canManage)
                        <form method="POST" action="{{ route('admin.units.occupancy', $unit) }}" class="flex items-center gap-2">
                            @csrf @method('PUT')
                            <label for="occupancy_status" class="text-sm text-ink-soft">Status huni</label>
                            <select id="occupancy_status" name="occupancy_status" class="input w-auto py-1.5" data-autosubmit>
                                @foreach (config('sim.unit.occupancy_status') as $k => $v)<option value="{{ $k }}" @selected($unit->occupancy_status === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </form>
                    @else
                        <x-badge>{{ $unit->occupancyLabel() }}</x-badge>
                    @endif
                </div>

                <ul class="mt-4 divide-y divide-line">
                    @forelse ($unit->residents->sortBy(fn ($r) => ['pemilik' => 0, 'penyewa' => 1, 'keluarga' => 2][$r->relation] ?? 3) as $r)
                        <li class="py-3" x-data="{ edit: false }">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-semibold">{{ $r->name }}
                                        @if ($r->is_primary)<x-badge color="clay" class="ml-1">Penanggung jawab</x-badge>@endif
                                    </p>
                                    <p class="text-xs text-ink-soft">{{ $r->relationLabel() }}{{ $r->phone ? ' · +'.$r->phone : '' }}{{ $r->maskedNik() ? ' · NIK '.$r->maskedNik() : '' }}</p>
                                </div>
                                @if ($canManage)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($r->user_id)
                                            <x-badge color="green">Akun aktif</x-badge>
                                            <form method="POST" action="{{ route('admin.residents.revoke', $r) }}" x-data="confirmSubmit('Cabut akses aplikasi {{ $r->name }}?')" @submit="submit">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">Cabut akses</button></form>
                                        @elseif ($r->phone && $r->relation !== 'keluarga')
                                            <form method="POST" action="{{ route('admin.residents.grant', $r) }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="key" class="size-3.5" /> Beri akses aplikasi</button></form>
                                        @endif
                                        <button type="button" class="btn btn-ghost btn-sm" @click="edit = !edit"><x-icon name="pencil" class="size-3.5" /> Ubah</button>
                                    </div>
                                @endif
                            </div>
                            @if ($canManage)
                                <form x-show="edit" x-cloak method="POST" action="{{ route('admin.residents.update', $r) }}" class="mt-3 grid gap-3 rounded-xl bg-paper p-3 sm:grid-cols-2">
                                    @csrf @method('PUT')
                                    <input name="name" value="{{ $r->name }}" class="input" required aria-label="Nama">
                                    <input name="phone" value="{{ $r->phone }}" class="input" placeholder="Nomor HP" aria-label="Nomor HP">
                                    <select name="relation" class="input" aria-label="Hubungan">@foreach (config('sim.resident_relations') as $k => $v)<option value="{{ $k }}" @selected($r->relation === $k)>{{ $v }}</option>@endforeach</select>
                                    <input name="nik" class="input" inputmode="numeric" maxlength="16" placeholder="NIK (kosongkan bila tidak diubah)" aria-label="NIK">
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_primary" value="1" @checked($r->is_primary) class="rounded"> Penanggung jawab tagihan</label>
                                    <div class="flex justify-end gap-2">
                                        <button class="btn btn-primary btn-sm">Simpan</button>
                                    </div>
                                </form>
                                <form x-show="edit" x-cloak method="POST" action="{{ route('admin.residents.destroy', $r) }}" class="mt-2 text-right" x-data="confirmSubmit('Hapus {{ $r->name }} dari unit ini?')" @submit="submit">
                                    @csrf @method('DELETE')<button class="text-xs font-semibold text-red-700 hover:underline">Hapus penghuni</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="py-4 text-sm text-ink-soft">Belum ada data penghuni.</li>
                    @endforelse
                </ul>

                @if ($canManage)
                    <details class="mt-3 rounded-xl border border-dashed border-line p-3" @if ($errors->hasAny(['name', 'relation', 'phone', 'nik'])) open @endif>
                        <summary class="cursor-pointer text-sm font-bold text-forest-700">+ Tambah penghuni</summary>
                        <form method="POST" action="{{ route('admin.residents.store', $unit) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                            @csrf
                            <x-field name="name"><input name="name" value="{{ old('name') }}" class="input" placeholder="Nama lengkap" required></x-field>
                            <x-field name="relation"><select name="relation" class="input">@foreach (config('sim.resident_relations') as $k => $v)<option value="{{ $k }}" @selected(old('relation') === $k)>{{ $v }}</option>@endforeach</select></x-field>
                            <x-field name="phone"><input name="phone" value="{{ old('phone') }}" class="input" placeholder="Nomor HP (untuk login OTP)"></x-field>
                            <x-field name="nik"><input name="nik" value="{{ old('nik') }}" class="input" inputmode="numeric" maxlength="16" placeholder="NIK (opsional, terenkripsi)"></x-field>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_primary" value="1" class="rounded"> Penanggung jawab tagihan</label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="grant_access" value="1" class="rounded"> Langsung beri akses aplikasi</label>
                            <div class="sm:col-span-2"><button class="btn btn-primary btn-sm">Tambah</button></div>
                        </form>
                    </details>
                @endif
            </section>

            {{-- Kendaraan --}}
            <section class="card card-pad" aria-labelledby="kendaraan">
                <h2 id="kendaraan" class="section-title">Kendaraan</h2>
                <ul class="mt-3 divide-y divide-line">
                    @forelse ($unit->vehicles as $v)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 place-items-center rounded-lg bg-paper-2 text-ink-soft"><x-icon name="car" class="size-4" /></span>
                                <div><p class="font-bold tracking-wide">{{ $v->plate_number }}</p><p class="text-xs text-ink-soft">{{ $v->typeLabel() }} · {{ $v->brand }} {{ $v->color }}</p></div>
                            </div>
                            @if ($canManage)
                                <form method="POST" action="{{ route('admin.vehicles.destroy', $v) }}" x-data="confirmSubmit('Hapus kendaraan {{ $v->plate_number }}?')" @submit="submit">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" aria-label="Hapus"><x-icon name="trash" class="size-4" /></button></form>
                            @endif
                        </li>
                    @empty
                        <li class="py-3 text-sm text-ink-soft">Belum ada kendaraan.</li>
                    @endforelse
                </ul>
                @if ($canManage)
                    <form method="POST" action="{{ route('admin.vehicles.store', $unit) }}" class="mt-3 grid gap-2 sm:grid-cols-[1fr_110px_1fr_1fr_auto]">
                        @csrf
                        <input name="plate_number" class="input uppercase" placeholder="B 1234 XYZ" required aria-label="Nomor polisi">
                        <select name="type" class="input" aria-label="Jenis">@foreach (config('sim.vehicle_types') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        <input name="brand" class="input" placeholder="Merek" aria-label="Merek">
                        <input name="color" class="input" placeholder="Warna" aria-label="Warna">
                        <button class="btn btn-secondary">Tambah</button>
                    </form>
                @endif
            </section>

            {{-- Tagihan --}}
            <section aria-labelledby="tagihan">
                <h2 id="tagihan" class="section-title">Tagihan terakhir</h2>
                <div class="table-wrap mt-3">
                    <table class="table">
                        <thead><tr><th>Periode</th><th class="text-right">Jumlah</th><th>Jatuh tempo</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($bills as $bill)
                                <tr>
                                    <td>@can('bills.manage')<a href="{{ route('admin.bills.show', $bill) }}" class="font-semibold text-forest-700">{{ $bill->periodLabel() }}</a>@else{{ $bill->periodLabel() }}@endcan</td>
                                    <td class="text-right tabular">{{ rupiah($bill->amount) }}</td>
                                    <td class="text-ink-soft">{{ tanggal($bill->due_date) }}</td>
                                    <td>@include('partials.bill-status')</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-ink-soft">Belum ada tagihan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            {{-- Penjualan & portal (super admin) --}}
            <section class="card card-pad" aria-labelledby="penjualan">
                <h2 id="penjualan" class="section-title">Data portal & penjualan</h2>
                <p class="mt-1 text-xs text-ink-soft">Terakhir diubah {{ $unit->updated_at->diffForHumans() }}{{ $unit->editor ? ' oleh '.$unit->editor->name : '' }}.</p>
                @if ($canSales)
                    <form method="POST" action="{{ route('admin.units.sales', $unit) }}" class="mt-4 space-y-3">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-2 gap-3">
                            <x-field label="Status" name="sales_status"><select id="sales_status" name="sales_status" class="input">@foreach (config('sim.unit.sales_status') as $k => $v)<option value="{{ $k }}" @selected($unit->sales_status === $k)>{{ $v }}</option>@endforeach</select></x-field>
                            <x-field label="Ketersediaan" name="stock_status"><select id="stock_status" name="stock_status" class="input">@foreach (config('sim.unit.stock_status') as $k => $v)<option value="{{ $k }}" @selected($unit->stock_status === $k)>{{ $v }}</option>@endforeach</select></x-field>
                        </div>
                        <x-field label="Harga (Rp)" name="price"><input id="price" type="number" name="price" min="0" step="1000000" value="{{ $unit->price }}" class="input tabular" required></x-field>
                        <x-field label="Tipe rumah" name="house_type_id"><select id="house_type_id" name="house_type_id" class="input">@foreach ($types as $t)<option value="{{ $t->id }}" @selected($unit->house_type_id === $t->id)>{{ $t->name }}</option>@endforeach</select></x-field>
                        <details class="rounded-xl bg-paper p-3 text-sm">
                            <summary class="cursor-pointer font-semibold">Posisi di peta & site plan</summary>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <input name="latitude" value="{{ $unit->latitude }}" class="input" placeholder="Latitude" aria-label="Latitude">
                                <input name="longitude" value="{{ $unit->longitude }}" class="input" placeholder="Longitude" aria-label="Longitude">
                                @foreach (['plan_x' => 'X', 'plan_y' => 'Y', 'plan_w' => 'Lebar', 'plan_h' => 'Tinggi'] as $f => $l)
                                    <label class="text-xs text-ink-soft">{{ $l }} denah<input type="number" name="{{ $f }}" value="{{ $unit->$f }}" class="input mt-1"></label>
                                @endforeach
                            </div>
                        </details>
                        <x-field label="Catatan internal" name="notes"><textarea id="notes" name="notes" rows="2" class="input">{{ $unit->notes }}</textarea></x-field>
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked($unit->is_published) class="rounded"> Tampilkan di portal publik</label>
                        <button class="btn btn-primary w-full">Simpan & perbarui portal</button>
                    </form>
                @else
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-soft">Harga</dt><dd class="font-bold tabular">{{ rupiah($unit->price) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-soft">Ketersediaan</dt><dd>{{ $unit->stockLabel() }}</dd></div>
                    </dl>
                @endif
            </section>

            {{-- Progres pembangunan --}}
            <section class="card card-pad" aria-labelledby="progres">
                <div class="flex items-baseline justify-between">
                    <h2 id="progres" class="section-title">Progres pembangunan</h2>
                    <span class="text-2xl font-extrabold tabular">{{ $unit->construction_progress }}%</span>
                </div>
                <x-progress :value="$unit->construction_progress" class="mt-3" />
                @if ($canSales)
                    <form method="POST" action="{{ route('admin.units.progress', $unit) }}" enctype="multipart/form-data" class="mt-4 space-y-3 rounded-xl bg-paper p-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <x-field label="Persentase" name="percent"><input id="percent" type="number" name="percent" min="0" max="100" value="{{ $unit->construction_progress }}" class="input" required></x-field>
                            <x-field label="Tanggal" name="reported_at"><input id="reported_at" type="date" name="reported_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="input" required></x-field>
                        </div>
                        <input name="note" class="input" placeholder="Keterangan, mis. Atap terpasang" aria-label="Keterangan">
                        <x-field name="photo"><input type="file" name="photo" accept="image/*" class="block w-full text-sm" aria-label="Foto progres"></x-field>
                        <button class="btn btn-secondary w-full">Catat progres</button>
                    </form>
                @endif
                <ol class="mt-4 space-y-3 text-sm">
                    @foreach ($unit->constructionUpdates->take(6) as $up)
                        <li class="flex gap-3">
                            @if ($up->photo_path)
                                <img src="{{ Storage::url($up->photo_path) }}" alt="" class="size-12 rounded-lg object-cover">
                            @endif
                            <div><span class="font-bold tabular">{{ $up->percent }}%</span> {{ $up->note }}<br><span class="text-xs text-ink-soft">{{ tanggal($up->reported_at) }} · {{ $up->user?->name }}</span></div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Riwayat perubahan --}}
            <section class="card card-pad" aria-labelledby="riwayat">
                <h2 id="riwayat" class="section-title">Riwayat perubahan</h2>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse ($unit->histories->take(15) as $h)
                        <li>
                            <p><span class="font-semibold">{{ $h->fieldLabel() }}</span>: {{ $h->formatValue($h->old_value) }} → <span class="font-semibold">{{ $h->formatValue($h->new_value) }}</span></p>
                            <p class="text-xs text-ink-soft">{{ $h->user?->name ?? 'Sistem' }} · {{ tanggal($h->created_at, 'j M Y H:i') }}</p>
                        </li>
                    @empty
                        <li class="text-ink-soft">Belum ada perubahan tercatat.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
