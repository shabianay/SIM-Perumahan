@extends('layouts.app', ['title' => 'Kas lingkungan'])

@section('content')
    <x-page-header title="Kas lingkungan" :subtitle="$report['label']">
        <x-slot:actions>
            <form method="GET"><input type="month" name="bulan" value="{{ $report['month'] }}" max="{{ now()->format('Y-m') }}" class="input w-auto py-2" data-autosubmit aria-label="Bulan"></form>
            <a href="{{ route('cash.report.pdf', ['bulan' => $report['month']]) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> PDF</a>
        </x-slot:actions>
    </x-page-header>

    <details class="card mb-6 p-4 sm:p-5" @if ($errors->any()) open @endif x-data="{ type: '{{ old('type', 'keluar') }}' }">
        <summary class="cursor-pointer font-bold text-forest-700">+ Catat transaksi kas</summary>
        <form method="POST" action="{{ route('admin.cash.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <x-field label="Jenis" name="type">
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer"><input type="radio" name="type" value="keluar" x-model="type" class="peer sr-only"><span class="block rounded-xl border border-line px-3 py-2.5 text-center text-sm font-semibold peer-checked:border-clay-500 peer-checked:bg-clay-50 peer-checked:text-clay-700">Pengeluaran</span></label>
                    <label class="cursor-pointer"><input type="radio" name="type" value="masuk" x-model="type" class="peer sr-only"><span class="block rounded-xl border border-line px-3 py-2.5 text-center text-sm font-semibold peer-checked:border-forest-600 peer-checked:bg-forest-50 peer-checked:text-forest-800">Pemasukan</span></label>
                </div>
            </x-field>
            <x-field label="Kategori" name="category">
                <select id="category" name="category" class="input">
                    <template x-for="c in (type === 'masuk' ? @js(config('sim.cash_categories.masuk')) : @js(config('sim.cash_categories.keluar')))" :key="c"><option :value="c" x-text="c"></option></template>
                </select>
            </x-field>
            <x-field label="Jumlah (Rp)" name="amount"><input id="amount" type="number" name="amount" min="1" value="{{ old('amount') }}" class="input" required></x-field>
            <x-field label="Tanggal" name="transaction_date"><input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="input" required></x-field>
            <x-field label="Keterangan" name="description"><input id="description" name="description" value="{{ old('description') }}" class="input" required></x-field>
            <x-field label="Bukti (foto/PDF)" name="proof" hint="Wajib untuk pengeluaran."><input type="file" id="proof" name="proof" accept="image/*,application/pdf" class="block w-full text-sm" :required="type === 'keluar'"></x-field>
            <div class="sm:col-span-2 lg:col-span-3"><button class="btn btn-primary">Simpan transaksi</button></div>
        </form>
    </details>

    @include('cash.summary', ['detailed' => true])

    @php $manual = $report['transactions']->whereNull('payment_id'); @endphp
    @if ($manual->isNotEmpty())
        <details class="mt-6 text-sm">
            <summary class="cursor-pointer font-semibold text-ink-soft">Hapus transaksi manual yang salah catat</summary>
            <ul class="mt-2 divide-y divide-line rounded-xl border border-line bg-white">
                @foreach ($manual as $tx)
                    <li class="flex items-center justify-between gap-3 px-4 py-2">
                        <span>{{ tanggal($tx->transaction_date, 'j M') }} · {{ $tx->description }} · {{ rupiah($tx->amount) }}</span>
                        <form method="POST" action="{{ route('admin.cash.destroy', $tx) }}" x-data="confirmSubmit('Hapus transaksi ini? Tindakan tercatat di log audit.')" @submit="submit">@csrf @method('DELETE')<button class="text-xs font-semibold text-red-700 hover:underline">Hapus</button></form>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
@endsection
