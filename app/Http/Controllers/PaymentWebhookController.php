<?php

namespace App\Http\Controllers;

use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

/** Notifikasi status bayar dari payment gateway → status lunas otomatis. */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments)
    {
        if (! $payments->handleNotification($request)) {
            return response()->json(['message' => 'Tanda tangan tidak valid'], 403);
        }

        return response()->json(['message' => 'OK']);
    }
}
