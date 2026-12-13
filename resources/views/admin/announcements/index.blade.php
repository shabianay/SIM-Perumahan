@extends('layouts.app', ['title' => 'Kelola pengumuman'])

@section('content')
    <x-page-header title="Pengumuman" subtitle="Dikirim ke semua warga atau per blok; tampil di beranda warga dan notifikasi.">
        <x-slot:actions><a href="{{ route('admin.announcements.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Pengumuman baru</a></x-slot:actions>
    </x-page-header>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Judul</th><th>Sasaran</th><th>Dikirim</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse ($announcements as $a)
                    <tr>
                        <td class="font-semibold">@if ($a->is_pinned)<x-badge color="clay" class="mr-1">Disematkan</x-badge>@endif{{ $a->title }}</td>
                        <td>{{ $a->targetLabel() }}</td>
                        <td class="text-ink-soft">{{ tanggal($a->published_at, 'j M Y H:i') }}<span class="block text-xs">{{ $a->author?->name }}</span></td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.announcements.edit', $a) }}" class="btn btn-ghost btn-sm">Ubah</a>
                            <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}" class="inline" x-data="confirmSubmit('Hapus pengumuman ini?')" @submit="submit">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-ink-soft">Belum ada pengumuman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $announcements->links() }}</div>
@endsection
