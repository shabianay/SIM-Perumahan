@extends('layouts.app', ['title' => 'Bayar IPL'])

@push('head')
    @vite('resources/js/payment.js')
@endpush

@section('content')
    @php $bill = $payment->bill; @endphp
    <div class="max-w-md" x-data="{ ended: null }" @payment-ended.window="ended = $event.detail">
        <x-page-header :title="'Bayar IPL '.$bill->periodLabel()" :subtitle="'Unit '.$bill->unit->code" :back="route('resident.bills.show', $bill)" />

        @if ($payment->status === 'paid')
            <div class="card card-pad text-center">
                <p class="font-bold">Pembayaran ini sudah diterima.</p>
                <a href="{{ route('resident.bills.show', $bill) }}" class="btn btn-primary mt-4">Lihat tagihan</a>
            </div>
        @elseif (! $payment->isPending())
            <div class="card card-pad text-center">
                <p class="font-bold">Kode bayar ini sudah tidak berlaku.</p>
                <a href="{{ route('resident.bills.show', $bill) }}" class="btn btn-primary mt-4">Buat kode bayar baru</a>
            </div>
        @else
            <div class="card overflow-hidden" data-payment-status="{{ route('resident.payments.status', $payment) }}">
                <div class="bg-forest-700 px-5 py-4 text-white">
                    <p class="text-sm text-forest-100">Total bayar</p>
                    <p class="text-3xl font-extrabold tracking-tight tabular">{{ rupiah($payment->amount) }}</p>
                </div>
                <div class="p-5 text-center">
                    @if ($payment->method === 'qris')
                        <p class="font-bold">Scan QRIS berikut</p>
                        <p class="text-sm text-ink-soft">Bisa dari m-banking atau dompet digital apa pun.</p>
                        <div class="mx-auto mt-4 w-fit rounded-2xl border border-line p-3">
                            <canvas data-qr="{{ $payment->qr_string }}" class="size-[260px]" aria-label="Kode QRIS"></canvas>
                        </div>
                    @else
                        <p class="font-bold">Transfer ke virtual account {{ strtoupper($payment->channel) }}</p>
                        <div class="mt-4 rounded-2xl bg-paper px-4 py-5" x-data="{ copied: false }">
                            <p class="text-xs text-ink-soft">Nomor virtual account</p>
                            <p class="mt-1 text-2xl font-extrabold tracking-wider tabular">{{ chunk_split($payment->va_number, 4, ' ') }}</p>
                            <button type="button" class="btn btn-secondary btn-sm mt-3"
                                @click="navigator.clipboard.writeText('{{ $payment->va_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                x-text="copied ? 'Tersalin' : 'Salin nomor'">Salin nomor</button>
                        </div>
                        <ol class="mt-4 list-decimal space-y-1 pl-5 text-left text-sm text-ink-soft">
                            <li>Buka m-banking / ATM {{ strtoupper($payment->channel) }}, pilih Transfer → Virtual Account.</li>
                            <li>Masukkan nomor di atas; nama tujuan akan tampil sebagai pengelola perumahan.</li>
                            <li>Pastikan jumlah {{ rupiah($payment->amount) }}, lalu konfirmasi.</li>
                        </ol>
                    @endif

                    <p class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-ink-soft" x-show="!ended">
                        <span class="size-2 animate-pulse rounded-full bg-booked motion-reduce:animate-none"></span> Menunggu pembayaran…
                    </p>
                    <p class="mt-5 text-sm font-semibold text-red-700" x-show="ended" x-cloak>Kode bayar tidak berlaku lagi. Silakan buat ulang.</p>
                    <p class="mt-1 text-xs text-ink-soft">Berlaku sampai {{ tanggal($payment->expires_at, 'j M Y, H:i') }} WIB</p>
                </div>
            </div>

            @if ($simulator)
                <form method="POST" action="{{ route('resident.payments.simulate', $payment) }}" class="mt-4 rounded-2xl border border-dashed border-clay-100 bg-clay-50 p-4 text-center">
                    @csrf
                    <p class="text-xs text-clay-700">Mode uji coba: gateway pembayaran disimulasikan.</p>
                    <button class="btn btn-accent btn-sm mt-2">Simulasikan pembayaran berhasil</button>
                </form>
            @endif
        @endif
    </div>
@endsection
