<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cek nickname game. Dua penyedia (pilih lewat SUKI_NICK_PROVIDER di .env):
 *
 *  isan     (bawaan) gratis, tanpa API key, banyak game. Proyek open source
 *           https://github.com/ihsangan/valid  (lisensi CC BY-NC-SA 4.0, non-komersial,
 *           tidak resmi dari publisher). Bisa di-host sendiri di Cloudflare Workers.
 *  kokinpay butuh API key. https://api.kokinpay.com/docs/check-nick-game
 *  off      mematikan fitur.
 *
 * Kolom games.nick_code berisi kode game milik penyedia yang dipilih
 * (isan: ml, ff, gi, ... | kokinpay: mobile-legends, ...).
 *
 * Hasil check():
 *   found       -> ID valid, 'nickname' terisi
 *   not_found   -> ID/Server salah (kesalahan pengguna), 'message' siap ditampilkan
 *   unavailable -> layanan bermasalah / belum disetel (BUKAN salah pengguna)
 */
class NicknameService
{
    public const FOUND = 'found';
    public const NOT_FOUND = 'not_found';
    public const UNAVAILABLE = 'unavailable';

    /** Kode isan yang membutuhkan parameter "server" (selain itu cukup "id"). */
    private const ISAN_ZONE_GAMES = ['ml', 'mcgg', 'la', 'pgr'];

    public function provider(): string
    {
        $provider = strtolower((string) config('suki.nickname.provider', 'isan'));

        return in_array($provider, ['isan', 'kokinpay'], true) ? $provider : 'off';
    }

    /** Aktif jika penyedia dipilih (dan siap dipakai) serta, bila game diberikan, game punya kode. */
    public function enabled(?Game $game = null): bool
    {
        $provider = $this->provider();

        if ($provider === 'off') {
            return false;
        }

        if ($provider === 'kokinpay' && blank(config('suki.kokinpay.api_key'))) {
            return false;
        }

        return $game === null || filled($game->nick_code);
    }

    /**
     * @return array{result: string, nickname: ?string, message: ?string}
     */
    public function check(Game $game, string $id, ?string $zone = null): array
    {
        if (! $this->enabled($game)) {
            return $this->unavailable('Cek nickname belum diaktifkan untuk game ini.');
        }

        $zone = filled($zone) ? $zone : null;
        $provider = $this->provider();
        $cacheKey = 'suki.nick.'.md5($provider.'|'.$game->nick_code.'|'.$id.'|'.$zone);

        if ($hit = Cache::get($cacheKey)) {
            return $hit;
        }

        [$result, $ttl] = $provider === 'isan'
            ? $this->viaIsan($game, $id, $zone)
            : $this->viaKokinpay($game, $id, $zone);

        if ($ttl > 0 && $result['result'] !== self::UNAVAILABLE) {
            Cache::put($cacheKey, $result, $ttl);
        }

        return $result;
    }

    // ------------------------------------------------------------------ isan

    /** @return array{0: array, 1: int} [hasil, lama cache detik] */
    private function viaIsan(Game $game, string $id, ?string $zone): array
    {
        $code = strtolower(trim((string) $game->nick_code));

        // decode=false: nama dikirim ter-encode URL (lebih stabil, sesuai saran dokumentasi isan)
        $query = ['id' => $id, 'decode' => 'false'];

        if ($zone !== null && in_array($code, self::ISAN_ZONE_GAMES, true)) {
            $query['server'] = $zone;
        }

        $url = rtrim((string) config('suki.nickname.isan_url'), '/').'/'.rawurlencode($code);

        try {
            $response = Http::acceptJson()->timeout(12)->get($url, $query);
        } catch (Throwable $e) {
            Log::warning('API isan tidak terjangkau: '.$e->getMessage());

            return [$this->unavailable(), 0];
        }

        $json = $response->json();

        if (! is_array($json) || ! array_key_exists('success', $json)) {
            Log::error('API isan: respons tidak dikenali (HTTP '.$response->status().') untuk '.$code);

            return [$this->unavailable(), 0];
        }

        $name = trim(rawurldecode((string) ($json['name'] ?? '')));

        if ($json['success'] === true && $name !== '') {
            return [['result' => self::FOUND, 'nickname' => $name, 'message' => null], 600];
        }

        $message = (string) ($json['message'] ?? '');

        // Hanya anggap "ID salah" bila pesannya jelas menyatakan itu; selain itu perlakukan sebagai
        // gangguan layanan supaya pelanggan tidak ditolak karena error di sisi penyedia.
        if ($response->status() === 404
            || preg_match('/not\s*found|tidak\s*ditemukan|not\s*exist|invalid\s*(id|user|player|uid)/i', $message)) {
            return [$this->notFound($game), 120];
        }

        Log::error('API isan gagal untuk '.$code.' (HTTP '.$response->status().'): '.$message);

        return [$this->unavailable(), 0];
    }

