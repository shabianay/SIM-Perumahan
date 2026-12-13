@extends('layouts.app', ['title' => 'Buat laporan'])

@section('content')
    <div class="max-w-xl">
        <x-page-header title="Buat laporan" :back="route('resident.tickets.index')" />

        <form method="POST" action="{{ route('resident.tickets.store') }}" enctype="multipart/form-data" class="card card-pad space-y-5" x-data="{ preview: null }">
            @csrf
            <x-field label="Kategori" name="category" required>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (config('sim.ticket_categories') as $key => $cat)
                        <label class="cursor-pointer">
                            <input type="radio" name="category" value="{{ $key }}" class="peer sr-only" @checked(old('category') === $key) required>
                            <span class="block rounded-xl border border-line px-3 py-2.5 text-sm font-semibold peer-checked:border-forest-600 peer-checked:bg-forest-50 peer-checked:text-forest-800 peer-focus-visible:ring-2 peer-focus-visible:ring-clay-500">
                                {{ $cat['label'] }}
                                <span class="block text-xs font-normal text-ink-soft">Target {{ $cat['sla'] >= 24 ? ($cat['sla'] / 24).' hari' : $cat['sla'].' jam' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </x-field>
            <x-field label="Judul singkat" name="title" required>
                <input id="title" name="title" value="{{ old('title') }}" maxlength="120" required class="input" placeholder="mis. Lampu jalan depan rumah mati">
            </x-field>
            <x-field label="Keterangan" name="description" required>
                <textarea id="description" name="description" rows="4" required class="input" placeholder="Sejak kapan, seberapa parah, dsb.">{{ old('description') }}</textarea>
            </x-field>
            <x-field label="Lokasi" name="location" hint="Kosongkan bila di depan unit Anda.">
                <input id="location" name="location" value="{{ old('location') }}" class="input" placeholder="mis. Tikungan Blok B–C">
            </x-field>
            <x-field label="Foto" name="photo" hint="Opsional, maks. 5 MB.">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-line px-4 py-4 hover:border-forest-300">
                    <template x-if="preview"><img :src="preview" alt="Pratinjau foto" class="size-16 rounded-lg object-cover"></template>
                    <template x-if="!preview"><span class="grid size-16 place-items-center rounded-lg bg-paper-2 text-ink-soft"><x-icon name="camera" /></span></template>
                    <span class="text-sm font-semibold text-forest-700">Ambil atau pilih foto</span>
                    <input type="file" name="photo" accept="image/*" capture="environment" class="sr-only"
                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                </label>
            </x-field>
            <button class="btn btn-primary btn-lg w-full">Kirim laporan</button>
        </form>
    </div>
@endsection
