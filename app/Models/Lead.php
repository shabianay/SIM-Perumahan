<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    protected $fillable = ['unit_id', 'name', 'phone', 'email', 'message', 'source', 'consent_at', 'status', 'assigned_to', 'notes', 'contacted_at'];

    protected function casts(): array
    {
        return ['consent_at' => 'datetime', 'contacted_at' => 'datetime'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function statusLabel(): string
    {
        return config("sim.lead_status.{$this->status}", $this->status);
    }
}
