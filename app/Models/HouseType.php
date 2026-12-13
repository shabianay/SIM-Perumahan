<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HouseType extends Model
{
    protected $fillable = ['name', 'land_area', 'building_area', 'bedrooms', 'bathrooms', 'ipl_amount', 'description', 'image_path'];

    protected function casts(): array
    {
        return ['land_area' => 'float', 'building_area' => 'float', 'ipl_amount' => 'integer'];
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function areaLabel(): string
    {
        return 'LB '.(float) $this->building_area.' m² / LT '.(float) $this->land_area.' m²';
    }
}
