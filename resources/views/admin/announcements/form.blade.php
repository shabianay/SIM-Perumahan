@extends('layouts.app', ['title' => $announcement->exists ? 'Ubah pengumuman' : 'Pengumuman baru'])

@section('content')
    <div class="max-w-2xl">
        <x-page-header :title="$announcement->exists ? 'Ubah pengumuman' : 'Pengumuman baru'" :back="route('admin.announcements.index')" />
        <form method="POST" action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" class="card card-pad space-y-4"
            x-data="{ target: '{{ old('target', $announcement->target) }}' }">
            @csrf
            @if ($announcement->exists) @method('PUT') @endif
            <x-field label="Judul" name="title" required><input id="title" name="title" value="{{ old('title', $announcement->title) }}" class="input" required maxlength="150"></x-field>
            <x-field label="Isi" name="body" required><textarea id="body" name="body" rows="7" class="input" required>{{ old('body', $announcement->body) }}</textarea></x-field>
            <x-field label="Kirim ke" name="target">
                <div class="flex flex-wrap gap-2">
                    <label class="cursor-pointer"><input type="radio" name="target" value="semua" x-model="target" class="peer sr-only"><span class="block rounded-xl border border-line px-4 py-2 text-sm font-semibold peer-checked:border-forest-600 peer-checked:bg-forest-50">Semua warga</span></label>
                    <label class="cursor-pointer"><input type="radio" name="target" value="blok" x-model="target" class="peer sr-only"><span class="block rounded-xl border border-line px-4 py-2 text-sm font-semibold peer-checked:border-forest-600 peer-checked:bg-forest-50">Blok tertentu</span></label>
                    <select name="block" class="input w-auto" x-show="target === 'blok'" x-cloak aria-label="Blok">
                        @foreach ($blocks as $b)<option value="{{ $b }}" @selected(old('block', $announcement->block) === $b)>Blok {{ $b }}</option>@endforeach
                    </select>
                </div>
            </x-field>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement->is_pinned)) class="rounded"> Sematkan di atas beranda</label>
            @unless ($announcement->exists)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="whatsapp" value="1" class="rounded"> Teruskan juga lewat WhatsApp</label>
            @endunless
            <button class="btn btn-primary w-full">{{ $announcement->exists ? 'Simpan perubahan' : 'Kirim pengumuman' }}</button>
        </form>
    </div>
@endsection
