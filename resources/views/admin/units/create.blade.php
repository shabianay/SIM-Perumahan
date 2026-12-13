@extends('layouts.app', ['title' => 'Unit baru'])

@section('content')
    <div class="max-w-xl">
        <x-page-header title="Unit baru" :back="route('admin.units.index')" />
        <form method="POST" action="{{ route('admin.units.store') }}" class="card card-pad space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <x-field label="Blok" name="block" required><input id="block" name="block" value="{{ old('block') }}" class="input uppercase" required maxlength="10"></x-field>
                <x-field label="Nomor" name="number" required><input id="number" name="number" value="{{ old('number') }}" class="input" required maxlength="10"></x-field>
            </div>
            <x-field label="Tipe rumah" name="house_type_id" required>
                <select id="house_type_id" name="house_type_id" class="input">@foreach ($types as $t)<option value="{{ $t->id }}" @selected(old('house_type_id') == $t->id)>{{ $t->name }}</option>@endforeach</select>
            </x-field>
            <x-field label="Harga (Rp)" name="price" required><input id="price" type="number" name="price" value="{{ old('price', config('sim.unit.default_price')) }}" step="1000000" class="input" required></x-field>
            <x-field label="Ketersediaan" name="stock_status">
                <select id="stock_status" name="stock_status" class="input">@foreach (config('sim.unit.stock_status') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </x-field>
            <div class="grid grid-cols-2 gap-3">
                <x-field label="Posisi X denah" name="plan_x" hint="0–1000"><input id="plan_x" type="number" name="plan_x" value="{{ old('plan_x', 0) }}" class="input"></x-field>
                <x-field label="Posisi Y denah" name="plan_y" hint="0–760"><input id="plan_y" type="number" name="plan_y" value="{{ old('plan_y', 0) }}" class="input"></x-field>
            </div>
            <button class="btn btn-primary w-full">Simpan unit</button>
        </form>
    </div>
@endsection
