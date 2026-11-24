<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\HeroSlide;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Aman dijalankan berulang: `php artisan db:seed`
 * (hanya menambah yang belum ada, tidak menimpa perubahan dari admin).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedSettings();
        $this->seedHeroSlides();
        $this->seedGames();

        // Nominal & harga CONTOH supaya toko langsung terisi (mode manual / lokal).
        // Semua bisa diubah di Admin > Produk. Di mode auto, ambil produk asli lewat Sinkron Digiflazz.
        if (app()->environment('local') || config('suki.mode') !== 'auto') {
            $this->seedSampleProducts();
        }
    }

    private function seedAdmin(): void
    {
        $email = config('suki.admin.email');
        $password = config('suki.admin.password');

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            if (blank($password)) {
                $this->command?->warn('ADMIN_PASSWORD kosong di .env, akun admin tidak dibuat.');

                return;
            }

            $user = User::query()->create([
                'name' => config('suki.admin.name'),
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        $user->forceFill(['is_admin' => true])->save();
    }

    /** 5 slide awal (tanpa gambar, tampil sebagai banner gradien). Ganti/tambah gambarnya di Admin > Slide hero. */
    private function seedHeroSlides(): void
    {
        if (HeroSlide::query()->exists()) {
            return;
        }

        $slides = [
            ['Top Up Game Favoritmu', 'Diamond, UC, dan voucher dalam hitungan menit', '#7c3aed', '#ec4899'],
            ['Cek ID Sebelum Bayar', 'Pastikan nickname benar, anti salah kirim', '#0ea5e9', '#6366f1'],
            ['Bayar Pakai Apa Saja', 'QRIS, e-wallet, transfer bank & virtual account', '#10b981', '#0ea5e9'],
            ['Promo Spesial Hari Ini', 'Atur teks & gambar promo ini dari panel admin', '#f59e0b', '#ef4444'],
            ['Layanan 24 Jam', 'Pesan kapan saja, admin siap bantu via WhatsApp', '#8b5cf6', '#22d3ee'],
        ];

        foreach ($slides as $i => [$title, $subtitle, $from, $to]) {
            HeroSlide::query()->create([
                'title' => $title, 'subtitle' => $subtitle,
                'color_from' => $from, 'color_to' => $to,
                'is_active' => true, 'sort_order' => $i + 1,
            ]);
        }
    }

    private function seedSettings(): void
    {
        foreach (['margin_percent', 'price_rounding', 'maintenance', 'announcement'] as $key) {
            if (! Setting::query()->whereKey($key)->exists()) {
                Setting::put($key, Setting::DEFAULTS[$key]);
            }
        }
    }

    /**
     * 'nick' = kode cek nickname provider isan (null = game belum didukung, tombol Cek ID tidak muncul).
     * 'brand' = nama brand di Digiflazz (dipakai nanti jika memakai mode auto).
     * Beberapa pilihan server hanya untuk form pesanan; cek nickname hanya memakainya untuk ml, mcgg, pgr.
     */
    private function catalog(): array
    {
        $genshinServers = ['os_asia' => 'Asia', 'os_usa' => 'America', 'os_euro' => 'Europe', 'os_cht' => 'TW, HK, MO'];

        return [
            ['name' => 'Mobile Legends', 'slug' => 'mobile-legends', 'publisher' => 'Moonton', 'nick' => 'ml', 'brand' => 'MOBILE LEGENDS',
                'colors' => ['#2563eb', '#a855f7'], 'id' => 'User ID', 'zone' => 'Zone ID', 'format' => '{id}{zone}', 'popular' => true,
                'help' => 'Buka game, ketuk foto profil. User ID dan Zone ID tertulis di bawah nama, contoh: 12345678 (1234).',
                'products' => [['86 Diamonds', 21000], ['172 Diamonds', 42000], ['257 Diamonds', 62500], ['Weekly Diamond Pass', 29500], ['514 Diamonds', 122000], ['706 Diamonds', 168000]]],

            ['name' => 'Free Fire', 'slug' => 'free-fire', 'publisher' => 'Garena', 'nick' => 'ff', 'brand' => 'FREE FIRE',
                'colors' => ['#f97316', '#ef4444'], 'id' => 'Player ID', 'popular' => true,
                'help' => 'Buka game, ketuk foto profil di pojok kiri atas. Player ID ada di bawah nama karaktermu.',
                'products' => [['70 Diamonds', 11000], ['140 Diamonds', 21500], ['355 Diamonds', 52000], ['720 Diamonds', 104000], ['Membership Mingguan', 30000]]],

            ['name' => 'PUBG Mobile', 'slug' => 'pubg-mobile', 'publisher' => 'Tencent / Krafton', 'nick' => null, 'brand' => 'PUBG MOBILE',
                'colors' => ['#eab308', '#f97316'], 'id' => 'Character ID', 'popular' => true,
                'help' => 'Buka game, ketuk avatar. Character ID tertulis di bawah nama karaktermu.',
                'products' => [['60 UC', 16000], ['325 UC', 77500], ['660 UC', 152000], ['1800 UC', 410000]]],

            ['name' => 'Honor of Kings', 'slug' => 'honor-of-kings', 'publisher' => 'TiMi Studio', 'nick' => null, 'brand' => 'HONOR OF KINGS',
                'colors' => ['#f59e0b', '#b91c1c'], 'id' => 'Player ID',
                'help' => 'Buka game, ketuk avatar di pojok kiri atas. Player ID tertera di profilmu.',
                'products' => [['80 Tokens', 17500], ['240 Tokens', 50000], ['400 Tokens', 83000], ['800 Tokens', 165000]]],

            ['name' => 'Genshin Impact', 'slug' => 'genshin-impact', 'publisher' => 'HoYoverse', 'nick' => 'gi', 'brand' => 'GENSHIN IMPACT',
                'colors' => ['#38bdf8', '#a78bfa'], 'id' => 'UID', 'zone' => 'Server', 'zone_options' => $genshinServers, 'format' => '{id}{zone}', 'popular' => true,
                'help' => 'Buka Paimon Menu, UID tertulis di pojok kanan bawah layar.',
                'products' => [['60 Genesis Crystals', 16000], ['300+30 Genesis Crystals', 79000], ['980+110 Genesis Crystals', 249000], ['Blessing of the Welkin Moon', 79000]]],

            ['name' => 'Honkai: Star Rail', 'slug' => 'honkai-star-rail', 'publisher' => 'HoYoverse', 'nick' => 'hsr', 'brand' => 'HONKAI STAR RAIL',
                'colors' => ['#6366f1', '#22d3ee'], 'id' => 'UID', 'zone' => 'Server', 'zone_options' => $genshinServers, 'format' => '{id}{zone}',
                'help' => 'Buka menu, UID tertulis di pojok kanan bawah layar.',
                'products' => [['60 Oneiric Shard', 16000], ['300+30 Oneiric Shard', 79000], ['980+110 Oneiric Shard', 249000], ['Express Supply Pass', 79000]]],

            ['name' => 'Zenless Zone Zero', 'slug' => 'zenless-zone-zero', 'publisher' => 'HoYoverse', 'nick' => 'zzz', 'brand' => 'ZENLESS ZONE ZERO',
                'colors' => ['#facc15', '#ef4444'], 'id' => 'UID', 'zone' => 'Server', 'zone_options' => $genshinServers, 'format' => '{id}{zone}',
                'help' => 'Buka menu, UID tertulis di pojok kanan bawah layar.',
                'products' => [['60 Monochrome', 16000], ['300+30 Monochrome', 79000], ['980+110 Monochrome', 249000], ['Inter-Knot Membership', 79000]]],

            ['name' => 'Valorant', 'slug' => 'valorant', 'publisher' => 'Riot Games', 'nick' => 'valo', 'brand' => 'VALORANT', 'category' => 'pc',
                'colors' => ['#ef4444', '#7f1d1d'], 'id' => 'Riot ID (nama#tag)', 'popular' => true,
                'help' => 'Tulis Riot ID lengkap dengan tag, contoh: NamaKamu#1234. Terlihat di pojok kanan atas Riot Client.',
                'products' => [['125 VP', 15000], ['420 VP', 50000], ['700 VP', 80000], ['1375 VP', 155000]]],

            ['name' => 'Call of Duty Mobile', 'slug' => 'call-of-duty-mobile', 'publisher' => 'Activision / TiMi', 'nick' => 'cod', 'brand' => 'CALL OF DUTY MOBILE',
                'colors' => ['#22c55e', '#0f766e'], 'id' => 'Open ID',
                'help' => 'Cek ID akun di pengaturan profil game.',
                'products' => [['53 CP', 10000], ['112 CP', 20000], ['278 CP', 50000], ['581 CP', 100000]]],

            ['name' => 'Arena of Valor', 'slug' => 'arena-of-valor', 'publisher' => 'Garena / TiMi', 'nick' => 'aov', 'brand' => 'ARENA OF VALOR',
                'colors' => ['#3b82f6', '#0ea5e9'], 'id' => 'Player ID',
                'help' => 'Buka profil di dalam game, Player ID tertera di bawah nama.',
                'products' => [['40 Vouchers', 10000], ['90 Vouchers', 20000], ['230 Vouchers', 50000], ['470 Vouchers', 100000]]],

            ['name' => 'Point Blank', 'slug' => 'point-blank', 'publisher' => 'Zepetto', 'nick' => 'pb', 'brand' => 'POINT BLANK',
                'colors' => ['#64748b', '#f59e0b'], 'id' => 'Zepetto ID',
                'help' => 'Gunakan ID akun Zepetto yang dipakai untuk login.',
                'products' => [['1200 PB Cash', 10000], ['2400 PB Cash', 20000], ['6000 PB Cash', 50000], ['12000 PB Cash', 100000]]],

            ['name' => 'Magic Chess: Go Go', 'slug' => 'magic-chess-go-go', 'publisher' => 'Moonton', 'nick' => 'mcgg', 'brand' => 'MAGIC CHESS GO GO',
                'colors' => ['#ec4899', '#8b5cf6'], 'id' => 'User ID', 'zone' => 'Zone ID', 'format' => '{id}{zone}',
                'help' => 'Buka profil, User ID dan Zone ID tertulis di bawah nama.',
                'products' => [['86 Diamonds', 21500], ['172 Diamonds', 43000], ['257 Diamonds', 64000], ['514 Diamonds', 124000]]],

            ['name' => 'Sausage Man', 'slug' => 'sausage-man', 'publisher' => 'XD Entertainment', 'nick' => 'sm', 'brand' => 'SAUSAGE MAN',
                'colors' => ['#f472b6', '#fb923c'], 'id' => 'Player ID',
                'help' => 'Buka profil, Player ID tertera di bawah nama.',
                'products' => [['60 Candy', 15000], ['300 Candy', 75000], ['980 Candy', 240000]]],

            ['name' => 'Honkai Impact 3rd', 'slug' => 'honkai-impact-3rd', 'publisher' => 'HoYoverse', 'nick' => 'hi', 'brand' => 'HONKAI IMPACT 3',
                'colors' => ['#0ea5e9', '#6366f1'], 'id' => 'UID', 'zone' => 'Server', 'zone_options' => $genshinServers, 'format' => '{id}{zone}',
                'help' => 'UID tertulis di menu profil.',
                'products' => [['60 Crystals', 16000], ['300+30 Crystals', 79000], ['980+110 Crystals', 249000]]],

            ['name' => 'Love and Deepspace', 'slug' => 'love-and-deepspace', 'publisher' => 'Papergames', 'nick' => 'ld', 'brand' => 'LOVE AND DEEPSPACE',
                'colors' => ['#f43f5e', '#c026d3'], 'id' => 'Hunter ID',
                'help' => 'Hunter ID tertera di halaman profil.',
                'products' => [['60 Gems', 16000], ['300 Gems', 79000], ['980 Gems', 249000]]],

            ['name' => 'Punishing: Gray Raven', 'slug' => 'punishing-gray-raven', 'publisher' => 'Kuro Games', 'nick' => 'pgr', 'brand' => 'PUNISHING GRAY RAVEN',
                'colors' => ['#14b8a6', '#2563eb'], 'id' => 'UID', 'zone' => 'Server',
                'zone_options' => ['AP' => 'Asia Pasifik', 'EU' => 'Eropa', 'NA' => 'Amerika Utara'], 'format' => '{id}{zone}',
                'help' => 'UID tertera di halaman profil. Pilih server sesuai akunmu.',
                'products' => [['60 Black Card', 16000], ['300 Black Card', 79000], ['980 Black Card', 249000]]],

            // Didukung isan (kode: sus), hanya butuh ID. Nominal CONTOH, sesuaikan di Admin > Produk.
            ['name' => 'Super Sus', 'slug' => 'super-sus', 'publisher' => null, 'nick' => 'sus', 'brand' => 'SUPER SUS',
                'colors' => ['#ef4444', '#1d4ed8'], 'id' => 'Space ID',
                'help' => 'Space ID tertera di halaman profil game.',
                'products' => [['60 Diamonds', 15000], ['300 Diamonds', 75000], ['980 Diamonds', 240000]]],

            // ---- Game tambahan (belum didukung cek nickname isan: tombol Cek ID tidak muncul). Nominal & harga CONTOH. ----
            ['name' => 'Roblox', 'slug' => 'roblox', 'publisher' => 'Roblox Corp', 'nick' => null, 'brand' => 'ROBLOX', 'colors' => ['#ef4444', '#1f2937'], 'id' => 'Username', 'popular' => true,
                'help' => 'Tulis username Roblox persis seperti di profil.',
                'products' => [['80 Robux', 15000], ['400 Robux', 75000], ['800 Robux', 150000], ['1700 Robux', 310000]]],
            ['name' => 'Brawl Stars', 'slug' => 'brawl-stars', 'publisher' => 'Supercell', 'nick' => null, 'brand' => 'BRAWL STARS', 'colors' => ['#facc15', '#f97316'], 'id' => 'Player Tag',
                'help' => 'Player Tag ada di profil, diawali tanda #.',
                'products' => [['30 Gems', 30000], ['80 Gems', 75000], ['170 Gems', 150000], ['Brawl Pass', 150000]]],
            ['name' => 'Clash of Clans', 'slug' => 'clash-of-clans', 'publisher' => 'Supercell', 'nick' => null, 'brand' => 'CLASH OF CLANS', 'colors' => ['#f59e0b', '#16a34a'], 'id' => 'Player Tag',
                'help' => 'Player Tag ada di profil, diawali tanda #.',
                'products' => [['500 Gems', 79000], ['1200 Gems', 159000], ['2500 Gems', 319000], ['Gold Pass', 79000]]],
            ['name' => 'Clash Royale', 'slug' => 'clash-royale', 'publisher' => 'Supercell', 'nick' => null, 'brand' => 'CLASH ROYALE', 'colors' => ['#3b82f6', '#a855f7'], 'id' => 'Player Tag',
                'help' => 'Player Tag ada di profil, diawali tanda #.',
                'products' => [['80 Gems', 15000], ['500 Gems', 79000], ['1200 Gems', 159000], ['Pass Royale', 79000]]],
            ['name' => 'Stumble Guys', 'slug' => 'stumble-guys', 'publisher' => 'Kitka Games', 'nick' => null, 'brand' => 'STUMBLE GUYS', 'colors' => ['#f97316', '#eab308'], 'id' => 'User ID',
                'help' => 'User ID ada di menu profil.',
                'products' => [['500 Gems', 30000], ['1200 Gems', 70000], ['2500 Gems', 140000]]],
            ['name' => 'Wuthering Waves', 'slug' => 'wuthering-waves', 'publisher' => 'Kuro Games', 'nick' => null, 'brand' => 'WUTHERING WAVES', 'colors' => ['#22d3ee', '#4f46e5'], 'id' => 'UID', 'zone' => 'Server',
                'zone_options' => ['Asia' => 'Asia', 'SEA' => 'SEA', 'America' => 'America', 'Europe' => 'Europe'], 'format' => '{id}{zone}',
                'help' => 'UID tertera di pojok kanan bawah menu.',
                'products' => [['60 Lunite', 16000], ['300 Lunite', 79000], ['980 Lunite', 249000], ['Lunite Subscription', 79000]]],
            ['name' => 'Delta Force', 'slug' => 'delta-force', 'publisher' => 'TiMi Studio', 'nick' => null, 'brand' => 'DELTA FORCE', 'category' => 'pc', 'colors' => ['#475569', '#16a34a'], 'id' => 'Open ID',
                'help' => 'Open ID ada di pengaturan akun.',
                'products' => [['60 Delta Coins', 15000], ['300 Delta Coins', 75000], ['980 Delta Coins', 240000]]],
            ['name' => 'Identity V', 'slug' => 'identity-v', 'publisher' => 'NetEase', 'nick' => null, 'brand' => 'IDENTITY V', 'colors' => ['#7f1d1d', '#111827'], 'id' => 'Player ID',
                'help' => 'Player ID tertera di profil.',
                'products' => [['60 Echoes', 15000], ['300 Echoes', 75000], ['980 Echoes', 240000]]],
            ['name' => 'Wild Rift', 'slug' => 'wild-rift', 'publisher' => 'Riot Games', 'nick' => null, 'brand' => 'WILD RIFT', 'colors' => ['#0ea5e9', '#0f766e'], 'id' => 'Riot ID (nama#tag)',
                'help' => 'Riot ID lengkap dengan tag, contoh: NamaKamu#1234.',
                'products' => [['425 Wild Cores', 50000], ['1000 Wild Cores', 115000], ['1850 Wild Cores', 210000]]],
            ['name' => 'League of Legends', 'slug' => 'league-of-legends', 'publisher' => 'Riot Games', 'nick' => null, 'brand' => 'LEAGUE OF LEGENDS', 'category' => 'pc', 'colors' => ['#ca8a04', '#1e3a8a'], 'id' => 'Riot ID (nama#tag)',
                'help' => 'Riot ID lengkap dengan tag, contoh: NamaKamu#1234.',
                'products' => [['575 RP', 55000], ['1380 RP', 130000], ['2800 RP', 260000]]],
            ['name' => 'Blood Strike', 'slug' => 'blood-strike', 'publisher' => 'NetEase', 'nick' => null, 'brand' => 'BLOOD STRIKE', 'colors' => ['#dc2626', '#7f1d1d'], 'id' => 'UID',
                'help' => 'UID tertera di profil.',
                'products' => [['100 Gold', 15000], ['500 Gold', 75000], ['1000 Gold', 150000]]],
            ['name' => 'Farlight 84', 'slug' => 'farlight-84', 'publisher' => 'Miracle Games', 'nick' => null, 'brand' => 'FARLIGHT 84', 'colors' => ['#a855f7', '#06b6d4'], 'id' => 'Player ID',
                'help' => 'Player ID tertera di profil.',
                'products' => [['100 Diamonds', 15000], ['500 Diamonds', 75000], ['1000 Diamonds', 150000]]],
            ['name' => 'EA FC Mobile', 'slug' => 'fc-mobile', 'publisher' => 'Electronic Arts', 'nick' => null, 'brand' => 'EA FC MOBILE', 'colors' => ['#22c55e', '#0f172a'], 'id' => 'Player ID',
                'help' => 'Hubungi admin bila ragu soal ID akunmu.',
                'products' => [['100 FC Points', 15000], ['520 FC Points', 79000], ['1070 FC Points', 159000]]],
            ['name' => 'eFootball', 'slug' => 'efootball', 'publisher' => 'Konami', 'nick' => null, 'brand' => 'EFOOTBALL', 'colors' => ['#1d4ed8', '#0ea5e9'], 'id' => 'User ID',
                'help' => 'User ID ada di menu profil.',
                'products' => [['130 eFootball Coins', 15000], ['300 eFootball Coins', 33000], ['1040 eFootball Coins', 110000]]],
            ['name' => 'Lords Mobile', 'slug' => 'lords-mobile', 'publisher' => 'IGG', 'nick' => null, 'brand' => 'LORDS MOBILE', 'colors' => ['#b45309', '#1e40af'], 'id' => 'Lord ID',
                'help' => 'Lord ID tertera di profil.',
                'products' => [['70 Gems', 15000], ['350 Gems', 75000], ['700 Gems', 150000]]],
            ['name' => 'Ragnarok M', 'slug' => 'ragnarok-m', 'publisher' => 'Gravity', 'nick' => null, 'brand' => 'RAGNAROK M', 'colors' => ['#f472b6', '#6366f1'], 'id' => 'Character ID', 'zone' => 'Server',
                'help' => 'Character ID dan server ada di menu karakter.',
                'products' => [['60 Zeny Voucher', 15000], ['300 Zeny Voucher', 75000], ['980 Zeny Voucher', 240000]]],
            ['name' => 'Tower of Fantasy', 'slug' => 'tower-of-fantasy', 'publisher' => 'Level Infinite', 'nick' => null, 'brand' => 'TOWER OF FANTASY', 'colors' => ['#38bdf8', '#e879f9'], 'id' => 'UID',
                'help' => 'UID tertera di profil.',
                'products' => [['60 Tanium', 15000], ['300 Tanium', 75000], ['980 Tanium', 240000]]],
            ['name' => 'Black Clover M', 'slug' => 'black-clover-m', 'publisher' => 'Vic Game Studios', 'nick' => null, 'brand' => 'BLACK CLOVER M', 'colors' => ['#16a34a', '#111827'], 'id' => 'User ID',
                'help' => 'User ID tertera di profil.',
                'products' => [['60 Diamonds', 15000], ['300 Diamonds', 75000], ['980 Diamonds', 240000]]],
            ['name' => 'Steam Wallet', 'slug' => 'steam-wallet', 'publisher' => 'Valve', 'nick' => null, 'brand' => 'STEAM WALLET', 'category' => 'voucher', 'colors' => ['#1e3a8a', '#0f172a'], 'id' => 'Email penerima',
                'help' => 'Kode voucher dikirim admin ke kontak yang kamu isi.',
                'products' => [['IDR 12.000', 14000], ['IDR 60.000', 66000], ['IDR 120.000', 130000]]],
            ['name' => 'Google Play Voucher', 'slug' => 'google-play', 'publisher' => 'Google', 'nick' => null, 'brand' => 'GOOGLE PLAY', 'category' => 'voucher', 'colors' => ['#22c55e', '#3b82f6'], 'id' => 'Email penerima',
                'help' => 'Kode voucher dikirim admin ke kontak yang kamu isi.',
                'products' => [['Rp 10.000', 12000], ['Rp 50.000', 55000], ['Rp 100.000', 108000]]],
            ['name' => 'Garena Shells', 'slug' => 'garena-shells', 'publisher' => 'Garena', 'nick' => null, 'brand' => 'GARENA SHELLS', 'category' => 'voucher', 'colors' => ['#ef4444', '#f97316'], 'id' => 'Player ID',
                'help' => 'Dipakai untuk game Garena. Tulis ID akun Garena-mu.',
                'products' => [['33 Shells', 10000], ['66 Shells', 20000], ['165 Shells', 50000], ['330 Shells', 100000]]],
        ];
    }

    private function seedGames(): void
    {
        foreach ($this->catalog() as $i => $g) {
            $attributes = [
                'name' => $g['name'],
                'slug' => $g['slug'],
                'publisher' => $g['publisher'],
                'category' => $g['category'] ?? 'mobile',
                'supplier_brand' => $g['brand'] ?? null,
                'nick_code' => $g['nick'] ?? null,
                'color_from' => $g['colors'][0],
                'color_to' => $g['colors'][1],
                'id_label' => $g['id'],
                'zone_label' => $g['zone'] ?? null,
                'zone_options' => $g['zone_options'] ?? null,
                'customer_no_format' => $g['format'] ?? '{id}',
                'instruction' => $g['help'] ?? null,
                'is_popular' => $g['popular'] ?? false,
                'is_active' => true,
                'sort_order' => $i + 1,
            ];

            $game = Game::query()->firstOrCreate(['slug' => $g['slug']], $attributes);

            // Game yang sudah ada (dari seed lama): lengkapi kode cek nickname bila masih kosong,
            // tanpa mengubah hal lain yang mungkin sudah kamu atur di admin.
            if (! $game->wasRecentlyCreated && blank($game->nick_code) && ! empty($g['nick'])) {
                $game->update(['nick_code' => $g['nick']]);
            }
        }
    }

    private function seedSampleProducts(): void
    {
        foreach ($this->catalog() as $g) {
            $game = Game::query()->where('slug', $g['slug'])->first();

            if (! $game) {
                continue;
            }

            foreach ($g['products'] as $i => [$name, $price]) {
                Product::query()->firstOrCreate(
                    ['sku' => 'demo-'.$g['slug'].'-'.($i + 1)],
                    [
                        'game_id' => $game->id,
                        'name' => $name,
                        'cost_price' => (int) (round($price * 0.93 / 100) * 100), // modal contoh
                        'price' => $price,
                        'price_locked' => true,
                        'sort_order' => $i,
                        'supplier_available' => true,
                    ],
                );
            }
        }
    }
}
