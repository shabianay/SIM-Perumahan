<?php

namespace App\Http\Controllers\Resident;

use App\Models\Bill;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Bayar dalam ≤ 3 langkah: (1) buka tagihan, (2) pilih QRIS/VA, (3) bayar → status lunas otomatis.
 */
class BillController extends ResidentController
{
    public function __construct(private PaymentService $payments) {}

    private function ownBill(Request $request, Bill $bill): Bill
    {
        abort_unless($bill->unit_id === $this->currentUnit($request)->id, 404);

        return $bill;
    }

    private function ownPayment(Request $request, Payment $payment): Payment
    {
        $this->ownBill($request, $payment->bill);

        return $payment;
    }

    public function index(Request $request)
    {
        $unit = $this->currentUnit($request);

        return view('resident.bills.index', [
            'unit' => $unit,
            'unpaid' => $unit->bills()->unpaid()->orderBy('period')->get(),
            'paid' => $unit->bills()->where('status', 'lunas')->with('paidPayment')->orderByDesc('period')->paginate(12),
        ]);
    }

    public function show(Request $request, Bill $bill)
    {
        $this->ownBill($request, $bill)->load(['unit', 'paidPayment']);
        $pending = $bill->payments()->where('status', 'pending')->where('expires_at', '>', now())->first();

        return view('resident.bills.show', compact('bill', 'pending'));
    }

    public function pay(Request $request, Bill $bill)
    {
        $this->ownBill($request, $bill);
        $data = $request->validate([
            'method' => 'required|in:qris,va',
            'channel' => 'required_if:method,va|nullable|in:'.implode(',', array_keys(config('sim.va_banks'))),
        ], ['channel.required_if' => 'Pilih bank untuk virtual account.']);

        if ($bill->isPaid()) {
            return redirect()->route('resident.bills.show', $bill)->with('status', 'Tagihan ini sudah lunas.');
        }

        try {
            $payment = $this->payments->createOnline($bill, $request->user(), $data['method'], $data['channel'] ?? null);
        } catch (RuntimeException $e) {
            report($e);

            return back()->withErrors(['method' => 'Gateway pembayaran sedang bermasalah. Coba lagi beberapa saat atau bayar tunai ke bendahara.']);
        }

        return redirect()->route('resident.payments.show', $payment);
    }

    public function payment(Request $request, Payment $payment)
    {
        $this->ownPayment($request, $payment)->load('bill.unit');

        return view('resident.bills.payment', [
            'payment' => $payment,
            'simulator' => $payment->gateway === 'simulator' && (config('sim.demo') || ! app()->environment('production')),
        ]);
    }

    public function paymentStatus(Request $request, Payment $payment)
    {
        $this->ownPayment($request, $payment);

        return response()->json([
            'status' => $payment->fresh()->status,
            'redirect' => route('resident.bills.show', $payment->bill_id),
        ]);
    }

    /** Hanya untuk gateway simulator (uji coba): meniru notifikasi lunas dari gateway. */
    public function simulate(Request $request, Payment $payment)
    {
        $this->ownPayment($request, $payment);
        abort_unless($payment->gateway === 'simulator' && (config('sim.demo') || ! app()->environment('production')), 404);

        $this->payments->markPaid($payment, now(), ['simulated' => true]);

        return redirect()->route('resident.bills.show', $payment->bill_id)->with('status', 'Pembayaran berhasil. Tagihan lunas.');
    }
}
