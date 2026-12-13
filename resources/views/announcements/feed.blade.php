@extends('layouts.app', ['title' => 'Pengumuman'])

@section('content')
    <x-page-header title="Pengumuman" subtitle="Informasi dari pengurus untuk warga." />
    @if ($announcements->isEmpty())
        <x-empty icon="megaphone" title="Belum ada pengumuman" />
    @else
    <div class="list-card max-w-4xl">
        @foreach ($announcements as $a)
            <a href="{{ route('announcements.view', $a) }}" class="list-row sm:py-5">
                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                    @if ($a->is_pinned)<x-badge color="clay">Disematkan</x-badge>@endif
                    <x-badge>{{ $a->targetLabel() }}</x-badge>
                    <span>{{ tanggal($a->published_at, 'j F Y') }} · {{ $a->author?->name }}</span>
                </div>
                <h2 class="mt-2 text-lg font-bold">{{ $a->title }}</h2>
                <p class="mt-1 line-clamp-2 text-sm text-ink-soft">{{ $a->body }}</p>
            </a>
        @endforeach
    </div>
    @endif
    <div class="mt-6">{{ $announcements->links() }}</div>
@endsection
