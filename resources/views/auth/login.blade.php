@extends('auth.layout')

@section('content')
    <h1 class="text-3xl font-extrabold tracking-tight">Masuk</h1>
    <p class="mt-2 text-ink-soft">Masukkan nomor HP yang terdaftar di pengelola. Kami akan mengirim kode OTP lewat WhatsApp.</p>

    <form method="POST" action="{{ route('login.send') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Nomor HP" name="phone">
            <div class="flex">
                <span class="inline-flex items-center rounded-l-xl border border-r-0 border-line bg-paper-2 px-3 text-sm font-semibold text-ink-soft">+62</span>
                <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" required autofocus
                    value="{{ old('phone') }}" placeholder="0812 3456 7890"
                    class="input rounded-l-none text-base @error('phone') input-error @enderror">
            </div>
        </x-field>
        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" name="remember" value="1" @checked(old('remember', true)) class="mt-0.5 size-5 rounded">
            <span>Tetap masuk di HP ini<span class="block text-xs text-ink-soft">Hapus centang jika memakai HP orang lain.</span></span>
        </label>
        <button class="btn btn-primary btn-lg w-full">Kirim kode OTP</button>
    </form>

    <p class="mt-6 rounded-xl bg-paper-2 px-4 py-3 text-xs leading-relaxed text-ink-soft">
        Belum bisa masuk? Akun warga dibuat oleh pengurus berdasarkan data penghuni. Hubungi pengurus RT/RW untuk mendaftarkan nomor Anda.
    </p>

    @if (config('sim.demo'))
        <details class="mt-4 rounded-xl border border-dashed border-line px-4 py-3 text-xs text-ink-soft">
            <summary class="cursor-pointer font-semibold text-ink">Akun demo</summary>
            <ul class="mt-2 space-y-1 tabular">
                <li>Super admin — 0811 0000 0001</li>
                <li>Pengelola — 0811 0000 0002</li>
                <li>Bendahara — 0811 0000 0003</li>
                <li>Keamanan — 0811 0000 0004</li>
                <li>Pemasaran — 0811 0000 0005</li>
                <li>Warga (A-01) — 0812 0000 0001</li>
            </ul>
        </details>
    @endif
@endsection