    // -------------------------------------------------------------- kokinpay

    /** @return array{0: array, 1: int} */
    private function viaKokinpay(Game $game, string $id, ?string $zone): array
    {
        $payload = [
            'api_key' => config('suki.kokinpay.api_key'),
            'id' => $id,
            'game_code' => $game->nick_code,
        ];

        if ($zone !== null) {
            $payload['server'] = $zone;
        }

        foreach ($this->kokinpayEndpoints() as $url) {
            try {
                $response = Http::acceptJson()->asJson()->timeout(10)->post($url, $payload);
            } catch (Throwable $e) {
                Log::warning('KokinPay tidak terjangkau ('.$url.'): '.$e->getMessage());

                continue;
            }

            $json = $response->json();

            // Bukan respons API (mis. halaman 404 HTML dari alamat yang salah): coba alamat berikutnya.
            if (! is_array($json) || ! array_key_exists('status', $json)) {
                continue;
            }

            return $this->interpretKokinpay($response->status(), $json, $game);
        }

        return [$this->unavailable(), 0];
    }

    /** @return array{0: array, 1: int} */
    private function interpretKokinpay(int $http, array $json, Game $game): array
    {
        $message = (string) ($json['message'] ?? '');

        if (($json['status'] ?? false) === true) {
            $nickname = trim((string) ($json['data']['nickname'] ?? ''));

            if ($nickname !== '') {
                return [['result' => self::FOUND, 'nickname' => $nickname, 'message' => null], 600];
            }

            return [$this->unavailable(), 0];
        }

        if ($http === 404) {
            return [$this->notFound($game), 120];
        }

        if ($http === 400 && str_contains(strtolower($message), 'server')) {
            return [[
                'result' => self::NOT_FOUND,
                'nickname' => null,
                'message' => 'Lengkapi '.($game->zone_label ?: 'Server ID').' terlebih dahulu.',
            ], 0];
        }

        // 400 lain (kode game salah, parameter kurang), 401 (API key salah), 5xx: masalah di sisi kita/layanan.
        Log::error('KokinPay mengembalikan HTTP '.$http.' untuk game '.$game->slug.': '.$message);

        return [$this->unavailable(), 0];
    }

    /** Alamat dari .env; dokumentasi KokinPay menulis dua versi (/v1 dan tanpa /v1), jadi keduanya dicoba. */
    private function kokinpayEndpoints(): array
    {
        $primary = (string) config('suki.kokinpay.endpoint');
        $alternate = preg_replace('#/v1(?=/)#', '', $primary);

        return array_values(array_unique(array_filter([$primary, $alternate])));
    }

    // ---------------------------------------------------------------- umum

    private function notFound(Game $game): array
    {
        return [
            'result' => self::NOT_FOUND,
            'nickname' => null,
            'message' => 'ID tidak ditemukan. Periksa kembali '.$game->id_label.($game->needsZone() ? ' dan '.$game->zone_label : '').' kamu.',
        ];
    }

    private function unavailable(string $message = 'Cek nickname sedang tidak tersedia. Kamu tetap bisa melanjutkan pesanan.'): array
    {
        return ['result' => self::UNAVAILABLE, 'nickname' => null, 'message' => $message];
    }
}
