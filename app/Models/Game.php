<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Game extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'zone_options' => 'array',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Game/voucher yang tujuannya berupa email (mis. Google Play, Steam Wallet), bukan ID akun. */
    public function idIsEmail(): bool
    {
        return stripos((string) $this->id_label, 'email') !== false;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Hanya game yang punya minimal satu produk yang bisa dijual. */
    public function scopeWithSellable(Builder $query): Builder
    {
        return $query->whereHas('products', fn (Builder $q) => $q->sellable());
    }

    public function needsZone(): bool
    {
        return filled($this->zone_label);
    }

    /** Nomor tujuan yang dikirim ke supplier, sesuai format per game. */
    public function customerNo(string $accountId, ?string $zoneId = null): string
    {
        $format = $this->customer_no_format ?: '{id}{zone}';

        return str_replace(['{id}', '{zone}'], [$accountId, (string) $zoneId], $format);
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))
            ->take(2)
            ->implode('');
    }

    /** "value|Label" per baris -> array [value => Label] */
    public static function parseZoneOptions(?string $text): ?array
    {
        $options = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            [$value, $label] = array_pad(array_map('trim', explode('|', $line, 2)), 2, null);
            $options[$value] = $label ?: $value;
        }

        return $options ?: null;
    }

    public function zoneOptionsText(): string
    {
        return collect($this->zone_options ?? [])
            ->map(fn ($label, $value) => $value.'|'.$label)
            ->implode("\n");
    }
}
