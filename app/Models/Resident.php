<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resident extends Model
{
    protected $fillable = ['unit_id', 'user_id', 'name', 'phone', 'relation', 'is_primary', 'nik', 'moved_in_at'];

    protected $hidden = ['nik'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'nik' => 'encrypted', // data sensitif dienkripsi (UU PDP)
            'moved_in_at' => 'date',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function relationLabel(): string
    {
        return config("sim.resident_relations.{$this->relation}", $this->relation);
    }

    public function maskedNik(): ?string
    {
        return $this->nik ? substr($this->nik, 0, 4).str_repeat('•', 8).substr($this->nik, -4) : null;
    }
}
