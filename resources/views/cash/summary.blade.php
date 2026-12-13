<div class="stat-grid grid-cols-2 lg:grid-cols-4">
    <x-stat label="Saldo awal" :value="rupiah($report['opening'])" />
    <x-stat label="Pemasukan" :value="'+'.rupiah($report['income_total'])" tone="good" />
    <x-stat label="Pengeluaran" :value="'−'.rupiah($report['expense_total'])" tone="accent" />
    <x-stat label="Saldo akhir" :value="rupiah($report['closing'])" class="bg-forest-50!" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @foreach (['income_by_category' => ['Pemasukan per kategori', 'bg-forest-500'], 'expense_by_category' => ['Pengeluaran per kategori', 'bg-clay-500']] as $key => [$title, $bar])
        @php $max = max(1, collect($report[$key])->max('total') ?? 1); @endphp
        <section class="card card-pad">
            <h2 class="section-title">{{ $title }}</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($report[$key] as $cat => $row)
                    <li>
                        <div class="flex justify-between gap-3 text-sm"><span class="font-medium">{{ $cat }} <span class="text-xs text-ink-soft">({{ $row['count'] }})</span></span><span class="font-bold tabular">{{ rupiah($row['total']) }}</span></div>
                        <div class="mt-1.5 h-2 rounded-full bg-paper-2"><div class="h-full rounded-full {{ $bar }}" style="width: {{ round($row['total'] / $max * 100) }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-ink-soft">Tidak ada transaksi.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</div>

<section class="mt-6">
    <h2 class="section-title">{{ $detailed ? 'Semua transaksi' : 'Rincian pengeluaran' }}</h2>
    @php $rows = $detailed ? $report['transactions'] : $report['expenses']; @endphp
    <div class="table-wrap mt-3">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="text-right">Jumlah</th><th class="text-right">Bukti</th></tr></thead>
            <tbody>
                @forelse ($rows as $tx)
                    <tr>
                        <td class="whitespace-nowrap text-ink-soft">{{ tanggal($tx->transaction_date, 'j M') }}</td>
                        <td>{{ $tx->category }}</td>
                        <td class="max-w-xs">{{ $tx->description }}</td>
                        <td class="text-right font-semibold whitespace-nowrap tabular {{ $tx->type === 'masuk' ? 'text-forest-700' : 'text-clay-600' }}">{{ $tx->type === 'masuk' ? '+' : '−' }}{{ rupiah($tx->amount) }}</td>
                        <td class="text-right">
                            @if ($tx->proof_path)
                                <a href="{{ route('files.cash-proof', $tx) }}" target="_blank" class="text-sm font-semibold text-forest-700 underline">Lihat</a>
                            @elseif ($tx->payment_id)
                                <span class="text-xs text-ink-soft">Kuitansi IPL</span>
                            @else
                                <span class="text-xs text-ink-soft">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-soft">Tidak ada transaksi bulan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @unless ($detailed)
        <p class="mt-3 text-xs text-ink-soft">Rincian pemasukan per rumah tidak ditampilkan untuk menjaga privasi warga; totalnya tercantum per kategori di atas.</p>
    @endunless
</section>
