<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /** Membuat transaksi di gateway, mengisi external_id/va_number/qr_string/expires_at pada $payment (belum disimpan). */
    public function charge(Payment $payment): void;

    /**
     * Memvalidasi & menerjemahkan notifikasi (webhook) dari gateway.
     *
     * @return array{external_id:string, status:string, amount?:int, payload:array}|null null jika tanda tangan tidak valid
     */
    public function parseNotification(Request $request): ?array;
}
