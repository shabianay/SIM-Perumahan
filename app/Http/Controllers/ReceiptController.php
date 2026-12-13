<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** F-04: kuitansi bisa diunduh (PDF). */
class ReceiptController extends Controller
{
    public function show(Request $request, Payment $payment)
    {
        $user = $request->user();
        $payment->load('bill.unit.residents', 'recorder');

        $isOwnUnit = $user->hasRole('warga') && $payment->bill->unit->residents->contains('user_id', $user->id);
        abort_unless($isOwnUnit || $user->can('bills.manage'), 403);
        abort_unless($payment->status === 'paid', 404);

        $pdf = Pdf::loadView('pdf.receipt', ['payment' => $payment, 'bill' => $payment->bill, 'unit' => $payment->bill->unit])
            ->setPaper('a5', 'landscape');

        $name = 'kuitansi-'.str_replace('/', '-', $payment->receipt_number).'.pdf';

        return $request->boolean('lihat') ? $pdf->stream($name) : $pdf->download($name);
    }
}
