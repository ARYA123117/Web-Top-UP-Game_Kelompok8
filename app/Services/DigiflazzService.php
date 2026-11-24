<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Integrasi supplier Digiflazz (akun Buyer / prepaid).
 * Dokumentasi: https://developer.digiflazz.com
 */
class DigiflazzService
{
    private function username(): string
    {
        $value = (string) config('suki.digiflazz.username');

        if ($value === '' || ! config('suki.digiflazz.api_key')) {
            throw new RuntimeException('DIGIFLAZZ_USERNAME / DIGIFLAZZ_API_KEY belum diisi di file .env');
        }

        return $value;
    }

    private function sign(string $suffix): string
    {
        return md5($this->username().config('suki.digiflazz.api_key').$suffix);
    }

    private function post(string $path, array $body): array
    {
        $response = Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(rtrim((string) config('suki.digiflazz.base_url'), '/').'/'.ltrim($path, '/'), $body);

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException('Respons Digiflazz tidak valid (HTTP '.$response->status().')');
        }

        return $json;
    }

    /**
     * Daftar harga prepaid. Di-cache 5 menit karena Digiflazz membatasi permintaan daftar harga.
     */
    public function priceList(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('suki.digiflazz.pricelist');
        }

        return Cache::remember('suki.digiflazz.pricelist', 300, function () {
            $json = $this->post('price-list', [
                'cmd' => 'prepaid',
                'username' => $this->username(),
                'sign' => $this->sign('pricelist'),
            ]);

            $data = $json['data'] ?? null;

            // Jika gagal, "data" berisi objek error (bukan daftar produk)
            if (! is_array($data) || (isset($data['rc']) && ! array_is_list($data))) {
                throw new RuntimeException('Digiflazz: '.($data['message'] ?? 'gagal mengambil daftar harga'));
            }

            return $data;
        });
    }

    /**
     * Brand kategori Games & Voucher beserta jumlah produk yang tersedia.
     * Kunci = nama brand persis seperti di Digiflazz.
     *
     * @return array<string, array{category: string, count: int, min_price: int}>
     */
    public function brands(): array
    {
        $brands = [];

        foreach ($this->priceList() as $item) {
            $category = (string) ($item['category'] ?? '');
            $brand = trim((string) ($item['brand'] ?? ''));

            if ($brand === '' || ! in_array(strtolower($category), ['games', 'game', 'voucher'], true)) {
                continue;
            }

            $available = (bool) ($item['buyer_product_status'] ?? false)
                && (bool) ($item['seller_product_status'] ?? false);

            if (! $available) {
                continue;
            }

            $price = (int) ($item['price'] ?? 0);

            if (! isset($brands[$brand])) {
                $brands[$brand] = ['category' => $category, 'count' => 0, 'min_price' => $price];
            }

            $brands[$brand]['count']++;
            $brands[$brand]['min_price'] = min($brands[$brand]['min_price'], $price);
        }

        ksort($brands, SORT_NATURAL | SORT_FLAG_CASE);

        return $brands;
    }

    /** Saldo deposit Digiflazz (rupiah) atau null jika gagal. */
    public function balance(): ?int
    {
        $json = $this->post('cek-saldo', [
            'cmd' => 'deposit',
            'username' => $this->username(),
            'sign' => $this->sign('depo'),
        ]);

        $deposit = $json['data']['deposit'] ?? null;

        return is_numeric($deposit) ? (int) $deposit : null;
    }

    /**
     * Kirim (atau cek ulang) transaksi top up.
     * Mengirim ulang dengan ref_id yang sama = cek status transaksi tsb.
     */
    public function topup(Order $order): array
    {
        $refId = $order->supplier_ref_id ?: $order->invoice_no;

        $json = $this->post('transaction', [
            'username' => $this->username(),
            'buyer_sku_code' => $order->sku,
            'customer_no' => $order->customer_no,
            'ref_id' => $refId,
            'sign' => $this->sign($refId),
            'testing' => (bool) config('suki.digiflazz.testing'),
        ]);

        $data = $json['data'] ?? null;

        if (! is_array($data) || ! isset($data['status'])) {
            throw new RuntimeException('Respons transaksi Digiflazz tidak dikenali.');
        }

        return $this->normalize($data);
    }

    /** Samakan format status dari API maupun webhook. */
    public function normalize(array $data): array
    {
        $raw = strtolower(trim((string) ($data['status'] ?? '')));

        $status = match (true) {
            in_array($raw, ['sukses', 'success'], true) => 'success',
            in_array($raw, ['gagal', 'failed', 'fail'], true) => 'failed',
            default => 'pending', // pending / processing / lainnya
        };

        return [
            'status' => $status,
            'rc' => isset($data['rc']) ? (string) $data['rc'] : null,
            'message' => isset($data['message']) ? (string) $data['message'] : null,
            'sn' => isset($data['sn']) && $data['sn'] !== '' ? (string) $data['sn'] : null,
            'ref_id' => isset($data['ref_id']) ? (string) $data['ref_id'] : null,
        ];
    }
}
