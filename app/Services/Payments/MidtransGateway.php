<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Midtrans Core API: QRIS dan Virtual Account (bank_transfer).
 */
class MidtransGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'midtrans';
    }

    private function baseUrl(): string
    {
        return config('services.midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    public function charge(Payment $payment): void
    {
        $body = [
            'transaction_details' => ['order_id' => $payment->external_id, 'gross_amount' => $payment->amount],
            'custom_expiry' => ['expiry_duration' => config('sim.payment.expiry_minutes'), 'unit' => 'minute'],
        ];

        if ($payment->method === 'qris') {
            $body += ['payment_type' => 'qris', 'qris' => ['acquirer' => 'gopay']];
        } elseif ($payment->channel === 'permata') {
            $body += ['payment_type' => 'permata'];
        } else {
            $body += ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => $payment->channel]];
        }

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()->timeout(20)
            ->post($this->baseUrl().'/v2/charge', $body);

        $data = $response->json() ?? [];
        if (! $response->successful() || ! in_array($data['status_code'] ?? null, ['200', '201'], true)) {
            throw new RuntimeException('Gateway pembayaran menolak transaksi: '.($data['status_message'] ?? $response->status()));
        }

        $payment->qr_string = $data['qr_string'] ?? null;
        $payment->va_number = $data['va_numbers'][0]['va_number'] ?? $data['permata_va_number'] ?? null;
        $payment->expires_at = isset($data['expiry_time']) ? Carbon::parse($data['expiry_time'], 'Asia/Jakarta') : now()->addMinutes(config('sim.payment.expiry_minutes'));
        $payment->payload = $data;
    }

    public function parseNotification(Request $request): ?array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            // tanpa server key tanda tangan bisa dihitung siapa saja: tolak semua notifikasi
            report(new RuntimeException('Webhook Midtrans ditolak: MIDTRANS_SERVER_KEY belum diisi.'));

            return null;
        }

        $field = fn (string $key) => is_scalar($v = $request->input($key)) ? (string) $v : '';
        $orderId = $field('order_id');
        $expected = hash('sha512', $orderId.$field('status_code').$field('gross_amount').$serverKey);

        if ($orderId === '' || ! hash_equals($expected, $field('signature_key'))) {
            return null;
        }

        $status = match ($field('transaction_status')) {
            'settlement' => 'paid',
            // kartu: hanya "accept" yang dianggap lunas; "challenge" menunggu tinjauan, "deny" gagal
            'capture' => match ($field('fraud_status')) {
                '', 'accept' => 'paid',
                'deny' => 'failed',
                default => 'pending',
            },
            'expire' => 'expired',
            'deny', 'cancel', 'failure' => 'failed',
            default => 'pending',
        };

        return ['external_id' => $orderId, 'status' => $status, 'amount' => (int) round((float) $field('gross_amount')), 'payload' => $request->all()];
    }
}
