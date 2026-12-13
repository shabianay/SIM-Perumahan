@extends('layouts.app', ['title' => 'Notifikasi'])

@section('content')
    <x-page-header title="Notifikasi">
        <x-slot:actions>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-secondary btn-sm">Tandai semua dibaca</button></form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card divide-y divide-line">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" class="flex gap-3 px-4 py-4 hover:bg-paper/60 sm:px-5">
                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-transparent' : 'bg-clay-500' }}"></span>
                <div class="min-w-0">
                    <p class="{{ $n->read_at ? 'font-medium' : 'font-bold' }}">{{ $n->data['title'] ?? 'Notifikasi' }}</p>
                    <p class="mt-0.5 text-sm text-ink-soft">{{ $n->data['body'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-ink-soft">{{ $n->created_at->diffForHumans() }}</p>
                </div>
            </a>
        @empty
            <x-empty icon="bell" title="Belum ada notifikasi" class="border-0" />
        @endforelse
    </div>
    <div class="mt-6">{{ $notifications->links() }}</div>
@endsection
