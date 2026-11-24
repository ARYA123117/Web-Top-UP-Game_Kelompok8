<?php

namespace App\Services;

use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;

class ProductSyncService
{
    public function __construct(private DigiflazzService $digiflazz)
    {
    }

    /**
     * Samakan produk dengan daftar harga Digiflazz untuk game yang punya "supplier_brand".
     *
     * @return array{games: int, created: int, updated: int, unavailable: int}
     */
    public function sync(bool $fresh = true): array
    {
        $list = $this->digiflazz->priceList(fresh: $fresh);

        $margin = (float) Setting::get('margin_percent', 5);
        $rounding = (int) Setting::get('price_rounding', 100);

        $games = Game::query()->whereNotNull('supplier_brand')->get()
            ->keyBy(fn (Game $game) => strtoupper(trim($game->supplier_brand)));

        $created = $updated = 0;
        $seen = [];

        foreach ($list as $item) {
            $brand = strtoupper(trim((string) ($item['brand'] ?? '')));
            $sku = (string) ($item['buyer_sku_code'] ?? '');

            if ($sku === '' || ! $games->has($brand)) {
                continue;
            }

            $game = $games->get($brand);
            $cost = (int) ($item['price'] ?? 0);
            $available = (bool) ($item['buyer_product_status'] ?? false)
                && (bool) ($item['seller_product_status'] ?? false);

            $product = Product::query()->where('sku', $sku)->first();

            if ($product) {
                $attributes = [
                    'game_id' => $game->id,
                    'name' => (string) $item['product_name'],
                    'cost_price' => $cost,
                    'supplier_available' => $available,
                    'synced_at' => now(),
                ];

                if (! $product->price_locked) {
                    $attributes['price'] = Product::calcPrice($cost, $margin, $rounding);
                }

                $product->update($attributes);
                $updated++;
            } else {
                $product = Product::query()->create([
                    'game_id' => $game->id,
                    'name' => (string) $item['product_name'],
                    'sku' => $sku,
                    'cost_price' => $cost,
                    'price' => Product::calcPrice($cost, $margin, $rounding),
                    'supplier_available' => $available,
                    'is_active' => true,
                    'synced_at' => now(),
                ]);
                $created++;
            }

            $seen[$game->id][] = $product->id;
        }

        // Produk yang tidak ada lagi di daftar supplier ditandai tidak tersedia.
        $unavailable = 0;
        foreach ($games as $game) {
            $unavailable += Product::query()
                ->where('game_id', $game->id)
                ->whereNotIn('id', $seen[$game->id] ?? [])
                ->where('supplier_available', true)
                ->where('sku', 'not like', 'demo-%')
                ->where('sku', 'not like', 'manual-%')
                ->update(['supplier_available' => false]);
        }

        return [
            'games' => count($seen),
            'created' => $created,
            'updated' => $updated,
            'unavailable' => $unavailable,
        ];
    }
}
