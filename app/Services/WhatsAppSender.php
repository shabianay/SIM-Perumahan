<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim pesan WhatsApp untuk OTP & pengingat.
 * Driver "log" menulis ke storage/logs (pengembangan); driver "fonnte" memakai API Fonnte.
 */
class WhatsAppSender
{
    public function send(string $phone, string $message): bool
    {
        $driver = config('sim.otp.driver');

        if ($driver === 'fonnte' && config('services.fonnte.token')) {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => config('services.fonnte.token')])
                ->timeout(10)
                ->post(config('services.fonnte.url'), ['target' => $phone, 'message' => $message]);

            if (! $response->successful()) {
                Log::warning('Gagal mengirim WhatsApp', ['status' => $response->status()]);

                return false;
            }

            return true;
        }

        Log::info("[WhatsApp:{$phone}] {$message}");

        return true;
    }
}
