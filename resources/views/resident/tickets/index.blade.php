@extends('layouts.app', ['title' => 'Pengaduan'])

@section('content')
    <x-page-header title="Pengaduan" subtitle="Laporkan masalah lingkungan; setiap laporan punya nomor, petugas, dan batas waktu penanganan.">
        <x-slot:actions>
            <a href="{{ route('resident.tickets.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Buat laporan</a>
        </x-slot:actions>
    </x-page-header>

    @if ($tickets->isEmpty())
        <x-empty icon="chat" title="Belum ada laporan" text="Lampu jalan mati, sampah belum diangkut, atau saluran mampet? Laporkan di sini.">
            <a href="{{ route('resident.tickets.create') }}" class="btn btn-primary mt-4">Buat laporan pertama</a>
        </x-empty>
    @else
    <div class="list-card">
        @foreach ($tickets as $t)
            <a href="{{ route('resident.tickets.show', $t) }}" class="list-row flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs text-ink-soft">{{ $t->number }} · {{ $t->categoryLabel() }} · {{ $t->created_at->diffForHumans() }}</p>
                    <p class="mt-1 font-bold">{{ $t->title }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($t->status === 'menunggu_konfirmasi')
                        <span class="text-xs font-semibold text-clay-600">Perlu konfirmasi Anda</span>
                    @endif
                    @include('partials.ticket-status', ['ticket' => $t])
                </div>
            </a>
        @endforeach
    </div>
    @endif
    <div class="mt-6">{{ $tickets->links() }}</div>
@endsection
