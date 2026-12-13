<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'block', 'number', 'house_type_id', 'price', 'sales_status', 'stock_status',
        'occupancy_status', 'construction_progress', 'progress_updated_at', 'latitude', 'longitude',
        'plan_x', 'plan_y', 'plan_w', 'plan_h', 'notes', 'is_published', 'updated_by',
    ];

    /** Kolom yang perubahannya dicatat ke riwayat (mitigasi risiko data portal tidak sesuai). */
    public const TRACKED = ['price', 'sales_status', 'stock_status', 'construction_progress', 'occupancy_status'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'construction_progress' => 'integer',
            'progress_updated_at' => 'datetime',
            'is_published' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public static function makeCode(string $block, string $number): string
    {
        return strtoupper(trim($block)).'-'.str_pad(trim($number), 2, '0', STR_PAD_LEFT);
    }

    public function houseType(): BelongsTo
    {
        return $this->belongsTo(HouseType::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(Resident::class)->where('relation', 'pemilik');
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Resident::class)->where('relation', 'penyewa');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(UnitHistory::class)->latest('created_at');
    }

    public function constructionUpdates(): HasMany
    {
        return $this->hasMany(ConstructionUpdate::class)->orderByDesc('reported_at')->orderByDesc('id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    /** Filter katalog publik (F-13) — semua filter bisa digabung. */
    public function scopeCatalogFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['block'] ?? null, fn ($q, $v) => $q->where('block', $v))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('house_type_id', $v))
            ->when($f['stock'] ?? null, fn ($q, $v) => $q->where('stock_status', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('sales_status', $v))
            ->when(is_numeric($f['min_price'] ?? null), fn ($q) => $q->where('price', '>=', (int) $f['min_price']))
            ->when(is_numeric($f['max_price'] ?? null), fn ($q) => $q->where('price', '<=', (int) $f['max_price']));
    }

    public function salesLabel(): string
    {
        return config("sim.unit.sales_status.{$this->sales_status}", $this->sales_status);
    }

    public function stockLabel(): string
    {
        return config("sim.unit.stock_status.{$this->stock_status}", $this->stock_status);
    }

    public function occupancyLabel(): string
    {
        return config("sim.unit.occupancy_status.{$this->occupancy_status}", $this->occupancy_status);
    }

    /** Data minimal untuk portal publik & siaran realtime — tanpa data penghuni. */
    public function publicPayload(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'block' => $this->block,
            'sales_status' => $this->sales_status,
            'sales_label' => $this->salesLabel(),
            'stock_status' => $this->stock_status,
            'stock_label' => $this->stockLabel(),
            'price' => $this->price,
            'price_label' => rupiah($this->price),
            'progress' => $this->construction_progress,
            'type' => $this->houseType?->name,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'url' => route('portal.unit', $this->code),
        ];
    }
}
