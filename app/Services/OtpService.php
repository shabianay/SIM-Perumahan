<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

use function Illuminate\Support\defer;

/**
 * F-01: login dengan nomor HP dan OTP.
 */
class OtpService
{
    public function __construct(private WhatsAppSender $sender) {}

    /** Membuat & mengirim kode. Mengembalikan kode mentah (dipakai hanya untuk mode pengembangan). */
    public function issue(string $phone): string
    {
        OtpCode::where('phone', $phone)->whereNull('consumed_at')->delete();

        $code = (string) random_int(100000, 999999);
        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(config('sim.otp.ttl_minutes')),
        ]);

        // dikirim setelah respons selesai: lama panggilan WhatsApp tidak membedakan nomor terdaftar
        $message = "Kode masuk SIM Perumahan: {$code}. Berlaku ".config('sim.otp.ttl_minutes').' menit. Jangan bagikan kode ini kepada siapa pun.';
        defer(fn () => $this->sender->send($phone, $message));

        return $code;
    }

    /** @return string|null pesan galat, atau null jika valid */
    public function verify(string $phone, string $code): ?string
    {
        $otp = OtpCode::where('phone', $phone)->whereNull('consumed_at')->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast()) {
            return 'Kode sudah kedaluwarsa. Silakan minta kode baru.';
        }
        // hitung percobaan secara atomik sebelum memeriksa kode: tebakan paralel tetap dibatasi
        $counted = OtpCode::whereKey($otp->id)->where('attempts', '<', config('sim.otp.max_attempts'))->increment('attempts');
        if (! $counted) {
            return 'Terlalu banyak percobaan. Silakan minta kode baru.';
        }
        if (! Hash::check($code, $otp->code_hash)) {
            return 'Kode OTP salah.';
        }

        $otp->update(['consumed_at' => now()]);

        return null;
    }
}
