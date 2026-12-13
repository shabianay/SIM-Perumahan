<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $values = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);

        return view('admin.settings', compact('values'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'estate_name' => 'required|string|max:100',
            'estate_tagline' => 'nullable|string|max:150',
            'estate_address' => 'required|string|max:255',
            'estate_lat' => 'required|numeric|between:-90,90',
            'estate_lng' => 'required|numeric|between:-180,180',
            'marketing_whatsapp' => 'required|string|max:20',
            'bill_due_day' => 'required|integer|min:1|max:28',
            'reminder_days_before' => ['nullable', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/'],
            'reminder_days_after' => ['nullable', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/'],
            'bank_info' => 'nullable|string|max:500',
        ], ['regex' => 'Gunakan angka hari dipisah koma, mis. 3,1.']);
        $data['marketing_whatsapp'] = User::normalizePhone($data['marketing_whatsapp']);

        Setting::put($data);
        AuditLog::record('pengaturan.diubah', null, $data);

        return back()->with('status', 'Pengaturan disimpan.');
    }
}
