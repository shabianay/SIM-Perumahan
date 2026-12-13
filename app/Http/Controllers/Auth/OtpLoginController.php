<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OtpLoginController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function create()
    {
        return view('auth.login');
    }

    public function send(Request $request)
    {
        $request->validate(['phone' => 'required|string|min:9|max:20'], [], ['phone' => 'nomor HP']);
        $phone = User::normalizePhone($request->input('phone'));

        $user = User::where('phone', $phone)->where('is_active', true)->first();
        $request->session()->put('otp_phone', $phone);
        $request->session()->put('otp_remember', $request->boolean('remember'));

        // pesan sama untuk nomor terdaftar maupun tidak (tidak membocorkan data)
        $status = 'Jika nomor terdaftar, kode OTP telah dikirim lewat WhatsApp/SMS.';
        if ($user) {
            $code = $this->otp->issue($phone);
            if (config('sim.demo') && config('sim.otp.driver') === 'log') {
                $request->session()->flash('dev_otp', $code);
            }
        } else {
            Hash::make(Str::random(6)); // kerja yang sama agar waktu respons tidak membocorkan nomor terdaftar
        }

        return redirect()->route('login.verify')->with('status', $status);
    }

    public function verifyForm(Request $request)
    {
        if (! $request->session()->has('otp_phone')) {
            return redirect()->route('login');
        }

        return view('auth.verify', ['phone' => $request->session()->get('otp_phone')]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|digits:6'], [], ['code' => 'kode OTP']);
        $phone = $request->session()->get('otp_phone');
        abort_unless($phone, 419);

        $user = User::where('phone', $phone)->where('is_active', true)->first();
        $error = $user ? $this->otp->verify($phone, $request->input('code')) : 'Kode OTP salah.';
        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        Auth::login($user, remember: (bool) $request->session()->pull('otp_remember', false));
        $request->session()->forget('otp_phone');
        $request->session()->regenerate();
        $user->forceFill(['last_active_at' => now()])->save();
        AuditLog::record('masuk', $user, [], $user->id);

        return redirect()->intended(route('app.home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.home');
    }
}
