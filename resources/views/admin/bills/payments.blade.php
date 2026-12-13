@extends('layouts.app', ['title' => 'Pembayaran'])

@section('content')
    <x-page-header title="Pembayaran" subtitle="Semua transaksi QRIS, virtual account, dan tunai." />
    <form method="GET" class="filters mb-4">
        <select name="status" class="input w-auto" aria-label="Status"><option value="">Semua status</option>@foreach (['paid' => 'Berhasil', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="metode" class="input w-auto" aria-label="Metode"><option value="">Semua metode</option>@foreach (config('sim.payment_methods') as $k => $v)<option value="{{ $k }}" @selected(request('metode') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Waktu</th><th>Unit</th><th>Periode</th><th>Metode</th><th class="text-right">Jumlah</th><th>Status</th><th>Kuitansi</th></tr></thead>
            <tbody>
                @forelse ($payments as $p)
                    <tr>
                        <td class="whitespace-nowrap text-ink-soft">{{ tanggal($p->paid_at ?? $p->created_at, 'j M Y H:i') }}</td>
                        <td class="font-semibold">{{ $p->bill->unit->code }}</td>
                        <td><a href="{{ route('admin.bills.show', $p->bill) }}" class="text-forest-700">{{ $p->bill->periodLabel() }}</a></td>
                        <td>{{ $p->methodLabel() }}</td>
                        <td class="text-right tabular">{{ rupiah($p->amount) }}</td>
                        <td><x-badge :color="['paid' => 'green', 'pending' => 'amber', 'expired' => 'gray', 'failed' => 'red'][$p->status] ?? 'gray'">{{ ['paid' => 'Berhasil', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal'][$p->status] ?? $p->status }}</x-badge></td>
                        <td>@if ($p->receipt_number)<a href="{{ route('receipts.show', $p) }}" class="text-sm font-semibold text-forest-700">{{ $p->receipt_number }}</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-ink-soft">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
