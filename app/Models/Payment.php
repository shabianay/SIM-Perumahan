<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'bill_id', 'user_id', 'method', 'channel', 'amount', 'status', 'gateway', 'external_id',
        'va_number', 'qr_string', 'expires_at', 'paid_at', 'receipt_number', 'recorded_by', 'payload',
    ];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime', 'payload' => 'array', 'amount' => 'integer'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function methodLabel(): string
    {
        $label = config("sim.payment_methods.{$this->method}", $this->method);

        return $this->channel ? $label.' '.strtoupper($this->channel) : $label;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending' && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
