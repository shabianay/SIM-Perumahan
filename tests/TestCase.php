<?php

namespace Tests;

use App\Models\HouseType;
use App\Models\Resident;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected HouseType $type;

    /** Perumahan mini: 1 tipe rumah + beberapa unit. */
    protected function estate(int $sold = 3, int $available = 2): void
    {
        $this->type = HouseType::create(['name' => 'Tipe 36/72', 'land_area' => 72, 'building_area' => 36, 'bedrooms' => 2, 'bathrooms' => 1, 'ipl_amount' => 125_000]);

        foreach (range(1, $sold + $available) as $n) {
            Unit::create([
                'code' => Unit::makeCode('A', (string) $n), 'block' => 'A', 'number' => (string) $n,
                'house_type_id' => $this->type->id, 'price' => 160_000_000,
                'sales_status' => $n <= $sold ? 'terjual' : 'tersedia',
                'stock_status' => $n <= $sold ? 'ready' : 'indent',
                'construction_progress' => $n <= $sold ? 100 : 40,
            ]);
        }
    }

    protected function unit(string $code): Unit
    {
        return Unit::where('code', $code)->firstOrFail();
    }

    /** Warga dengan akun, terhubung ke unit sebagai pemilik. */
    protected function resident(string $code = 'A-01', string $relation = 'pemilik'): User
    {
        $user = User::factory()->create();
        Resident::create(['unit_id' => $this->unit($code)->id, 'user_id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'relation' => $relation, 'is_primary' => true]);

        return $user;
    }

    protected function staff(string $role): User
    {
        return User::factory()->role($role)->create();
    }
}
