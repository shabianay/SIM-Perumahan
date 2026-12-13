<?php

namespace App\Services\Payments;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F-04: bayar lewat QRIS / virtual account; catat tunai manual.
 * Status lunas otomatis, kuitansi terbit, dan kas tercatat.
 */
class PaymentService
{
    public function __construct(private PaymentGateway $gateway) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }

    public function createOnline(Bill $bill, User $payer, string $method, ?string $channel = null): Payment
    {
        // kunci tagihan: dua klik "Bayar" bersamaan tidak membuat dua kode bayar
        return DB::transaction(function () use ($bill, $payer, $method, $channel) {
            $bill = Bill::whereKey($bill->id)->lockForUpdate()->first();
            abort_if($bill->isPaid(), 422, 'Tagihan sudah lunas.');

            // pakai ulang transaksi yang masih berlaku agar tidak membuat kode bayar ganda
            $existing = $bill->payments()
                ->where('status', 'pending')->where('method', $method)
                ->when($channel, fn ($q) => $q->where('channel', $channel))
                ->where('expires_at', '>', now()->addMinutes(5))
                ->first();
            if ($existing) {
                return $existing;
            }

            $payment = new Payment([
                'bill_id' => $bill->id,
                'user_id' => $payer->id,
                'method' => $method,
                'channel' => $method === 'va' ? $channel : null,
                'amount' => $bill->amount,
                'status' => 'pending',
                'gateway' => $this->gateway->name(),
                'external_id' => 'IPL-'.$bill->id.'-'.Str::upper(Str::random(8)),
            ]);
            $this->gateway->charge($payment);
            $payment->save();

            AuditLog::record('pembayaran.dibuat', $payment, ['bill' => $bill->number, 'method' => $payment->methodLabel()], $payer->id);

            return $payment;
        });
    }

    public function recordCash(Bill $bill, User $recorder, ?CarbonInterface $paidAt = null): Payment
    {
        // cek "sudah lunas" di dalam kunci: klik ganda tidak mencatat tunai dua kali
        return DB::transaction(function () use ($bill, $recorder, $paidAt) {
            $bill = Bill::whereKey($bill->id)->lockForUpdate()->first();
            if ($bill->isPaid()) {
                throw ValidationException::withMessages(['paid_at' => 'Tagihan sudah lunas.']);
            }

            $payment = Payment::create([
                'bill_id' => $bill->id,
                'method' => 'tunai',
                'amount' => $bill->amount,
                'status' => 'pending',
                'recorded_by' => $recorder->id,
            ]);

            return $this->markPaid($payment, $paidAt ?? now(), ['recorded_by' => $recorder->name], $recorder->id);
        });
    }

    /** Idempoten: notifikasi ganda dari gateway tidak menggandakan kas. */
    public function markPaid(Payment $payment, ?CarbonInterface $paidAt = null, array $payload = [], ?int $actorId = null): Payment
    {
        $paidAt ??= now();

        $result = DB::transaction(function () use ($payment, $paidAt, $payload, $actorId) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status === 'paid') {
                return [$payment, false];
            }
            $bill = Bill::whereKey($payment->bill_id)->lockForUpdate()->first();

            $payment->fill([
                'status' => 'paid',
                'paid_at' => $paidAt,
                'receipt_number' => 'KW-'.$paidAt->format('Ym').'-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
                'payload' => array_merge($payment->payload ?? [], $payload ? ['notification' => $payload] : []),
            ])->save();

            if ($bill->isPaid()) {
                // pembayaran ganda untuk tagihan yang sama: dicatat untuk ditindaklanjuti bendahara
                AuditLog::record('pembayaran.ganda', $payment, ['bill' => $bill->number], $actorId);

                return [$payment, false];
            }

            $bill->update(['status' => 'lunas', 'paid_at' => $paidAt]);

            // kode bayar lain untuk tagihan ini tidak berlaku lagi (warga tidak membayar dua kali)
            Payment::where('bill_id', $bill->id)->whereKeyNot($payment->id)->where('status', 'pending')->update(['status' => 'expired']);

            CashTransaction::create([
                'type' => 'masuk',
                'category' => 'Iuran IPL',
                'amount' => $payment->amount,
                'transaction_date' => $paidAt->toDateString(),
                'description' => 'IPL '.period_label($bill->period).' — '.$bill->unit->code.' ('.$payment->methodLabel().')',
                'payment_id' => $payment->id,
                'created_by' => $actorId,
            ]);

            AuditLog::record('pembayaran.lunas', $payment, [
                'bill' => $bill->number, 'amount' => $payment->amount, 'method' => $payment->methodLabel(), 'receipt' => $payment->receipt_number,
            ], $actorId);

            return [$payment, true];
        });

        [$payment, $fresh] = $result;

        if ($fresh) {
            $bill = $payment->bill()->with('unit.residents.user')->first();
            foreach ($bill->unit->residents as $resident) {
                $resident->user?->notify(new GeneralNotification(
                    'Pembayaran diterima',
                    'IPL '.period_label($bill->period).' unit '.$bill->unit->code.' lunas. Kuitansi '.$payment->receipt_number.'.',
                    route('resident.bills.show', $bill),
                ));
            }
        }

        return $payment;
    }

    /** @return bool false bila tanda tangan tidak valid */
    public function handleNotification(Request $request): bool
    {
        $data = $this->gateway->parseNotification($request);
        if (! $data) {
            return false;
        }

        $payment = Payment::where('external_id', $data['external_id'])->first();
        if (! $payment) {
            return true; // bukan transaksi kita; jangan minta gateway mengulang
        }

        if ($data['status'] === 'paid' && isset($data['amount']) && $data['amount'] !== (int) $payment->amount) {
            // nominal tidak sama dengan tagihan: jangan lunaskan, serahkan ke bendahara
            AuditLog::record('pembayaran.nominal_tidak_cocok', $payment, ['diharapkan' => $payment->amount, 'diterima' => $data['amount']]);

            return true;
        }

        match ($data['status']) {
            'paid' => $this->markPaid($payment, now(), $data['payload']),
            'expired', 'failed' => $payment->status === 'pending' ? $payment->update(['status' => $data['status']]) : null,
            default => null,
        };

        return true;
    }
}
