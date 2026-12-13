<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = ['facility_id', 'user_id', 'unit_id', 'start_at', 'end_at', 'purpose', 'status'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** Reservasi aktif yang tumpang tindih dengan rentang waktu (F-11: jadwal bentrok ditolak). */
    public function scopeOverlapping(Builder $q, int $facilityId, $start, $end): Builder
    {
        return $q->where('facility_id', $facilityId)
            ->where('status', 'disetujui')
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start);
    }
}
