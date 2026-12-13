@extends('layouts.app', ['title' => $user->exists ? 'Ubah pengguna' : 'Pengguna baru'])

@section('content')
    <div class="max-w-xl">
        <x-page-header :title="$user->exists ? 'Ubah pengguna' : 'Pengguna baru'" :back="route('admin.users.index')" />
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card card-pad space-y-4">
            @csrf
            @if ($user->exists) @method('PUT') @endif
            <x-field label="Nama" name="name" required><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required></x-field>
            <x-field label="Nomor HP (untuk login OTP)" name="phone" required><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="input" inputmode="tel" required></x-field>
            <x-field label="Email" name="email"><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="input"></x-field>
            <x-field label="Peran" name="role" required>
                <select id="role" name="role" class="input">@foreach (config('sim.roles') as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach</select>
            </x-field>
            @if ($user->exists)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded"> Akun aktif</label>
            @endif
            <button class="btn btn-primary w-full">Simpan</button>
        </form>
    </div>
@endsection
