<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bill extends Model
{
    protected $fillable = ['number', 'unit_id', 'period', 'amount', 'due_date', 'status', 'paid_at'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'paid_at' => 'datetime', 'amount' => 'integer'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function paidPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', 'paid');
    }

    public function scopeUnpaid(Builder $q): Builder
    {
        return $q->where('status', 'belum_bayar');
    }

    public function isPaid(): bool
    {
        return $this->status === 'lunas';
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date->lt(today());
    }

    public function periodLabel(): string
    {
        return Carbon::createFromFormat('Y-m-d', $this->period.'-01')->translatedFormat('F Y');
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'Menunggak';
        }

        return config("sim.bill_status.{$this->status}", $this->status);
    }
}
