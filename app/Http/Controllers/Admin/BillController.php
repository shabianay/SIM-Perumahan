<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Unit;
use App\Services\BillingService;
use App\Services\Payments\PaymentService;
use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function index(Request $request)
    {
        $period = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('periode')) ? $request->input('periode') : now()->format('Y-m');
        $status = $request->input('status');

        $base = Bill::where('period', $period)
            ->when($request->input('blok'), fn ($q, $b) => $q->whereHas('unit', fn ($u) => $u->where('block', $b)));

        $bills = (clone $base)->with(['unit.owner', 'unit.tenant', 'paidPayment'])
            ->when($status === 'lunas', fn ($q) => $q->where('status', 'lunas'))
            ->when($status === 'belum_bayar', fn ($q) => $q->where('status', 'belum_bayar'))
            ->when($status === 'menunggak', fn ($q) => $q->where('status', 'belum_bayar')->whereDate('due_date', '<', today()))
            ->join('units', 'units.id', '=', 'bills.unit_id')
            ->orderBy('units.block')->orderByRaw('CAST(units.number AS UNSIGNED)')
            ->select('bills.*')
            ->paginate(30)->withQueryString();

        $summary = (clone $base)->toBase()
            ->selectRaw('count(*) as count, coalesce(sum(amount), 0) as amount')
            ->selectRaw("sum(case when status = 'lunas' then 1 else 0 end) as paid")
            ->selectRaw("coalesce(sum(case when status = 'lunas' then amount else 0 end), 0) as paid_amount")
            ->selectRaw("sum(case when status = 'belum_bayar' and due_date < ? then 1 else 0 end) as overdue", [today()->toDateString()])
            ->first();

        return view('admin.bills.index', [
            'bills' => $bills,
            'period' => $period,
            'blocks' => Unit::distinct()->orderBy('block')->pluck('block'),
            'summary' => array_map('intval', (array) $summary),
            'periods' => collect(range(-1, 11))->map(fn ($i) => now()->startOfMonth()->subMonths($i)->format('Y-m'))
                ->merge(Bill::distinct()->pluck('period'))->unique()->sortDesc()->values(),
        ]);
    }

    public function generate(Request $request, BillingService $billing)
    {
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']], [], ['period' => 'periode']);
        if (Carbon::createFromFormat('Y-m-d', $data['period'].'-01')->gt(now()->startOfMonth()->addMonth())) {
            return back()->withErrors(['period' => 'Periode terlalu jauh ke depan.']);
        }

        $result = $billing->generate($data['period']);

        return redirect()->route('admin.bills.index', ['periode' => $data['period']])
            ->with('status', 'Tagihan '.period_label($data['period']).": {$result['created']} dibuat, {$result['skipped']} sudah ada (tidak digandakan).");
    }

    public function remind(ReminderService $reminders)
    {
        $n = $reminders->run();

        return back()->with('status', "Pengingat terjadwal hari ini dikirim untuk {$n} tagihan.");
    }

    public function show(Bill $bill)
    {
        $bill->load(['unit.residents', 'payments.recorder', 'payments.user']);

        return view('admin.bills.show', compact('bill'));
    }

    /** Pembayaran tunai dicatat manual oleh bendahara, lalu mengikuti status dan kuitansi yang sama. */
    public function cash(Request $request, Bill $bill, PaymentService $payments)
    {
        $data = $request->validate(['paid_at' => 'required|date|before_or_equal:today'], [], ['paid_at' => 'tanggal bayar']);
        if ($bill->isPaid()) {
            return back()->withErrors(['paid_at' => 'Tagihan sudah lunas.']);
        }
        $payment = $payments->recordCash($bill, $request->user(), Carbon::parse($data['paid_at'])->setTimeFrom(now()));

        return back()->with('status', 'Pembayaran tunai dicatat. Kuitansi '.$payment->receipt_number.'.');
    }

    public function payments(Request $request)
    {
        $payments = Payment::with(['bill.unit', 'recorder'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('metode'), fn ($q, $m) => $q->where('method', $m))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.bills.payments', compact('payments'));
    }
}
