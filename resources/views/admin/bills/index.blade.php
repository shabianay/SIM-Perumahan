@extends('layouts.app', ['title' => 'Tagihan IPL'])

@section('content')
    <x-page-header title="Tagihan IPL" :subtitle="period_label($period)">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.bills.remind') }}">@csrf<button class="btn btn-secondary"><x-icon name="bell" class="size-4" /> Kirim pengingat hari ini</button></form>
            <form method="POST" action="{{ route('admin.bills.generate') }}" class="flex items-center gap-2" x-data="confirmSubmit('Buat tagihan IPL untuk periode ini? Unit yang sudah punya tagihan tidak akan digandakan.')" @submit="submit">
                @csrf
                <input type="month" name="period" value="{{ $period }}" class="input w-auto py-2" aria-label="Periode tagihan">
                <button class="btn btn-primary"><x-icon name="plus" class="size-4" /> Buat tagihan</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="stat-grid grid-cols-2 lg:grid-cols-4">
        <x-stat label="Total tagihan" :value="$summary['count']" :hint="rupiah($summary['amount'])" />
        <x-stat label="Lunas" :value="$summary['paid']" :hint="rupiah($summary['paid_amount'])" tone="good" />
        <x-stat label="Belum bayar" :value="$summary['count'] - $summary['paid']" :hint="rupiah($summary['amount'] - $summary['paid_amount'])" />
        <x-stat label="Menunggak" :value="$summary['overdue']" hint="lewat jatuh tempo" :tone="$summary['overdue'] ? 'danger' : 'default'" />
    </div>

    <form method="GET" class="filters mt-6 mb-4">
        <select name="periode" class="input w-auto" aria-label="Periode">@foreach ($periods as $p)<option value="{{ $p }}" @selected($p === $period)>{{ period_label($p) }}</option>@endforeach</select>
        <select name="blok" class="input w-auto" aria-label="Blok"><option value="">Semua blok</option>@foreach ($blocks as $b)<option value="{{ $b }}" @selected(request('blok') === $b)>Blok {{ $b }}</option>@endforeach</select>
        <select name="status" class="input w-auto" aria-label="Status"><option value="">Semua status</option><option value="lunas" @selected(request('status') === 'lunas')>Lunas</option><option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum bayar</option><option value="menunggak" @selected(request('status') === 'menunggak')>Menunggak</option></select>
        <button class="btn btn-secondary">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Unit</th><th>Penanggung jawab</th><th class="text-right">Jumlah</th><th>Jatuh tempo</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse ($bills as $bill)
                    <tr>
                        <td><a href="{{ route('admin.bills.show', $bill) }}" class="font-bold text-forest-700">{{ $bill->unit->code }}</a></td>
                        <td>{{ $bill->unit->tenant?->name ?? $bill->unit->owner?->name ?? '—' }}</td>
                        <td class="text-right tabular">{{ rupiah($bill->amount) }}</td>
                        <td class="text-ink-soft">{{ tanggal($bill->due_date) }}</td>
                        <td>@include('partials.bill-status') @if ($bill->paidPayment)<span class="block text-xs text-ink-soft">{{ $bill->paidPayment->methodLabel() }}</span>@endif</td>
                        <td class="text-right">
                            @if ($bill->isPaid())
                                <a href="{{ route('receipts.show', $bill->paidPayment) }}" class="btn btn-ghost btn-sm"><x-icon name="download" class="size-3.5" /> Kuitansi</a>
                            @else
                                <form method="POST" action="{{ route('admin.bills.cash', $bill) }}" class="inline" x-data="confirmSubmit('Catat pembayaran tunai {{ rupiah($bill->amount) }} untuk {{ $bill->unit->code }}?')" @submit="submit">
                                    @csrf <input type="hidden" name="paid_at" value="{{ today()->toDateString() }}">
                                    <button class="btn btn-secondary btn-sm"><x-icon name="cash" class="size-3.5" /> Catat tunai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-ink-soft">Belum ada tagihan untuk periode ini. Gunakan tombol "Buat tagihan".</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $bills->links() }}</div>
@endsection
