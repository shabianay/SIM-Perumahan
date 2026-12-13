<?php

namespace App\Services;

use App\Events\UnitStatusUpdated;
use App\Models\AuditLog;
use App\Models\ConstructionUpdate;
use App\Models\Unit;
use App\Models\UnitHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Satu sumber data unit: setiap perubahan status/harga/progres dicatat (riwayat + penanggung jawab
 * + tanggal) lalu disiarkan ke portal publik secara realtime.
 */
class UnitService
{
    public function update(Unit $unit, array $attributes, ?User $actor = null): Unit
    {
        DB::transaction(function () use ($unit, $attributes, $actor) {
            $unit->fill($attributes);

            if ($unit->isDirty('construction_progress')) {
                $unit->progress_updated_at = now();
            }

            $changes = [];
            foreach (Unit::TRACKED as $field) {
                if ($unit->isDirty($field)) {
                    $changes[$field] = [$unit->getOriginal($field), $unit->{$field}];
                }
            }

            if (! $unit->isDirty()) {
                return;
            }

            $unit->updated_by = $actor?->id;
            $unit->save();

            foreach ($changes as $field => [$old, $new]) {
                UnitHistory::create([
                    'unit_id' => $unit->id,
                    'user_id' => $actor?->id,
                    'field' => $field,
                    'old_value' => $old,
                    'new_value' => $new,
                ]);
            }

            if ($changes) {
                AuditLog::record('unit.diperbarui', $unit, collect($changes)->map(fn ($c) => ['dari' => $c[0], 'ke' => $c[1]])->all(), $actor?->id);
            }
        });

        $this->publish($unit);

        return $unit;
    }

    public function addProgress(Unit $unit, int $percent, ?UploadedFile $photo, ?string $note, string $date, ?User $actor = null): ConstructionUpdate
    {
        $update = ConstructionUpdate::create([
            'unit_id' => $unit->id,
            'percent' => $percent,
            'photo_path' => $photo?->store('progress', 'public'),
            'note' => $note,
            'reported_at' => $date,
            'user_id' => $actor?->id,
        ]);

        $attributes = ['construction_progress' => $percent];
        if ($percent >= 100 && $unit->stock_status === 'indent') {
            $attributes['stock_status'] = 'ready';
        }
        $this->update($unit, $attributes, $actor);

        return $update;
    }

    /**
     * Menyiarkan perubahan; kegagalan server realtime tidak boleh menggagalkan penyimpanan.
     * Unit yang tidak tayang tidak disiarkan (harga/statusnya bukan untuk publik); unit yang
     * baru saja disembunyikan hanya dikabarkan kodenya agar hilang dari site plan yang terbuka.
     */
    public function publish(Unit $unit): void
    {
        $this->touchVersion();

        if (! $unit->is_published && ! $unit->wasChanged('is_published')) {
            return;
        }
        rescue(fn () => broadcast(new UnitStatusUpdated($unit)), report: false);
    }

    /** Menandai data unit publik berubah (ETag polling site plan). */
    public function touchVersion(): void
    {
        Cache::forever('units.version', now()->format('Uu'));
    }
}
