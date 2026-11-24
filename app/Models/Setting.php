<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Nilai awal pengaturan (dipakai jika belum pernah disimpan). */
    public const DEFAULTS = [
        'site_name' => null,          // null = pakai config('suki.name')
        'whatsapp' => null,           // null = pakai config('suki.whatsapp')
        'margin_percent' => '5',      // margin default saat sinkron produk
        'price_rounding' => '100',    // pembulatan harga jual ke atas
        'announcement' => '',
        'maintenance' => '0',
    ];

    public static function cached(): array
    {
        return Cache::remember('suki.settings', 300, fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::cached()[$key] ?? null;

        if ($value === null || $value === '') {
            return $default ?? (self::DEFAULTS[$key] ?? null);
        }

        return $value;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        Cache::forget('suki.settings');
    }
}
