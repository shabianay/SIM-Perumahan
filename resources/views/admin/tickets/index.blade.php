@extends('layouts.app', ['title' => 'Pengaduan'])

@section('content')
    <x-page-header title="Pengaduan warga" :subtitle="auth()->user()->can('tickets.manage') ? 'Tugaskan petugas dan pantau SLA.' : 'Tiket yang ditugaskan kepada Anda.'" />

    <div class="chip-row">
        @foreach (['terbuka' => 'Terbuka', 'baru' => 'Baru', 'dikerjakan' => 'Dikerjakan', 'menunggu_konfirmasi' => 'Menunggu konfirmasi', 'ditutup' => 'Ditutup', 'semua' => 'Semua'] as $k => $v)
            <a href="{{ route('admin.tickets.index', ['status' => $k]) }}" @class(['chip border px-3 py-1.5 text-sm', 'border-ink bg-ink text-white' => $status === $k, 'border-line bg-white text-ink' => $status !== $k])>{{ $v }}</a>
        @endforeach
        <a href="{{ route('admin.tickets.index', ['lewat_sla' => 1]) }}" @class(['chip border px-3 py-1.5 text-sm', 'border-red-700 bg-red-700 text-white' => request('lewat_sla'), 'border-red-200 bg-red-50 text-red-700' => ! request('lewat_sla')])>Lewat SLA</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tiket</th><th>Kategori</th><th>Unit</th><th>Petugas</th><th>SLA</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($tickets as $t)
                    @php $late = $t->isOpen() && $t->isBreachingSla(); @endphp
                    <tr class="cursor-pointer" data-href="{{ route('admin.tickets.show', $t) }}">
                        <td><a href="{{ route('admin.tickets.show', $t) }}" class="font-semibold text-ink hover:text-forest-700">{{ $t->title }}</a><span class="block text-xs text-ink-soft">{{ $t->number }} · {{ $t->created_at->diffForHumans() }}</span></td>
                        <td class="whitespace-nowrap">{{ $t->categoryLabel() }}</td>
                        <td>{{ $t->unit?->code ?? '—' }}</td>
                        <td>{{ $t->assignee?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap {{ $late ? 'font-semibold text-red-700' : 'text-ink-soft' }}">{{ $t->isOpen() ? ($late ? 'Lewat '.$t->sla_due_at->diffForHumans(null, true) : $t->sla_due_at->diffForHumans()) : '—' }}</td>
                        <td>@include('partials.ticket-status', ['ticket' => $t])</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-ink-soft">Tidak ada tiket.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
@endsection
