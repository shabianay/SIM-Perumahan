@extends('layouts.app', ['title' => 'IPL '.$bill->periodLabel()])

@section('content')
    <div class="max-w-xl">
        <x-page-header :title="'IPL '.$bill->periodLabel()" :subtitle="$bill->number" :back="route('resident.bills.index')" />

        @if (request('lunas') && $bill->isPaid())
            <div class="mb-5 rounded-2xl bg-forest-700 p-5 text-center text-white" role="status">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-white/15"><x-icon name="check" class="size-6" /></span>
                <p class="mt-3 text-lg font-bold">Pembayaran berhasil</p>
                <p class="text-sm text-forest-100">Status lunas tercatat otomatis.</p>
            </div>
        @endif

        <div class="card card-pad">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-ink-soft">Jumlah tagihan</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight tabular">{{ rupiah($bill->amount) }}</p>
                </div>
                @include('partials.bill-status')
            </div>
            <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-line pt-4 text-sm">
                <div><dt class="text-ink-soft">Unit</dt><dd class="font-semibold">{{ $bill->unit->code }}</dd></div>
                <div><dt class="text-ink-soft">Jatuh tempo</dt><dd class="font-semibold">{{ tanggal($bill->due_date, 'j F Y') }}</dd></div>
                @if ($bill->isPaid())
                    <div><dt class="text-ink-soft">Dibayar</dt><dd class="font-semibold">{{ tanggal($bill->paid_at, 'j F Y, H:i') }}</dd></div>
                    <div><dt class="text-ink-soft">Metode</dt><dd class="font-semibold">{{ $bill->paidPayment?->methodLabel() }}</dd></div>
                @endif
            </dl>
            @if ($bill->isPaid() && $bill->paidPayment)
                <div class="actions mt-5">
                    <a href="{{ route('receipts.show', $bill->paidPayment) }}" class="btn btn-primary"><x-icon name="download" class="size-4" /> Unduh kuitansi</a>
                    <a href="{{ route('receipts.show', [$bill->paidPayment, 'lihat' => 1]) }}" target="_blank" class="btn btn-secondary">Lihat</a>
                </div>
            @endif
        </div>

        @unless ($bill->isPaid())
            @if ($pending)
                <a href="{{ route('resident.payments.show', $pending) }}" class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-booked/40 bg-booked-soft px-4 py-3 text-sm font-semibold text-[#7a5507]">
                    <span>Ada kode bayar {{ $pending->methodLabel() }} yang masih berlaku.</span>
                    <span class="inline-flex items-center gap-1">Lanjutkan <x-icon name="arrow-right" class="size-4" /></span>
                </a>
            @endif

            {{-- Langkah 2: pilih metode --}}
            <form method="POST" action="{{ route('resident.bills.pay', $bill) }}" class="card card-pad mt-4" x-data="{ method: '{{ old('method', 'qris') }}' }">
                @csrf
                <h2 class="section-title">Pilih cara bayar</h2>
                <div class="mt-4 space-y-2.5">
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 transition" :class="method === 'qris' ? 'border-forest-600 bg-forest-50' : 'border-line'">
                        <input type="radio" name="method" value="qris" x-model="method" class="size-4 text-forest-700 focus:ring-forest-500">
                        <x-icon name="qr" class="size-6 text-forest-700" />
                        <span><span class="block font-bold">QRIS</span><span class="text-xs text-ink-soft">Scan dari m-banking atau dompet digital apa pun</span></span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 transition" :class="method === 'va' ? 'border-forest-600 bg-forest-50' : 'border-line'">
                        <input type="radio" name="method" value="va" x-model="method" class="size-4 text-forest-700 focus:ring-forest-500">
                        <x-icon name="bank" class="size-6 text-forest-700" />
                        <span><span class="block font-bold">Virtual account</span><span class="text-xs text-ink-soft">Transfer dari ATM, m-banking, atau internet banking</span></span>
                    </label>
                    <div x-show="method === 'va'" x-cloak class="grid grid-cols-2 gap-2 pt-1 sm:grid-cols-4">
                        @foreach (config('sim.va_banks') as $code => $name)
                            <label class="cursor-pointer">
                                <input type="radio" name="channel" value="{{ $code }}" class="peer sr-only" @checked(old('channel', 'bca') === $code)>
                                <span class="block rounded-lg border border-line px-3 py-2 text-center text-sm font-bold peer-checked:border-forest-600 peer-checked:bg-forest-50 peer-checked:text-forest-800 peer-focus-visible:ring-2 peer-focus-visible:ring-clay-500">{{ $name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                @error('method') <p class="error">{{ $message }}</p> @enderror
                @error('channel') <p class="error">{{ $message }}</p> @enderror
                <button class="btn btn-primary btn-lg mt-5 w-full">Bayar {{ rupiah($bill->amount) }}</button>
                <p class="mt-3 text-center text-xs text-ink-soft">Status lunas dan kuitansi muncul otomatis setelah pembayaran diterima.<br>{{ \App\Models\Setting::get('bank_info') }}</p>
            </form>
        @endunless
    </div>
@endsection
