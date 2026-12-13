@extends('layouts.app', ['title' => $ticket->number])

@section('content')
    @php $manage = auth()->user()->can('tickets.manage'); @endphp
    <x-page-header :title="$ticket->title" :subtitle="$ticket->number.' · '.$ticket->categoryLabel()" :back="route('admin.tickets.index')">
        <x-slot:actions>@include('partials.ticket-status')</x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            <section class="card card-pad">
                <p class="text-sm text-ink-soft">Dilaporkan oleh <strong class="text-ink">{{ $ticket->reporter->name }}</strong>{{ $ticket->unit ? ' ('.$ticket->unit->code.')' : '' }} · {{ tanggal($ticket->created_at, 'j M Y H:i') }}</p>
                <p class="mt-3 leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
                @if ($ticket->location)<p class="mt-3 inline-flex items-center gap-1.5 text-sm text-ink-soft"><x-icon name="pin" class="size-4" /> {{ $ticket->location }}</p>@endif
                @if ($ticket->photo_path)<img src="{{ route('files.ticket', $ticket) }}" alt="Foto laporan" class="mt-4 max-h-80 rounded-xl border border-line object-cover">@endif
            </section>
            <section class="card card-pad">
                <h2 class="section-title mb-5">Riwayat</h2>
                @include('partials.ticket-timeline')
                <form method="POST" action="{{ route('admin.tickets.comment', $ticket) }}" class="mt-6 flex gap-2">
                    @csrf
                    <input name="note" class="input" placeholder="Tambahkan catatan internal…" required aria-label="Catatan">
                    <button class="btn btn-secondary">Kirim</button>
                </form>
            </section>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad text-sm">
                <dl class="space-y-3">
                    <div><dt class="text-ink-soft">Penanggung jawab</dt><dd class="font-semibold">{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</dd></div>
                    <div><dt class="text-ink-soft">Batas SLA</dt><dd class="font-semibold {{ $ticket->isOpen() && $ticket->isBreachingSla() ? 'text-red-700' : '' }}">{{ tanggal($ticket->sla_due_at, 'j M Y H:i') }}</dd></div>
                    @if ($ticket->reopen_count)<div><dt class="text-ink-soft">Dikerjakan ulang</dt><dd class="font-semibold">{{ $ticket->reopen_count }}×</dd></div>@endif
                </dl>
            </div>

            @if ($ticket->isOpen())
                @if ($manage)
                    <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}" class="card card-pad space-y-3">
                        @csrf
                        <p class="font-bold">{{ $ticket->assignee ? 'Alihkan petugas' : 'Tugaskan petugas' }}</p>
                        <select name="assignee_id" class="input" required aria-label="Petugas">
                            @foreach ($workers as $w)<option value="{{ $w->id }}" @selected($ticket->assignee_id === $w->id)>{{ $w->name }} — {{ $w->roleLabel() }}</option>@endforeach
                        </select>
                        <input name="note" class="input" placeholder="Instruksi (opsional)" aria-label="Instruksi">
                        <button class="btn btn-primary w-full">Tugaskan</button>
                    </form>
                @endif

                @if (in_array($ticket->status, ['baru', 'ditugaskan']) && ($ticket->assignee_id === auth()->id() || $manage))
                    <form method="POST" action="{{ route('admin.tickets.start', $ticket) }}">@csrf<button class="btn btn-secondary w-full">Mulai kerjakan</button></form>
                @endif

                @if (in_array($ticket->status, ['ditugaskan', 'dikerjakan']))
                    <form method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}" enctype="multipart/form-data" class="card card-pad space-y-3">
                        @csrf
                        <p class="font-bold">Tandai selesai</p>
                        <textarea name="note" rows="2" class="input" placeholder="Apa yang sudah dikerjakan?" required aria-label="Catatan penyelesaian"></textarea>
                        <input type="file" name="photo" accept="image/*" capture="environment" class="block w-full text-sm" aria-label="Foto hasil">
                        <button class="btn btn-primary w-full">Selesai, minta konfirmasi warga</button>
                    </form>
                @endif

                @if ($manage)
                    <details class="card p-4 text-sm">
                        <summary class="cursor-pointer font-semibold text-ink-soft">Tutup tiket tanpa konfirmasi</summary>
                        <form method="POST" action="{{ route('admin.tickets.close', $ticket) }}" class="mt-3 space-y-2">
                            @csrf
                            <input name="note" class="input" placeholder="Alasan (mis. laporan ganda)" required aria-label="Alasan">
                            <button class="btn btn-danger btn-sm">Tutup tiket</button>
                        </form>
                    </details>
                @endif
            @endif
        </aside>
    </div>
@endsection
