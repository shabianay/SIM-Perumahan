@extends('layouts.app', ['title' => 'Pengguna'])

@section('content')
    <x-page-header title="Pengguna" subtitle="Akun staf dan warga. Akun warga sebaiknya dibuat dari halaman unit agar terhubung ke rumahnya.">
        <x-slot:actions><a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Pengguna staf</a></x-slot:actions>
    </x-page-header>
    <form method="GET" class="filters mb-4">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau nomor HP" class="input">
        <select name="peran" class="input w-auto" aria-label="Peran"><option value="">Semua peran</option>@foreach (config('sim.roles') as $k => $v)<option value="{{ $k }}" @selected(request('peran') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Nama</th><th>Nomor HP</th><th>Peran</th><th>Unit</th><th>Aktif terakhir</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr @class(['opacity-50' => ! $u->is_active])>
                        <td class="font-semibold">{{ $u->name }} @unless ($u->is_active)<x-badge>Nonaktif</x-badge>@endunless</td>
                        <td class="tabular">+{{ $u->phone }}</td>
                        <td>{{ $u->roleLabel() }}</td>
                        <td>{{ $u->resident?->unit?->code ?? '—' }}</td>
                        <td class="text-ink-soft">{{ $u->last_active_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                        <td class="text-right"><a href="{{ route('admin.users.edit', $u) }}" class="btn btn-ghost btn-sm">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
