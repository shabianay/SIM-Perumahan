@extends('layouts.app', ['title' => 'Tagihan'])

@section('content')
    <x-page-header title="Tagihan IPL" :subtitle="'Unit '.$unit->code" />

    <section aria-labelledby="belum">
        <h2 id="belum" class="section-title">Belum dibayar</h2>
        @if ($unpaid->isEmpty())
            <x-empty class="mt-3" icon="check" title="Tidak ada tagihan tertunggak" text="Tagihan bulan berikutnya akan muncul otomatis di awal bulan." />
        @else
        <div class="list-card mt-3">
            @foreach ($unpaid as $bill)
                <a href="{{ route('resident.bills.show', $bill) }}" class="list-row flex items-center justify-between gap-4">
                    <div>
                        <p class="font-bold">IPL {{ $bill->periodLabel() }}</p>
                        <p class="mt-0.5 text-sm text-ink-soft">Jatuh tempo {{ tanggal($bill->due_date, 'j F Y') }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-extrabold tabular">{{ rupiah($bill->amount) }}</p>
                        @include('partials.bill-status')
                    </div>
                </a>
            @endforeach
        </div>
        @endif
    </section>

    <section class="mt-10" aria-labelledby="riwayat">
        <h2 id="riwayat" class="section-title">Riwayat pembayaran</h2>
        @if ($paid->isEmpty())
            <p class="mt-3 text-sm text-ink-soft">Belum ada pembayaran.</p>
        @else
            <div class="table-wrap mt-3">
                <table class="table">
                    <thead><tr><th>Periode</th><th>Jumlah</th><th class="hidden sm:table-cell">Dibayar</th><th class="hidden sm:table-cell">Metode</th><th class="text-right">Kuitansi</th></tr></thead>
                    <tbody>
                        @foreach ($paid as $bill)
                            <tr>
                                <td class="font-semibold">{{ $bill->periodLabel() }}</td>
                                <td class="tabular">{{ rupiah($bill->amount) }}</td>
                                <td class="hidden text-ink-soft sm:table-cell">{{ tanggal($bill->paid_at, 'j M Y H:i') }}</td>
                                <td class="hidden sm:table-cell">{{ $bill->paidPayment?->methodLabel() }}</td>
                                <td class="text-right">
                                    @if ($bill->paidPayment)
                                        <a href="{{ route('receipts.show', $bill->paidPayment) }}" class="btn btn-secondary btn-sm"><x-icon name="download" class="size-3.5" /> PDF</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $paid->links() }}</div>
        @endif
    </section>
@endsection
