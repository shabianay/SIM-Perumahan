@extends('layouts.app', ['title' => 'Beranda'])

@section('content')
    @php $total = $unpaid->sum('amount'); $overdue = $unpaid->filter->isOverdue(); @endphp
    <div class="mb-6">
        <p class="text-sm text-ink-soft">Selamat datang,</p>
        <h1 class="text-2xl font-extrabold tracking-tight">{{ auth()->user()->name }}</h1>
        <p class="mt-1 text-sm text-ink-soft">Unit {{ $unit->code }} · {{ $unit->houseType->name }}</p>
    </div>

    {{-- Kartu tagihan: bayar dalam ≤ 3 langkah --}}
    @if ($unpaid->isEmpty())
        <div class="flex items-center gap-4 rounded-2xl bg-forest-700 p-5 text-white">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-white/15"><x-icon name="check" class="size-6" /></span>
            <div>
                <p class="font-bold">Semua tagihan IPL lunas</p>
                <p class="text-sm text-forest-100">Terima kasih sudah membayar tepat waktu.</p>
            </div>
        </div>
    @else
        <div @class(['rounded-2xl p-5 text-white sm:p-6', 'bg-clay-600' => $overdue->isNotEmpty(), 'bg-forest-700' => $overdue->isEmpty()])>
            <p class="text-sm font-semibold opacity-90">{{ $overdue->isNotEmpty() ? 'Tagihan lewat jatuh tempo' : 'Tagihan belum dibayar' }}</p>
            <p class="mt-1 text-3xl font-extrabold tracking-tight tabular">{{ rupiah($total) }}</p>
            <p class="mt-1 text-sm opacity-90">{{ $unpaid->count() }} tagihan · jatuh tempo terdekat {{ tanggal($unpaid->first()->due_date, 'j F Y') }}</p>
            <a href="{{ route('resident.bills.show', $unpaid->first()) }}" class="btn mt-5 w-full bg-white text-ink hover:bg-paper sm:w-auto">
                Bayar IPL {{ $unpaid->first()->periodLabel() }} <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>
    @endif

    <nav class="stat-grid mt-4 grid-cols-3" aria-label="Pintasan">
        @foreach ([['resident.tickets.create', 'chat', 'Lapor keluhan'], ['resident.facilities.index', 'calendar', 'Pinjam fasilitas'], ['cash.report', 'wallet', 'Laporan kas']] as [$r, $icon, $label])
            <a href="{{ route($r) }}" class="flex min-h-16 flex-col items-center justify-center gap-1.5 bg-white px-2 py-3 text-center text-xs font-semibold text-ink transition-colors hover:bg-forest-50 sm:flex-row sm:justify-start sm:gap-3 sm:px-5 sm:text-left sm:text-sm">
                <x-icon :name="$icon" class="size-5 shrink-0 text-forest-600" />
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] xl:gap-8">
        {{-- Pengumuman (F-07: tampil di beranda) --}}
        <section aria-labelledby="pengumuman">
            <div class="flex items-center justify-between">
                <h2 id="pengumuman" class="section-title">Pengumuman</h2>
                <a href="{{ route('announcements.feed') }}" class="text-sm font-semibold text-forest-700">Semua</a>
            </div>
            <div class="list-card mt-3">
                @forelse ($announcements as $a)
                    <a href="{{ route('announcements.view', $a) }}" class="list-row">
                        <div class="flex items-center gap-2 text-xs text-ink-soft">
                            @if ($a->is_pinned)<x-badge color="clay">Disematkan</x-badge>@endif
                            <span>{{ $a->targetLabel() }}</span> · <span>{{ $a->published_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1.5 font-bold">{{ $a->title }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-ink-soft">{{ $a->body }}</p>
                    </a>
                @empty
                    <p class="p-5 text-sm text-ink-soft">Belum ada pengumuman.</p>
                @endforelse
            </div>
        </section>

        <div class="space-y-6">
            <section aria-labelledby="laporanku">
                <div class="flex items-center justify-between">
                    <h2 id="laporanku" class="section-title">Laporan saya</h2>
                    <a href="{{ route('resident.tickets.index') }}" class="text-sm font-semibold text-forest-700">Semua</a>
                </div>
                <div class="list-card mt-3">
                    @forelse ($tickets as $t)
                        <a href="{{ route('resident.tickets.show', $t) }}" class="list-row flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $t->title }}</p>
                                <p class="text-xs text-ink-soft">{{ $t->number }}</p>
                            </div>
                            @include('partials.ticket-status', ['ticket' => $t])
                        </a>
                    @empty
                        <p class="p-4 text-sm text-ink-soft sm:px-5">Tidak ada laporan yang sedang berjalan.</p>
                    @endforelse
                </div>
            </section>

            <section class="card card-pad" aria-labelledby="kas">
                <div class="flex items-center justify-between">
                    <h2 id="kas" class="section-title">Kas lingkungan</h2>
                    <span class="text-xs text-ink-soft">{{ $cash['label'] }}</span>
                </div>
                <p class="mt-3 text-sm text-ink-soft">Saldo saat ini</p>
                <p class="text-2xl font-extrabold tabular">{{ rupiah($cash['closing']) }}</p>
                <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-xs text-ink-soft">Masuk bulan ini</p><p class="font-bold text-forest-700 tabular">+{{ rupiah($cash['income_total']) }}</p></div>
                    <div><p class="text-xs text-ink-soft">Keluar bulan ini</p><p class="font-bold text-clay-600 tabular">−{{ rupiah($cash['expense_total']) }}</p></div>
                </div>
                <a href="{{ route('cash.report') }}" class="btn btn-secondary mt-4 w-full sm:w-auto">Lihat laporan lengkap</a>
            </section>
        </div>
    </div>
@endsection
