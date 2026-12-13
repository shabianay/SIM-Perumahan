@extends('auth.layout')

@section('content')
    <h1 class="text-3xl font-extrabold tracking-tight">Masukkan kode</h1>
    <p class="mt-2 text-ink-soft">{{ session('status') ?? 'Kode OTP 6 digit dikirim ke nomor Anda.' }}</p>
    <p class="mt-1 text-sm font-semibold tabular">+{{ $phone }}</p>

    @if (session('dev_otp'))
        <div class="mt-5 rounded-xl border border-clay-100 bg-clay-50 px-4 py-3 text-sm text-clay-700">
            Mode demo — kode OTP Anda: <strong class="text-lg tracking-[0.3em] tabular">{{ session('dev_otp') }}</strong>
        </div>
    @endif

    <form method="POST" action="{{ route('login.verify.submit') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Kode OTP" name="code">
            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus
                class="input text-center text-2xl font-bold tracking-[0.5em] tabular @error('code') input-error @enderror" placeholder="••••••">
        </x-field>
        <button class="btn btn-primary btn-lg w-full">Masuk</button>
    </form>

    <div class="mt-6 flex items-center justify-between text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-ink-soft hover:text-ink">Ganti nomor</a>
        <form method="POST" action="{{ route('login.send') }}">
            @csrf
            <input type="hidden" name="phone" value="{{ $phone }}">
            <button class="font-semibold text-forest-700 hover:text-forest-900">Kirim ulang kode</button>
        </form>
    </div>
@endsection
