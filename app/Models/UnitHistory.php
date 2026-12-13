<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['unit_id', 'user_id', 'field', 'old_value', 'new_value'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fieldLabel(): string
    {
        return [
            'price' => 'Harga',
            'sales_status' => 'Status penjualan',
            'stock_status' => 'Ketersediaan',
            'construction_progress' => 'Progres pembangunan',
            'occupancy_status' => 'Status huni',
        ][$this->field] ?? $this->field;
    }

    public function formatValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($this->field) {
            'price' => rupiah((int) $value),
            'construction_progress' => $value.'%',
            'sales_status' => config("sim.unit.sales_status.$value", $value),
            'stock_status' => config("sim.unit.stock_status.$value", $value),
            'occupancy_status' => config("sim.unit.occupancy_status.$value", $value),
            default => $value,
        };
    }
}
