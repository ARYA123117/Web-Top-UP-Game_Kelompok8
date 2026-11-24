<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'cost_price' => 'integer',
            'price' => 'integer',
            'price_locked' => 'boolean',
            'is_active' => 'boolean',
            'supplier_available' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** Produk yang tampil & bisa dibeli pelanggan. */
    public function scopeSellable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('supplier_available', true);
    }

    /** Harga jual = modal + margin%, dibulatkan ke atas. */
    public static function calcPrice(int $cost, float $marginPercent, int $rounding): int
    {
        $rounding = max(1, $rounding);

        return (int) (ceil(($cost * (1 + $marginPercent / 100)) / $rounding) * $rounding);
    }

    public function getProfitAttribute(): int
    {
        return $this->price - $this->cost_price;
    }
}
