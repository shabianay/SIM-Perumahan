@extends('layouts.app', ['title' => $announcement->title])

@section('content')
    <article class="max-w-2xl">
        <x-page-header :title="$announcement->title" :back="route('announcements.feed')" />
        <div class="card card-pad">
            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                <x-badge>{{ $announcement->targetLabel() }}</x-badge>
                <span>{{ tanggal($announcement->published_at, 'l, j F Y H:i') }} · {{ $announcement->author?->name }}</span>
            </div>
            <div class="mt-4 leading-relaxed whitespace-pre-line">{{ $announcement->body }}</div>
        </div>
    </article>
@endsection
