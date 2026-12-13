<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    protected $fillable = ['unit_id', 'plate_number', 'type', 'brand', 'color'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** "b1234xyz" → "B 1234 XYZ" */
    public static function normalizePlate(string $plate): string
    {
        $p = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plate));
        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $p, $m)) {
            return trim("{$m[1]} {$m[2]} {$m[3]}");
        }

        return $p;
    }

    public function typeLabel(): string
    {
        return config("sim.vehicle_types.{$this->type}", $this->type);
    }
}
