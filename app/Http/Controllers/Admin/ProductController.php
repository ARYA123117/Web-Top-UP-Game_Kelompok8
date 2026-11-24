<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Order;
use App\Models\Product;
use App\Services\ProductSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $games = Game::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $gameId = $request->integer('game') ?: $games->first()?->id;

        $products = Product::query()
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->orderBy('price')
            ->get();

        return view('admin.products.index', compact('games', 'gameId', 'products'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
        ], [
            'price.required' => 'Harga jual wajib diisi.',
            'price.integer' => 'Harga jual harus berupa angka.',
        ]);

        $product->update([
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
            // Harga yang diubah manual dikunci agar tidak tertimpa saat sinkron berikutnya
            'price_locked' => $request->boolean('price_locked') || (int) $data['price'] !== $product->price,
        ]);

        $warning = $product->price < $product->cost_price
            ? ' PERHATIAN: harga jual lebih rendah dari harga modal (rugi).'
            : '';

        return back()->with($warning ? 'error' : 'success', 'Produk "'.$product->name.'" diperbarui.'.$warning);
    }

    /** Tambah produk manual (mode tanpa Digiflazz). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'cost_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'sku' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_\-\.]+$/', 'unique:products,sku'],
        ], [
            'name.required' => 'Nama produk wajib diisi, contoh: 86 Diamonds.',
            'price.required' => 'Harga jual wajib diisi.',
            'price.integer' => 'Harga jual harus berupa angka.',
            'sku.unique' => 'Kode SKU itu sudah dipakai produk lain.',
        ]);

        $game = Game::query()->findOrFail($data['game_id']);

        $product = Product::query()->create([
            'game_id' => $game->id,
            'name' => $data['name'],
            'sku' => $data['sku'] ?: 'manual-'.$game->slug.'-'.Str::lower(Str::random(6)),
            'cost_price' => $data['cost_price'] ?? 0,
            'price' => $data['price'],
            'price_locked' => true,
            'is_active' => true,
            'supplier_available' => true,
        ]);

        return back()->with('success', 'Produk "'.$product->name.'" ditambahkan.');
    }

    public function destroy(Product $product)
    {
        // Produk yang pernah dipesan tidak boleh dihapus (riwayat pesanan merujuk ke sana).
        if (Order::query()->where('product_id', $product->id)->exists()) {
            $product->update(['is_active' => false]);

            return back()->with('success', 'Produk sudah pernah dipesan, jadi dinonaktifkan (tidak dihapus).');
        }

        $product->delete();

        return back()->with('success', 'Produk dihapus.');
    }

    public function sync(ProductSyncService $sync)
    {
        try {
            $result = $sync->sync();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Sinkron gagal: '.$e->getMessage());
        }

        return back()->with('success', sprintf(
            'Sinkron selesai: %d produk baru, %d diperbarui, %d ditandai tidak tersedia (untuk %d game).',
            $result['created'], $result['updated'], $result['unavailable'], $result['games'],
        ));
    }
}
