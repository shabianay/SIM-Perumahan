@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <x-page-header title="Dashboard" :subtitle="period_label($month).($block ? ' · Blok '.$block : ' · Semua blok')">
        <x-slot:actions>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="month" name="bulan" value="{{ $month }}" max="{{ now()->format('Y-m') }}" class="input w-auto py-2" aria-label="Bulan">
                <select name="blok" class="input w-auto py-2" aria-label="Blok">
                    <option value="">Semua blok</option>
                    @foreach ($blocks as $b)
                        <option value="{{ $b }}" @selected($block === $b)>Blok {{ $b }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">Terapkan</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @php
        $paidPct = $bills['count'] ? round($bills['paid_count'] / $bills['count'] * 100) : 0;
        $adoptPct = $adoption['total'] ? round($adoption['active'] / $adoption['total'] * 100) : 0;
        $target = fn ($value, $goal) => $value === null ? 'text-ink-soft' : ($value >= $goal ? 'text-forest-700' : 'text-clay-600');
    @endphp

    {{-- KPI utama --}}
    <div class="stat-grid grid-cols-2 xl:grid-cols-4">
        <x-stat label="Tunggakan" :value="rupiah($arrears['amount'])" :hint="$arrears['bills'].' tagihan dari '.$arrears['units'].' rumah'" :tone="$arrears['amount'] ? 'danger' : 'good'" />
        <x-stat label="IPL {{ period_label($month) }} terbayar" :value="$bills['paid_count'].' / '.$bills['count']" :hint="rupiah($bills['paid_amount']).' dari '.rupiah($bills['amount'])">
            <x-progress :value="$paidPct" size="sm" class="mt-3" />
        </x-stat>
        <x-stat label="Saldo kas akhir bulan" :value="rupiah($cash['closing'])" :hint="'Masuk '.rupiah_short($cash['income_total']).' · keluar '.rupiah_short($cash['expense_total'])" />
        <x-stat label="Tiket terbuka" :value="$tickets['open']" :hint="$tickets['unassigned'].' belum ditugaskan · '.$tickets['overdue'].' lewat SLA'" :tone="$tickets['overdue'] ? 'danger' : 'default'" />
    </div>

    {{-- Target PRD --}}
    <section class="card card-pad mt-6" aria-labelledby="target">
        <h2 id="target" class="section-title">Capaian terhadap target</h2>
        <div class="mt-4 grid gap-5 sm:grid-cols-3">
            <div>
                <p class="text-sm text-ink-soft">Lunas sebelum jatuh tempo</p>
                <p class="mt-1 text-2xl font-extrabold tabular {{ $target($bills['on_time_rate'], 85) }}">{{ $bills['on_time_rate'] ?? '—' }}{{ $bills['on_time_rate'] !== null ? '%' : '' }}</p>
                <p class="text-xs text-ink-soft">Target ≥ 85%</p>
            </div>
            <div>
                <p class="text-sm text-ink-soft">Tiket selesai sesuai SLA</p>
                <p class="mt-1 text-2xl font-extrabold tabular {{ $target($tickets['sla_rate'], 90) }}">{{ $tickets['sla_rate'] ?? '—' }}{{ $tickets['sla_rate'] !== null ? '%' : '' }}</p>
                <p class="text-xs text-ink-soft">Target ≥ 90% · {{ $tickets['closed'] }} tiket ditutup bulan ini</p>
            </div>
            <div>
                <p class="text-sm text-ink-soft">Rumah dengan akun aktif</p>
                <p class="mt-1 text-2xl font-extrabold tabular {{ $target($adoptPct, 70) }}">{{ $adoptPct }}%</p>
                <p class="text-xs text-ink-soft">Target ≥ 70% · {{ $adoption['active'] }} dari {{ $adoption['total'] }} rumah</p>
            </div>
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        {{-- Per blok --}}
        <section aria-labelledby="perblok">
            <h2 id="perblok" class="section-title">Ringkasan per blok</h2>
            <div class="table-wrap mt-3">
                <table class="table">
                    <thead><tr><th>Blok</th><th class="text-right">Unit huni</th><th>IPL {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->translatedFormat('M') }}</th><th class="text-right">Tunggakan</th><th class="text-right">Tiket</th></tr></thead>
                    <tbody>
                        @foreach ($perBlock as $row)
                            @php $pct = $row->bills ? round($row->paid / $row->bills * 100) : 0; @endphp
                            <tr @class(['bg-forest-50/60' => $block === $row->block])>
                                <td><a href="{{ route('admin.dashboard', ['bulan' => $month, 'blok' => $row->block]) }}" class="font-bold text-forest-700 hover:underline">{{ $row->block }}</a></td>
                                <td class="text-right tabular">{{ $row->sold }}/{{ $row->units }}</td>
                                <td class="min-w-36">
                                    @if ($row->bills)
                                        <div class="flex items-center gap-2"><x-progress :value="$pct" size="sm" class="w-20" /><span class="text-xs tabular">{{ $row->paid }}/{{ $row->bills }}</span></div>
                                    @else
                                        <span class="text-xs text-ink-soft">—</span>
                                    @endif
                                </td>
                                <td class="text-right font-semibold tabular {{ $row->arrears ? 'text-red-700' : 'text-ink-soft' }}">{{ $row->arrears ? rupiah($row->arrears) : '—' }}</td>
                                <td class="text-right tabular">{{ $row->open_tickets ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Tunggakan terbesar --}}
        <section aria-labelledby="menunggak">
            <div class="flex items-center justify-between">
                <h2 id="menunggak" class="section-title">Tunggakan terbesar</h2>
                @can('bills.manage')<a href="{{ route('admin.bills.index', ['status' => 'menunggak']) }}" class="text-sm font-semibold text-forest-700">Tagihan</a>@endcan
            </div>
            <div class="card mt-3 divide-y divide-line">
                @forelse ($arrears['top'] as $row)
                    <a href="{{ auth()->user()->can('units.view') ? route('admin.units.show', $row['unit']) : route('admin.bills.index', ['status' => 'menunggak', 'blok' => $row['unit']->block]) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-paper/60">
                        <span><span class="font-bold">{{ $row['unit']->code }}</span> <span class="text-xs text-ink-soft">· {{ $row['count'] }} bulan</span></span>
                        <span class="font-semibold text-red-700 tabular">{{ rupiah($row['amount']) }}</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-sm text-ink-soft">Tidak ada tunggakan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        <section class="card card-pad" aria-labelledby="tiketkat">
            <div class="flex items-center justify-between">
                <h2 id="tiketkat" class="section-title">Tiket terbuka per kategori</h2>
                @can('tickets.work')<a href="{{ route('admin.tickets.index') }}" class="text-sm font-semibold text-forest-700">Buka</a>@endcan
            </div>
            @php $maxCat = max(1, $tickets['by_category']->max() ?? 1); @endphp
            <ul class="mt-4 space-y-3">
                @forelse ($tickets['by_category'] as $cat => $n)
                    <li>
                        <div class="flex justify-between text-sm"><span>{{ config("sim.ticket_categories.$cat.label", $cat) }}</span><span class="font-bold tabular">{{ $n }}</span></div>
                        <div class="mt-1 h-2 rounded-full bg-paper-2"><div class="h-full rounded-full bg-clay-500" style="width: {{ round($n / $maxCat * 100) }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-ink-soft">Tidak ada tiket terbuka.</li>
                @endforelse
            </ul>
        </section>
        <section class="card card-pad" aria-labelledby="penjualan">
            <h2 id="penjualan" class="section-title">Status unit</h2>
            @php $totalUnits = max(1, $sales->sum()); @endphp
            <div class="mt-4 flex h-3 overflow-hidden rounded-full">
                @foreach (['terjual' => 'bg-sold', 'dipesan' => 'bg-booked', 'tersedia' => 'bg-avail'] as $s => $c)
                    <div class="{{ $c }}" style="width: {{ ($sales[$s] ?? 0) / $totalUnits * 100 }}%"></div>
                @endforeach
            </div>
            <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
                @foreach (['tersedia', 'dipesan', 'terjual'] as $s)
                    <div><dt><x-status :status="$s" /></dt><dd class="mt-1 text-xl font-extrabold tabular">{{ $sales[$s] ?? 0 }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-4 text-sm text-ink-soft">{{ $leads }} peminat baru di {{ period_label($month) }}.</p>
        </section>
    </div>
@endsection
