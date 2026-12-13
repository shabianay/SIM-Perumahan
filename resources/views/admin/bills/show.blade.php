@extends('layouts.app', ['title' => $bill->number])

@section('content')
    <div class="max-w-3xl">
        <x-page-header :title="'IPL '.$bill->periodLabel().' · '.$bill->unit->code" :subtitle="$bill->number" :back="route('admin.bills.index', ['periode' => $bill->period])">
            <x-slot:actions>@include('partials.bill-status')</x-slot:actions>
        </x-page-header>

        <div class="stat-grid sm:grid-cols-3">
            <x-stat label="Jumlah" :value="rupiah($bill->amount)" />
            <x-stat label="Jatuh tempo" :value="tanggal($bill->due_date)" />
            <x-stat label="Dibayar" :value="$bill->paid_at ? tanggal($bill->paid_at, 'j M Y H:i') : '—'" />
        </div>

        @unless ($bill->isPaid())
            <form method="POST" action="{{ route('admin.bills.cash', $bill) }}" class="card card-pad mt-5 flex flex-wrap items-end gap-3">
                @csrf
                <x-field label="Catat pembayaran tunai — tanggal diterima" name="paid_at" class="flex-1">
                    <input type="date" id="paid_at" name="paid_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="input">
                </x-field>
                <button class="btn btn-primary"><x-icon name="cash" class="size-4" /> Catat lunas tunai</button>
            </form>
        @endunless

        <h2 class="section-title mt-8">Riwayat transaksi</h2>
        <div class="table-wrap mt-3">
            <table class="table">
                <thead><tr><th>Waktu</th><th>Metode</th><th>Status</th><th>Referensi</th><th class="text-right">Kuitansi</th></tr></thead>
                <tbody>
                    @forelse ($bill->payments as $p)
                        <tr>
                            <td class="text-ink-soft">{{ tanggal($p->created_at, 'j M Y H:i') }}</td>
                            <td>{{ $p->methodLabel() }}@if ($p->recorder)<span class="block text-xs text-ink-soft">dicatat {{ $p->recorder->name }}</span>@endif</td>
                            <td><x-badge :color="['paid' => 'green', 'pending' => 'amber', 'expired' => 'gray', 'failed' => 'red'][$p->status] ?? 'gray'">{{ ['paid' => 'Berhasil', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal'][$p->status] ?? $p->status }}</x-badge></td>
                            <td class="text-xs text-ink-soft">{{ $p->external_id ?? '—' }}</td>
                            <td class="text-right">@if ($p->status === 'paid')<a href="{{ route('receipts.show', $p) }}" class="font-semibold text-forest-700">{{ $p->receipt_number }}</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-ink-soft">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
