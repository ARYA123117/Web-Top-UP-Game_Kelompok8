<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Order;
use App\Services\DigiflazzService;
use App\Services\ProductSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class GameController extends Controller
{
    public function index()
    {
        $games = Game::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.games.index', compact('games'));
    }

    public function create()
    {
        return view('admin.games.form', ['game' => new Game([
            'color_from' => '#7c3aed',
            'color_to' => '#06b6d4',
            'id_label' => 'User ID',
            'customer_no_format' => '{id}',
            'category' => 'mobile',
            'is_active' => true,
        ])]);
    }

    public function store(Request $request)
    {
        $game = Game::query()->create($this->validated($request));

        return redirect()->route('admin.games.index')->with('success', $game->name.' berhasil ditambahkan.');
    }

    public function edit(Game $game)
    {
        return view('admin.games.form', compact('game'));
    }

    public function update(Request $request, Game $game)
    {
        $game->update($this->validated($request, $game));

        return redirect()->route('admin.games.index')->with('success', $game->name.' berhasil diperbarui.');
    }

    /** Aktif/nonaktifkan tampilan game di toko. */
    public function toggle(Game $game)
    {
        $game->update(['is_active' => ! $game->is_active]);

        return back()->with('success', $game->name.($game->is_active ? ' sekarang tampil di toko.' : ' disembunyikan dari toko.'));
    }

    public function destroy(Game $game)
    {
        // Game yang pernah dipesan tidak boleh dihapus (riwayat pesanan merujuk ke sana): cukup disembunyikan.
        if (Order::query()->where('game_id', $game->id)->exists()) {
            $game->update(['is_active' => false]);

            return back()->with('success', $game->name.' sudah punya riwayat pesanan, jadi disembunyikan dari toko (tidak dihapus).');
        }

        $name = $game->name;
        $this->deleteUploaded($game->image_url);
        $game->delete(); // produknya ikut terhapus (cascade)

        return back()->with('success', $name.' dihapus beserta produknya.');
    }

    /** Daftar brand game/voucher dari Digiflazz yang belum menjadi game di toko. */
    public function import(DigiflazzService $digiflazz)
    {
        try {
            $brands = $digiflazz->brands();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('admin.games.index')
                ->with('error', 'Gagal mengambil daftar dari Digiflazz: '.$e->getMessage());
        }

        $existing = Game::query()->whereNotNull('supplier_brand')->pluck('supplier_brand')
            ->map(fn ($brand) => strtoupper(trim($brand)))->all();

        $brands = collect($brands)->reject(fn ($info, $brand) => in_array(strtoupper($brand), $existing, true));

        return view('admin.games.import', compact('brands'));
    }

    /** Buat game dari brand yang dipilih (dibuat NONAKTIF sampai kamu cek form ID/Zone-nya), lalu tarik produknya. */
    public function importStore(Request $request, DigiflazzService $digiflazz, ProductSyncService $sync)
    {
        $data = $request->validate([
            'brands' => ['required', 'array', 'min:1', 'max:60'],
            'brands.*' => ['string', 'max:80'],
        ], [
            'brands.required' => 'Pilih minimal satu game untuk diimpor.',
        ]);

        try {
            $available = $digiflazz->brands(); // dari cache 5 menit
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengambil daftar dari Digiflazz: '.$e->getMessage());
        }

        $created = 0;

        foreach ($data['brands'] as $brand) {
            // Hanya brand yang benar-benar ada di daftar Digiflazz yang boleh dibuat
            if (! isset($available[$brand])) {
                continue;
            }

            if (Game::query()->whereRaw('UPPER(supplier_brand) = ?', [strtoupper($brand)])->exists()) {
                continue;
            }

            $name = Str::title(Str::lower($brand));
            $slug = Str::slug($name) ?: 'game';
            $base = $slug;
            for ($i = 2; Game::query()->where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }

            [$from, $to] = self::gradientFor($brand);

            Game::query()->create([
                'name' => $name,
                'slug' => $slug,
                'supplier_brand' => $brand,
                'category' => str_contains(strtolower($available[$brand]['category']), 'voucher') ? 'voucher' : 'mobile',
                'color_from' => $from,
                'color_to' => $to,
                'id_label' => 'User ID',
                'customer_no_format' => '{id}',
                'is_active' => false, // wajib dicek dulu: apakah butuh Zone/Server?
                'sort_order' => 100,
            ]);
            $created++;
        }

        if ($created === 0) {
            return redirect()->route('admin.games.index')->with('error', 'Tidak ada game baru yang dibuat.');
        }

        // Tarik produk & harga untuk game baru (memakai daftar harga yang sudah ada di cache)
        $note = '';
        try {
            $result = $sync->sync(fresh: false);
            $note = " {$result['created']} produk ikut ditarik.";
        } catch (Throwable $e) {
            report($e);
            $note = ' Produk belum tertarik, klik "Sinkron Digiflazz" di menu Produk.';
        }

        return redirect()->route('admin.games.index')->with('success',
            "{$created} game ditambahkan sebagai NONAKTIF.{$note} Buka tiap game: cek apakah butuh Zone/Server, "
            .'sesuaikan format nomor tujuan, tambahkan gambar, lalu tekan Aktifkan.');
    }

    private function validated(Request $request, ?Game $game = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', Rule::unique('games', 'slug')->ignore($game?->id)],
            'publisher' => ['nullable', 'string', 'max:80'],
            'category' => ['required', Rule::in(['mobile', 'pc', 'voucher'])],
            'supplier_brand' => ['nullable', 'string', 'max:80'],
            'nick_code' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'image_url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/storage/)#'],
            'color_from' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_to' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'id_label' => ['required', 'string', 'max:40'],
            'zone_label' => ['nullable', 'string', 'max:40'],
            'zone_options_text' => ['nullable', 'string', 'max:2000'],
            'customer_no_format' => ['required', 'string', 'max:60', 'regex:/\{id\}/'],
            'description' => ['nullable', 'string', 'max:1000'],
            'instruction' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda -',
            'customer_no_format.regex' => 'Format nomor tujuan harus memuat {id}, contoh: {id}{zone}',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 3 MB.',
            'image_url.regex' => 'URL gambar harus diawali http:// atau https://',
        ]);

        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);
        $data['zone_options'] = filled($data['zone_label'] ?? null) ? Game::parseZoneOptions($data['zone_options_text'] ?? null) : null;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_popular'] = $request->boolean('is_popular');
        unset($data['zone_options_text'], $data['image']);

        // Gambar: unggahan menimpa URL; centang "hapus" mengosongkan.
        if ($request->hasFile('image')) {
            $this->deleteUploaded($game?->image_url);
            $data['image_url'] = '/storage/'.$request->file('image')->store('games', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteUploaded($game?->image_url);
            $data['image_url'] = null;
        }

        return $data;
    }

    /** Hapus file hanya jika itu hasil unggahan kita (bukan URL luar). */
    private function deleteUploaded(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/games/')) {
            Storage::disk('public')->delete(Str::after($url, '/storage/'));
        }
    }

    /** Dua warna gradien stabil per brand, dibuat dari hash nama. */
    private static function gradientFor(string $brand): array
    {
        $hue = crc32($brand) % 360;

        return [self::hslToHex($hue, 78, 52), self::hslToHex(($hue + 45) % 360, 80, 45)];
    }

    private static function hslToHex(int $h, int $s, int $l): string
    {
        $s /= 100;
        $l /= 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        [$r, $g, $b] = match (intdiv($h, 60) % 6) {
            0 => [$c, $x, 0],
            1 => [$x, $c, 0],
            2 => [0, $c, $x],
            3 => [0, $x, $c],
            4 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return sprintf('#%02x%02x%02x', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
    }
}
