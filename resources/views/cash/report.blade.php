@extends('layouts.app', ['title' => 'Laporan kas'])

@section('content')
    <x-page-header title="Laporan kas lingkungan" :subtitle="$report['label']">
        <x-slot:actions>
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="bulan" value="{{ $report['month'] }}" max="{{ now()->format('Y-m') }}" class="input w-auto py-2" data-autosubmit aria-label="Pilih bulan">
            </form>
            <a href="{{ route('cash.report.pdf', ['bulan' => $report['month']]) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> PDF</a>
        </x-slot:actions>
    </x-page-header>
    @include('cash.summary')
@endsection
