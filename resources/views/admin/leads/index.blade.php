@extends('layouts.app', ['title' => 'Peminat'])

@section('content')
    <x-page-header title="Peminat unit" subtitle="Pencari rumah yang mengirim kontak dari portal, dengan persetujuan data." />

    <div class="chip-row">
        <a href="{{ route('admin.leads.index') }}" @class(['chip border px-3 py-1.5 text-sm', 'border-ink bg-ink text-white' => ! request('status'), 'border-line bg-white' => request('status')])>Semua</a>
        @foreach (config('sim.lead_status') as $k => $v)
            <a href="{{ route('admin.leads.index', ['status' => $k]) }}" @class(['chip border px-3 py-1.5 text-sm', 'border-ink bg-ink text-white' => request('status') === $k, 'border-line bg-white' => request('status') !== $k])>{{ $v }} <span class="opacity-60 tabular">{{ $counts[$k] ?? 0 }}</span></a>
        @endforeach
    </div>

    @if ($leads->isEmpty())
        <x-empty icon="users" title="Belum ada peminat" />
    @else
    <div class="list-card">
        @foreach ($leads as $lead)
            <div class="p-4 sm:p-5" x-data="{ open: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $lead->name }} <x-badge :color="$lead->status === 'baru' ? 'clay' : 'gray'" class="ml-1">{{ $lead->statusLabel() }}</x-badge></p>
                        <p class="mt-0.5 text-sm text-ink-soft">
                            Unit <a href="{{ route('portal.unit', $lead->unit?->code ?? '') }}" target="_blank" class="font-semibold text-forest-700">{{ $lead->unit?->code ?? '—' }}</a>
                            · via {{ $lead->source }} · {{ $lead->created_at->diffForHumans() }}
                        </p>
                        @if ($lead->message)<p class="mt-2 text-sm">“{{ $lead->message }}”</p>@endif
                        <p class="mt-1 text-xs text-ink-soft">Persetujuan data: {{ tanggal($lead->consent_at, 'j M Y H:i') }}{{ $lead->assignee ? ' · ditangani '.$lead->assignee->name : '' }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @php $wa = 'Halo '.$lead->name.', terima kasih atas minat Anda pada unit '.($lead->unit?->code ?? '').' di '.\App\Models\Setting::get('estate_name').'.'; @endphp
                        <a href="https://wa.me/{{ $lead->phone }}?text={{ rawurlencode($wa) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><x-icon name="whatsapp" class="size-3.5 text-avail" /> +{{ $lead->phone }}</a>
                        <button type="button" class="btn btn-ghost btn-sm" @click="open = !open">Tindak lanjut</button>
                    </div>
                </div>
                <form x-show="open" x-cloak method="POST" action="{{ route('admin.leads.update', $lead) }}" class="mt-4 grid gap-3 rounded-xl bg-paper p-3 sm:grid-cols-[200px_minmax(0,1fr)_auto]">
                    @csrf @method('PUT')
                    <select name="status" class="input" aria-label="Status">@foreach (config('sim.lead_status') as $k => $v)<option value="{{ $k }}" @selected($lead->status === $k)>{{ $v }}</option>@endforeach</select>
                    <input name="notes" value="{{ $lead->notes }}" class="input" placeholder="Catatan tindak lanjut" aria-label="Catatan">
                    <button class="btn btn-primary">Simpan</button>
                </form>
                @if ($lead->notes)<p class="mt-2 rounded-lg bg-paper px-3 py-2 text-sm text-ink-soft">{{ $lead->notes }}</p>@endif
            </div>
        @endforeach
    </div>
    @endif
    <div class="mt-4">{{ $leads->links() }}</div>
@endsection
