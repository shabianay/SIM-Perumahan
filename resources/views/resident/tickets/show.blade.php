@extends('layouts.app', ['title' => $ticket->number])

@section('content')
    <x-page-header :title="$ticket->title" :subtitle="$ticket->number.' · '.$ticket->categoryLabel()" :back="route('resident.tickets.index')">
        <x-slot:actions>@include('partials.ticket-status')</x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            @if ($ticket->status === 'menunggu_konfirmasi')
                <div class="card card-pad border-forest-300 bg-forest-50" x-data="{ reject: {{ $errors->has('note') ? 'true' : 'false' }} }">
                    <p class="font-bold text-forest-900">Petugas menandai laporan ini selesai. Apakah sudah beres?</p>
                    <div class="actions mt-4" x-show="!reject">
                        <form method="POST" action="{{ route('resident.tickets.confirm', $ticket) }}">
                            @csrf
                            <button class="btn btn-primary"><x-icon name="check" class="size-4" /> Sudah beres, tutup tiket</button>
                        </form>
                        <button type="button" class="btn btn-secondary" @click="reject = true">Belum beres</button>
                    </div>
                    <form method="POST" action="{{ route('resident.tickets.reopen', $ticket) }}" enctype="multipart/form-data" class="mt-4 space-y-3" x-show="reject" x-cloak>
                        @csrf
                        <x-field label="Apa yang belum beres?" name="note">
                            <textarea id="note" name="note" rows="3" class="input" required>{{ old('note') }}</textarea>
                        </x-field>
                        <input type="file" name="photo" accept="image/*" class="block text-sm">
                        <div class="flex gap-2">
                            <button class="btn btn-accent">Kembalikan ke petugas</button>
                            <button type="button" class="btn btn-ghost" @click="reject = false">Batal</button>
                        </div>
                    </form>
                </div>
            @endif

            <section class="card card-pad">
                <h2 class="section-title">Laporan</h2>
                <p class="mt-3 leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
                @if ($ticket->location)
                    <p class="mt-3 inline-flex items-center gap-1.5 text-sm text-ink-soft"><x-icon name="pin" class="size-4" /> {{ $ticket->location }}</p>
                @endif
                @if ($ticket->photo_path)
                    <img src="{{ route('files.ticket', $ticket) }}" alt="Foto laporan" class="mt-4 max-h-80 rounded-xl border border-line object-cover">
                @endif
            </section>

            <section class="card card-pad">
                <h2 class="section-title mb-5">Riwayat penanganan</h2>
                @include('partials.ticket-timeline')
            </section>
        </div>

        <aside class="card card-pad h-fit text-sm">
            <dl class="space-y-4">
                <div><dt class="text-ink-soft">Penanggung jawab</dt><dd class="font-semibold">{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</dd></div>
                <div><dt class="text-ink-soft">Target selesai (SLA)</dt>
                    <dd class="font-semibold {{ $ticket->isOpen() && $ticket->isBreachingSla() ? 'text-red-700' : '' }}">{{ tanggal($ticket->sla_due_at, 'j M Y, H:i') }}
                        @if ($ticket->isOpen() && $ticket->isBreachingSla()) <span class="block text-xs">Melewati target</span> @endif</dd></div>
                <div><dt class="text-ink-soft">Dilaporkan</dt><dd class="font-semibold">{{ tanggal($ticket->created_at, 'j M Y, H:i') }}</dd></div>
                @if ($ticket->closed_at)
                    <div><dt class="text-ink-soft">Ditutup</dt><dd class="font-semibold">{{ tanggal($ticket->closed_at, 'j M Y, H:i') }}</dd></div>
                @endif
            </dl>
        </aside>
    </div>
@endsection
