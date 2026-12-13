@extends('layouts.app', ['title' => 'Pengaturan'])

@section('content')
    <div class="max-w-2xl">
        <x-page-header title="Pengaturan perumahan" />
        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
            @csrf @method('PUT')
            <section class="card card-pad space-y-4">
                <h2 class="section-title">Profil perumahan</h2>
                <x-field label="Nama perumahan" name="estate_name"><input id="estate_name" name="estate_name" value="{{ old('estate_name', $values['estate_name']) }}" class="input" required></x-field>
                <x-field label="Slogan" name="estate_tagline"><input id="estate_tagline" name="estate_tagline" value="{{ old('estate_tagline', $values['estate_tagline']) }}" class="input"></x-field>
                <x-field label="Alamat" name="estate_address"><textarea id="estate_address" name="estate_address" rows="2" class="input" required>{{ old('estate_address', $values['estate_address']) }}</textarea></x-field>
                <div class="grid grid-cols-2 gap-3">
                    <x-field label="Latitude" name="estate_lat"><input id="estate_lat" name="estate_lat" value="{{ old('estate_lat', $values['estate_lat']) }}" class="input" required></x-field>
                    <x-field label="Longitude" name="estate_lng"><input id="estate_lng" name="estate_lng" value="{{ old('estate_lng', $values['estate_lng']) }}" class="input" required></x-field>
                </div>
                <x-field label="WhatsApp tim pemasaran" name="marketing_whatsapp"><input id="marketing_whatsapp" name="marketing_whatsapp" value="{{ old('marketing_whatsapp', $values['marketing_whatsapp']) }}" class="input" required></x-field>
            </section>
            <section class="card card-pad space-y-4">
                <h2 class="section-title">Tagihan & pengingat</h2>
                <x-field label="Tanggal jatuh tempo setiap bulan" name="bill_due_day" hint="1–28"><input id="bill_due_day" type="number" min="1" max="28" name="bill_due_day" value="{{ old('bill_due_day', $values['bill_due_day']) }}" class="input w-32" required></x-field>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field label="Pengingat sebelum jatuh tempo (hari)" name="reminder_days_before" hint="Pisahkan dengan koma, mis. 3,1"><input id="reminder_days_before" name="reminder_days_before" value="{{ old('reminder_days_before', $values['reminder_days_before']) }}" class="input"></x-field>
                    <x-field label="Pengingat sesudah jatuh tempo (hari)" name="reminder_days_after" hint="mis. 1,7"><input id="reminder_days_after" name="reminder_days_after" value="{{ old('reminder_days_after', $values['reminder_days_after']) }}" class="input"></x-field>
                </div>
                <x-field label="Info pembayaran tunai" name="bank_info"><textarea id="bank_info" name="bank_info" rows="2" class="input">{{ old('bank_info', $values['bank_info']) }}</textarea></x-field>
            </section>
            <button class="btn btn-primary w-full">Simpan pengaturan</button>
        </form>
    </div>
@endsection
