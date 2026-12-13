<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConstructionUpdate extends Model
{
    protected $fillable = ['unit_id', 'percent', 'photo_path', 'note', 'reported_at', 'user_id'];

    protected function casts(): array
    {
        return ['reported_at' => 'date', 'percent' => 'integer'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
