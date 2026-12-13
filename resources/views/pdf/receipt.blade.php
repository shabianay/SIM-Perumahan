<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $payment->receipt_number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1d2420; }
        .head { border-bottom: 3px solid #1f4d3a; padding-bottom: 10px; margin-bottom: 14px; }
        .estate { font-size: 16px; font-weight: bold; color: #1f4d3a; }
        .muted { color: #4d5751; }
        .title { font-size: 20px; font-weight: bold; letter-spacing: 2px; text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 5px 0; vertical-align: top; }
        .label { width: 150px; color: #4d5751; }
        .amount { font-size: 22px; font-weight: bold; background: #eef4f0; padding: 10px 14px; border-radius: 6px; }
        .stamp { border: 2px solid #2e8b57; color: #2e8b57; font-weight: bold; font-size: 16px; padding: 6px 14px; display: inline-block; transform: rotate(-6deg); letter-spacing: 3px; }
        .foot { margin-top: 16px; font-size: 9px; color: #4d5751; border-top: 1px solid #ddd7c9; padding-top: 8px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <div class="estate">{{ \App\Models\Setting::get('estate_name') }}</div>
                <div class="muted">{{ \App\Models\Setting::get('estate_address') }}</div>
            </td>
            <td class="title">KUITANSI<br><span class="muted" style="font-size: 11px; letter-spacing: 0">{{ $payment->receipt_number }}</span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td style="width: 62%">
                <table>
                    <tr><td class="label">Telah terima dari</td><td><strong>{{ $unit->residents->firstWhere('is_primary', true)?->name ?? $unit->residents->firstWhere('relation', 'pemilik')?->name ?? '—' }}</strong></td></tr>
                    <tr><td class="label">Unit</td><td>{{ $unit->code }}</td></tr>
                    <tr><td class="label">Untuk pembayaran</td><td>Iuran Pengelolaan Lingkungan (IPL) {{ $bill->periodLabel() }}<br><span class="muted">No. tagihan {{ $bill->number }}</span></td></tr>
                    <tr><td class="label">Metode</td><td>{{ $payment->methodLabel() }}{{ $payment->external_id ? ' · Ref '.$payment->external_id : '' }}</td></tr>
                    <tr><td class="label">Tanggal bayar</td><td>{{ tanggal($payment->paid_at, 'j F Y, H:i') }} WIB</td></tr>
                    @if ($payment->recorder)
                        <tr><td class="label">Dicatat oleh</td><td>{{ $payment->recorder->name }}</td></tr>
                    @endif
                </table>
            </td>
            <td style="text-align: right">
                <div class="amount">{{ rupiah($payment->amount) }}</div>
                <div style="margin-top: 26px"><span class="stamp">LUNAS</span></div>
            </td>
        </tr>
    </table>
    <div class="foot">Kuitansi ini diterbitkan otomatis oleh sistem dan sah tanpa tanda tangan. Dicetak {{ tanggal(now(), 'j F Y H:i') }}.</div>
</body>
</html>
