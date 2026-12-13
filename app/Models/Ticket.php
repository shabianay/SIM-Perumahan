<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'number', 'unit_id', 'reporter_id', 'assignee_id', 'category', 'title', 'description', 'location',
        'photo_path', 'status', 'sla_due_at', 'assigned_at', 'resolved_at', 'closed_at', 'reopen_count',
    ];

    public const OPEN = ['baru', 'ditugaskan', 'dikerjakan', 'menunggu_konfirmasi'];

    protected function casts(): array
    {
        return [
            'sla_due_at' => 'datetime',
            'assigned_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->oldest();
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function isBreachingSla(): bool
    {
        if (! $this->sla_due_at) {
            return false;
        }
        $finished = $this->resolved_at ?? now();

        return $finished->gt($this->sla_due_at);
    }

    public function statusLabel(): string
    {
        return config("sim.ticket_status.{$this->status}", $this->status);
    }

    public function categoryLabel(): string
    {
        return config("sim.ticket_categories.{$this->category}.label", $this->category);
    }
}
