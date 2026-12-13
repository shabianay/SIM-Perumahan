@extends('layouts.app', ['title' => 'Impor data warga'])

@section('content')
    <div class="max-w-2xl">
        <x-page-header title="Impor data unit & warga" subtitle="Unggah berkas Excel sesuai templat. Satu baris = satu unit (pemilik, penyewa, keluarga, kendaraan)." :back="route('admin.units.index')" />

        @if ($result = session('import_result'))
            <div class="card card-pad mb-5">
                <p class="font-bold">Hasil impor</p>
                <div class="stat-grid mt-3 grid-cols-2 sm:grid-cols-4">
                    <x-stat label="Unit" :value="$result['units']" class="p-3!" />
                    <x-stat label="Penghuni" :value="$result['residents']" class="p-3!" />
                    <x-stat label="Kendaraan" :value="$result['vehicles']" class="p-3!" />
                    <x-stat label="Akun dibuat" :value="$result['accounts']" class="p-3!" />
                </div>
                @if ($result['errors'])
                    <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                        <p class="font-semibold">{{ count($result['errors']) }} baris gagal dan dilewati:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($result['errors'] as $line => $msg)<li>Baris {{ $line }}: {{ $msg }}</li>@endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        <ol class="space-y-4">
            <li class="card card-pad">
                <p class="font-bold">1. Unduh templat</p>
                <p class="mt-1 text-sm text-ink-soft">Lembar "Petunjuk" menjelaskan setiap kolom.</p>
                <a href="{{ route('admin.units.import.template') }}" class="btn btn-secondary mt-3"><x-icon name="download" class="size-4" /> Templat Excel</a>
            </li>
            <li class="card card-pad">
                <p class="font-bold">2. Unggah berkas</p>
                <p class="mt-1 text-sm text-ink-soft">Data yang sudah ada akan diperbarui (berdasarkan blok + nomor). Sebaiknya impor dan verifikasi per blok sebelum go-live.</p>
                <form method="POST" action="{{ route('admin.units.import.store') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="text-sm">
                    <button class="btn btn-primary"><x-icon name="upload" class="size-4" /> Impor</button>
                </form>
                @error('file') <p class="error">{{ $message }}</p> @enderror
            </li>
        </ol>
    </div>
@endsection
