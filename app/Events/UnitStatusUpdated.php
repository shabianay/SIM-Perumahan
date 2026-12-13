<?php

namespace App\Events;

use App\Models\Unit;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * F-14: perubahan status kavling tampil di site plan tanpa muat ulang.
 * Disiarkan via Laravel Reverb pada kanal publik "units" (hanya data publik).
 */
class UnitStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public array $unit;

    public function __construct(Unit $unit)
    {
        $this->unit = $unit->is_published
            ? $unit->loadMissing('houseType')->publicPayload()
            : ['code' => $unit->code, 'hidden' => true];
    }

    public function broadcastOn(): Channel
    {
        return new Channel('units');
    }

    public function broadcastAs(): string
    {
        return 'unit.updated';
    }
}
