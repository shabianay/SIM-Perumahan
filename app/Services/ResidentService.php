<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResidentService
{
    /** Memberi akses aplikasi (akun warga, login OTP) kepada penghuni yang punya nomor HP. */
    public function grantAccess(Resident $resident): User
    {
        $phone = User::normalizePhone($resident->phone);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Nomor HP wajib diisi untuk membuat akun.']);
        }

        $user = User::where('phone', $phone)->first();
        if ($user && $user->role !== 'warga') {
            throw ValidationException::withMessages(['phone' => 'Nomor HP sudah dipakai akun staf.']);
        }
        if ($user && $user->resident && $user->resident->id !== $resident->id) {
            throw ValidationException::withMessages(['phone' => 'Nomor HP sudah terhubung ke penghuni lain ('.$user->resident->unit->code.').']);
        }

        $user ??= User::create(['name' => $resident->name, 'phone' => $phone, 'role' => 'warga']);
        $user->update(['name' => $resident->name, 'is_active' => true]);
        $resident->update(['user_id' => $user->id, 'phone' => $phone]);

        AuditLog::record('warga.akses_diberikan', $resident, ['unit' => $resident->unit->code]);

        return $user;
    }

    public function revokeAccess(Resident $resident): void
    {
        if ($resident->user) {
            $resident->user->update(['is_active' => false]);
            AuditLog::record('warga.akses_dicabut', $resident, ['unit' => $resident->unit->code]);
        }
        $resident->update(['user_id' => null]);
    }
}
