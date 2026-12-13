<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'role', 'is_active', 'last_active_at', 'data_consent_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'data_consent_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function resident(): HasOne
    {
        return $this->hasOne(Resident::class);
    }

    /** Unit milik/sewaan warga ini (null untuk staf). */
    public function unit(): ?Unit
    {
        return $this->resident?->unit;
    }

    /**
     * Mengeluarkan akun ini dari semua perangkat (sesi database + cookie "ingat saya"),
     * mis. setelah nomor login dipindahkan ke orang lain.
     */
    public function endAllSessions(?string $exceptSessionId = null): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', $this->id)
                ->when($exceptSessionId, fn ($q, $id) => $q->where('id', '!=', $id))
                ->delete();
        }
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function roleLabel(): string
    {
        return config("sim.roles.{$this->role}", $this->role);
    }

    /** Nomor HP dinormalisasi ke format 62xxxxxxxxxx. */
    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public function maskedPhone(): string
    {
        return substr($this->phone, 0, 5).str_repeat('•', max(strlen($this->phone) - 8, 0)).substr($this->phone, -3);
    }
}
