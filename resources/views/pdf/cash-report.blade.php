<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan kas {{ $report['label'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1d2420; }
        h1 { font-size: 16px; margin: 0; color: #1f4d3a; }
        .muted { color: #4d5751; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; background: #eef4f0; padding: 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 5px 6px; border-bottom: 1px solid #ebe6da; }
        .r { text-align: right; }
        .sum td { font-weight: bold; }
        .box td { border: 1px solid #ddd7c9; padding: 8px; }
    </style>
</head>
<body>
    <h1>Laporan Kas Lingkungan — {{ $report['label'] }}</h1>
    <p class="muted">{{ \App\Models\Setting::get('estate_name') }} · dicetak {{ tanggal(now(), 'j F Y H:i') }}</p>
    <table class="box">
        <tr>
            <td>Saldo awal<br><strong>{{ rupiah($report['opening']) }}</strong></td>
            <td>Pemasukan<br><strong>{{ rupiah($report['income_total']) }}</strong></td>
            <td>Pengeluaran<br><strong>{{ rupiah($report['expense_total']) }}</strong></td>
            <td>Saldo akhir<br><strong>{{ rupiah($report['closing']) }}</strong></td>
        </tr>
    </table>
    <table>
        <tr><th>Pemasukan per kategori</th><th class="r">Jumlah</th><th>Pengeluaran per kategori</th><th class="r">Jumlah</th></tr>
        @php $in = $report['income_by_category']->all(); $out = $report['expense_by_category']->all(); $n = max(count($in), count($out)); $ik = array_keys($in); $ok = array_keys($out); @endphp
        @for ($i = 0; $i < $n; $i++)
            <tr>
                <td>{{ $ik[$i] ?? '' }}</td><td class="r">{{ isset($ik[$i]) ? rupiah($in[$ik[$i]]['total']) : '' }}</td>
                <td>{{ $ok[$i] ?? '' }}</td><td class="r">{{ isset($ok[$i]) ? rupiah($out[$ok[$i]]['total']) : '' }}</td>
            </tr>
        @endfor
    </table>
    @php $rows = $detailed ? $report['transactions'] : $report['expenses']; @endphp
    <table>
        <tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th class="r">Jumlah</th></tr>
        @foreach ($rows as $tx)
            <tr>
                <td>{{ $tx->transaction_date->format('d/m/Y') }}</td>
                <td>{{ ucfirst($tx->type) }}</td>
                <td>{{ $tx->category }}</td>
                <td>{{ $tx->description }}</td>
                <td class="r">{{ $tx->type === 'masuk' ? '' : '-' }}{{ rupiah($tx->amount) }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
