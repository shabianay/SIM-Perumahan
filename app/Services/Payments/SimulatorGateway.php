<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Gateway tiruan untuk uji coba lokal: menghasilkan QRIS & nomor VA palsu.
 * Notifikasi ditandatangani HMAC-SHA256 memakai APP_KEY.
 */
class SimulatorGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulator';
    }

    public function charge(Payment $payment): void
    {
        $payment->expires_at = now()->addMinutes(config('sim.payment.expiry_minutes'));

        if ($payment->method === 'qris') {
            $payment->qr_string = '00020101021226670016ID.SIMULATOR.WWW01189360000000000000000215'
                .$payment->external_id.'5204829953033605405'.$payment->amount.'5802ID5913SIM PERUMAHAN6005BOGOR6304ABCD';
        } else {
            $prefix = ['bca' => '70012', 'bni' => '98812', 'bri' => '26215', 'permata' => '85281'][$payment->channel] ?? '88080';
            $payment->va_number = $prefix.str_pad((string) $payment->bill_id, 6, '0', STR_PAD_LEFT).random_int(10000, 99999);
        }

        $payment->payload = ['simulated' => true];
    }

    public static function sign(string $externalId, string $status): string
    {
        return hash_hmac('sha256', $externalId.'|'.$status, (string) config('app.key'));
    }

    public function parseNotification(Request $request): ?array
    {
        $field = fn (string $key) => is_scalar($v = $request->input($key)) ? (string) $v : '';
        $id = $field('external_id');
        $status = $field('status');

        if ($id === '' || ! hash_equals(self::sign($id, $status), $field('signature'))) {
            return null;
        }

        return ['external_id' => $id, 'status' => $status, 'payload' => $request->except('signature')];
    }
}
