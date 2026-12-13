<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Lead;
use App\Models\Ticket;
use App\Models\Unit;
use App\Support\CashReport;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** F-10: ringkasan tunggakan, kas, dan tiket terbuka — filter per bulan dan blok. */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('bulan')) ? $request->input('bulan') : now()->format('Y-m');
        $block = $request->input('blok') ?: null;
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        $inBlock = fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('block', $block));

        $bills = Bill::where('period', $month)->when($block, $inBlock)->get();
        $paid = $bills->where('status', 'lunas');
        $paidOnTime = $paid->filter(fn ($b) => $b->paid_at && $b->paid_at->lte($b->due_date->copy()->endOfDay()));

        $arrears = Bill::unpaid()->when($block, $inBlock)->where('period', '<=', $month)->whereDate('due_date', '<', min(today(), $end))
            ->with('unit')->get();

        $openTickets = Ticket::open()->when($block, $inBlock)->get();
        $closedInMonth = Ticket::whereBetween('closed_at', [$start, $end])->when($block, $inBlock)->get();
        $slaMet = $closedInMonth->filter(fn ($t) => ! $t->isBreachingSla());

        $occupiedUnits = Unit::where('sales_status', 'terjual')->when($block, fn ($q) => $q->where('block', $block));
        $activeUnits = (clone $occupiedUnits)->whereHas('residents.user', fn ($q) => $q->whereBetween('last_active_at', [$start, $end]))->count();

        // ringkasan per blok: 4 query agregat (bukan 4 query untuk setiap blok)
        $billsByBlock = Bill::join('units', 'units.id', '=', 'bills.unit_id')->where('bills.period', $month)
            ->selectRaw("units.block, count(*) as total, sum(case when bills.status = 'lunas' then 1 else 0 end) as paid")
            ->groupBy('units.block')->get()->keyBy('block');
        $arrearsByBlock = Bill::join('units', 'units.id', '=', 'bills.unit_id')
            ->where('bills.status', 'belum_bayar')->whereDate('bills.due_date', '<', today())
            ->groupBy('units.block')->selectRaw('units.block, sum(bills.amount) as amount')->pluck('amount', 'block');
        $ticketsByBlock = Ticket::join('units', 'units.id', '=', 'tickets.unit_id')->whereIn('tickets.status', Ticket::OPEN)
            ->groupBy('units.block')->selectRaw('units.block, count(*) as total')->pluck('total', 'block');

        $perBlock = Unit::query()
            ->selectRaw('block, count(*) as units')
            ->selectRaw("sum(case when sales_status = 'terjual' then 1 else 0 end) as sold")
            ->groupBy('block')->orderBy('block')->get()
            ->each(function ($row) use ($billsByBlock, $arrearsByBlock, $ticketsByBlock) {
                $row->bills = (int) ($billsByBlock[$row->block]->total ?? 0);
                $row->paid = (int) ($billsByBlock[$row->block]->paid ?? 0);
                $row->arrears = (int) ($arrearsByBlock[$row->block] ?? 0);
                $row->open_tickets = (int) ($ticketsByBlock[$row->block] ?? 0);
            });

        return view('admin.dashboard', [
            'month' => $month,
            'block' => $block,
            'blocks' => Unit::distinct()->orderBy('block')->pluck('block'),
            'bills' => [
                'count' => $bills->count(),
                'amount' => (int) $bills->sum('amount'),
                'paid_count' => $paid->count(),
                'paid_amount' => (int) $paid->sum('amount'),
                'unpaid_amount' => (int) $bills->where('status', 'belum_bayar')->sum('amount'),
                'on_time_rate' => $bills->count() ? round($paidOnTime->count() / $bills->count() * 100) : null,
            ],
            'arrears' => [
                'amount' => (int) $arrears->sum('amount'),
                'bills' => $arrears->count(),
                'units' => $arrears->pluck('unit_id')->unique()->count(),
                'top' => $arrears->groupBy('unit_id')->map(fn ($g) => ['unit' => $g->first()->unit, 'count' => $g->count(), 'amount' => (int) $g->sum('amount')])->sortByDesc('amount')->take(8),
            ],
            'cash' => CashReport::for($month),
            'tickets' => [
                'open' => $openTickets->count(),
                'unassigned' => $openTickets->where('status', 'baru')->count(),
                'overdue' => $openTickets->filter->isBreachingSla()->count(),
                'closed' => $closedInMonth->count(),
                'sla_rate' => $closedInMonth->count() ? round($slaMet->count() / $closedInMonth->count() * 100) : null,
                'by_category' => $openTickets->groupBy('category')->map->count()->sortDesc(),
            ],
            'adoption' => [
                'active' => $activeUnits,
                'total' => $occupiedUnits->count(),
            ],
            'sales' => Unit::when($block, fn ($q) => $q->where('block', $block))->selectRaw('sales_status, count(*) as total')->groupBy('sales_status')->pluck('total', 'sales_status'),
            'leads' => Lead::whereBetween('created_at', [$start, $end])->count(),
            'perBlock' => $perBlock,
        ]);
    }
}
