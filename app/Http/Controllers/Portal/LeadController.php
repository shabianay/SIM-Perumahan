<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;

/**
 * F-16: peminat tercatat beserta unit yang dipilih, dengan persetujuan data.
 */
class LeadController extends Controller
{
    public function store(Request $request, string $code)
    {
        $unit = Unit::published()->where('code', $code)->firstOrFail();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|min:9|max:20',
            'email' => 'nullable|email|max:100',
            'message' => 'nullable|string|max:1000',
            'consent' => 'accepted',
            'channel' => 'nullable|in:formulir,whatsapp',
        ], [
            'consent.accepted' => 'Anda perlu menyetujui penggunaan data untuk dihubungi tim pemasaran.',
        ]);

        $lead = Lead::create([
            'unit_id' => $unit->id,
            'name' => $data['name'],
            'phone' => User::normalizePhone($data['phone']),
            'email' => $data['email'] ?? null,
            'message' => $data['message'] ?? null,
            'source' => $data['channel'] ?? 'formulir',
            'consent_at' => now(),
        ]);

        foreach (User::whereIn('role', ['pemasaran'])->where('is_active', true)->get() as $marketer) {
            $marketer->notify(new GeneralNotification('Peminat baru: '.$unit->code, $lead->name.' tertarik dengan unit '.$unit->code.'.', route('admin.leads.index')));
        }

        if (($data['channel'] ?? null) === 'whatsapp') {
            $text = "Halo, saya {$lead->name}. Saya tertarik dengan unit {$unit->code} ({$unit->houseType->name}, ".rupiah($unit->price).'). '.($lead->message ?? '');

            return redirect()->away('https://wa.me/'.Setting::get('marketing_whatsapp').'?text='.rawurlencode(trim($text)));
        }

        return back()->with('lead_sent', 'Terima kasih! Tim pemasaran akan menghubungi Anda.');
    }
}
