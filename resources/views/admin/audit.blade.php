@extends('layouts.app', ['title' => 'Log audit'])

@section('content')
    <x-page-header title="Log audit" subtitle="Catatan transaksi dan perubahan penting." />
    <div class="chip-row">
        @foreach (['' => 'Semua', 'pembayaran' => 'Pembayaran', 'kas' => 'Kas', 'tagihan' => 'Tagihan', 'unit' => 'Unit', 'warga' => 'Warga', 'pengguna' => 'Pengguna', 'masuk' => 'Login'] as $k => $v)
            <a href="{{ route('admin.audit.index', array_filter(['aksi' => $k])) }}" @class(['chip border px-3 py-1.5 text-sm', 'border-ink bg-ink text-white' => request('aksi', '') === $k, 'border-line bg-white' => request('aksi', '') !== $k])>{{ $v }}</a>
        @endforeach
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-ink-soft">{{ tanggal($log->created_at, 'j M Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td><code class="rounded bg-paper-2 px-1.5 py-0.5 text-xs">{{ $log->action }}</code></td>
                        <td class="max-w-md text-xs text-ink-soft">{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '' }} {{ $log->properties ? json_encode($log->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}</td>
                        <td class="text-xs text-ink-soft">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
