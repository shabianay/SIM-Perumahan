<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan perumahan (satu pemasangan = satu perumahan).
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'estate_name' => 'Griya Asri Sejahtera',
        'estate_tagline' => 'Hunian tenang, terkelola rapi.',
        'estate_address' => 'Jl. Raya Citayam No. 88, Kec. Tajurhalang, Kab. Bogor, Jawa Barat',
        'estate_lat' => '-6.4545',
        'estate_lng' => '106.7655',
        'marketing_whatsapp' => '6281100000005',
        'bill_due_day' => '10',
        'reminder_days_before' => '3,1',
        'reminder_days_after' => '1,7',
        'bank_info' => 'Pembayaran tunai dapat diserahkan ke bendahara di balai warga.',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }

    /** "3,1" → [3, 1] */
    public static function intList(string $key): array
    {
        return collect(explode(',', (string) static::get($key)))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->unique()->values()->all();
    }
}
