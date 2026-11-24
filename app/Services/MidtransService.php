<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integrasi Midtrans Snap lewat REST API (tanpa paket tambahan).
 * Dokumentasi: https://docs.midtrans.com
 */
class MidtransService
{
    /** Klien HTTP ke Midtrans. User-Agent sendiri dipasang agar tidak diblokir firewall karena UA bawaan library. */
    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->withUserAgent('Mozilla/5.0 (compatible; SukiCell/1.0; +https://suki-cell.local)')
            ->acceptJson();
    }

    private function serverKey(): string
    {
        $key = (string) config('suki.midtrans.server_key');

        if ($key === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di file .env');
        }

        return $key;
    }

    public function isProduction(): bool
    {
        return (bool) config('suki.midtrans.is_production');
    }

    public function clientKey(): string
    {
        return (string) config('suki.midtrans.client_key');
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function snapHost(): string
    {
        return $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function snapEndpoint(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiBase(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Buat transaksi Snap. Mengembalikan ['token' => ..., 'redirect_url' => ...].
     */
    public function createSnapTransaction(Order $order): array
    {
        $customer = array_filter([
            'first_name' => 'Pelanggan',
            'phone' => $order->contact_whatsapp,
            'email' => $order->contact_email,
        ]);

        $payload = [
            'transaction_details' => [
                'order_id' => $order->invoice_no,
                'gross_amount' => (int) $order->total,
            ],
            'item_details' => [[
                'id' => Str::limit($order->sku, 50, ''),
                'price' => (int) $order->total,
                'quantity' => 1,
                'name' => Str::limit($order->game_name.' - '.$order->product_name, 50, ''),
            ]],
            'customer_details' => $customer,
            'expiry' => [
                'unit' => 'minutes',
                'duration' => (int) config('suki.payment_expiry_minutes', 60),
            ],
            'callbacks' => [
                'finish' => route('invoice.show', $order->invoice_no),
            ],
        ];

        $response = $this->client()
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->snapEndpoint(), $payload);

        if ($response->failed() || ! $response->json('token')) {
            $message = $response->json('error_messages.0') ?? ('HTTP '.$response->status());

            throw new RuntimeException('Midtrans: '.$message);
        }

        return [
            'token' => $response->json('token'),
            'redirect_url' => $response->json('redirect_url'),
        ];
    }


    /** Metode untuk tampilan custom: kode => [label, payload khusus metode]. */
    public const METHODS = [
        'qris' => ['QRIS', ['payment_type' => 'qris', 'qris' => ['acquirer' => 'gopay']]],
        'bca' => ['BCA Virtual Account', ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => 'bca']]],
        'bni' => ['BNI Virtual Account', ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => 'bni']]],
        'bri' => ['BRI Virtual Account', ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => 'bri']]],
        'permata' => ['Permata Virtual Account', ['payment_type' => 'bank_transfer', 'bank_transfer' => ['bank' => 'permata']]],
        'gopay' => ['GoPay', ['payment_type' => 'gopay']],
        'shopeepay' => ['ShopeePay', ['payment_type' => 'shopeepay']],
        'card' => ['Kartu Kredit / Debit', []],
        'mandiri' => ['Mandiri Bill', ['payment_type' => 'echannel', 'echannel' => ['bill_info1' => 'Pembayaran', 'bill_info2' => 'Top up']]],
    ];


    /** Metode Snap (halaman Midtrans) yang diaktifkan untuk tiap metode, dipakai sebagai cadangan. */
    public const SNAP_CHANNELS = [
        'qris' => ['other_qris', 'gopay'],
        'gopay' => ['gopay'],
        'shopeepay' => ['shopeepay'],
        'card' => ['credit_card'],
        'bca' => ['bca_va'],
        'bni' => ['bni_va'],
        'bri' => ['bri_va'],
        'permata' => ['permata_va'],
        'mandiri' => ['echannel'],
    ];

    /** Halaman pembayaran Midtrans (Snap) yang dibatasi ke metode tertentu. Mengembalikan ['pay_url' => ...]. */
    public function hostedPage(array $payload, array $channels, string $callback): array
    {
        $response = $this->client()->acceptJson()->asJson()->timeout(25)
            ->post($this->snapEndpoint(), $payload + [
                'enabled_payments' => $channels,
                'expiry' => ['unit' => 'minutes', 'duration' => (int) config('suki.payment_expiry_minutes', 60)],
                'callbacks' => ['finish' => $callback],
            ]);

        if ($response->failed() || ! $response->json('redirect_url')) {
            throw new RuntimeException('Midtrans: '.($response->json('error_messages.0') ?? ('HTTP '.$response->status())));
        }

        return ['status_code' => '201', 'payment_type' => 'snap', 'pay_url' => $response->json('redirect_url'), 'snap_token' => $response->json('token')];
    }

    /** Payload dasar transaksi (dipakai Core API & Snap). */
    public function basePayload(Order $order, string $ref): array
    {
        return [
            'transaction_details' => ['order_id' => $ref, 'gross_amount' => (int) $order->total],
            'item_details' => [[
                'id' => Str::limit($order->sku, 50, ''),
                'price' => (int) $order->total,
                'quantity' => 1,
                'name' => Str::limit($order->game_name.' - '.$order->product_name, 50, ''),
            ]],
            'customer_details' => array_filter(['first_name' => 'Pelanggan', 'phone' => $order->contact_whatsapp, 'email' => $order->contact_email]),
        ];
    }

    /** Cadangan: jika Core API ditolak untuk suatu metode, arahkan ke halaman Snap untuk metode itu saja. */
    public function chargeViaHostedPage(Order $order, string $method, string $ref): array
    {
        return $this->hostedPage($this->basePayload($order, $ref), self::SNAP_CHANNELS[$method], route('invoice.show', $order->invoice_no));
    }

    /** Core API: buat tagihan untuk satu metode. Mengembalikan respons Midtrans (status_code 200/201). */
    public function charge(Order $order, string $method, string $ref): array
    {
        $callback = route('invoice.show', $order->invoice_no);

        $payload = [
            'transaction_details' => ['order_id' => $ref, 'gross_amount' => (int) $order->total],
            'item_details' => [[
                'id' => Str::limit($order->sku, 50, ''),
                'price' => (int) $order->total,
                'quantity' => 1,
                'name' => Str::limit($order->game_name.' - '.$order->product_name, 50, ''),
            ]],
            'customer_details' => array_filter(['first_name' => 'Pelanggan', 'phone' => $order->contact_whatsapp, 'email' => $order->contact_email]),
        ];

        // Kartu kredit/debit: pakai halaman aman Midtrans (3-D Secure ditangani Midtrans), dibuka di tab baru.
        if ($method === 'card') {
            return $this->hostedPage($payload, ['credit_card'], $callback);
        }

        $payload['custom_expiry'] = ['expiry_duration' => (int) config('suki.payment_expiry_minutes', 60), 'unit' => 'minute'];
        $payload += self::METHODS[$method][1];

        if ($method === 'gopay') {
            $payload['gopay'] = ['enable_callback' => true, 'callback_url' => $callback];
        } elseif ($method === 'shopeepay') {
            $payload['shopeepay'] = ['callback_url' => $callback];
        }

        $response = $this->client()
            ->acceptJson()->asJson()->timeout(25)
            ->post($this->apiBase().'/v2/charge', $payload);

        $result = $response->json() ?? [];

        if (! in_array((string) ($result['status_code'] ?? ''), ['200', '201'], true)) {
            $detail = $result['status_message'] ?? ('HTTP '.$response->status().' '.Str::limit(trim(strip_tags($response->body())), 160));
            if (! empty($result['validation_messages'])) {
                $detail .= ' ('.implode('; ', (array) $result['validation_messages']).')';
            }

            throw new RuntimeException('Midtrans: '.$detail);
        }

        return $result;
    }

    /** Batalkan tagihan lama (saat pelanggan ganti metode). Kegagalan diabaikan. */
    public function cancel(string $ref): void
    {
        try {
            $this->client()->acceptJson()->timeout(15)
                ->post($this->apiBase().'/v2/'.rawurlencode($ref).'/cancel');
        } catch (\Throwable $e) {
            // abaikan
        }
    }

    /** Cek status transaksi langsung ke Midtrans (dipakai sebagai cadangan webhook). */
    public function status(string $orderId): array
    {
        $response = $this->client()
            ->acceptJson()
            ->timeout(20)
            ->get($this->apiBase().'/v2/'.rawurlencode($orderId).'/status');

        $result = $response->json() ?? [];

        if (! isset($result['transaction_status'])) {
            // Simpan info untuk diagnosa: kode HTTP & isi balasan (mis. 401 = Server Key salah, 403 = diblokir)
            $result['_http'] = $response->status();
            $result['_body'] = \Illuminate\Support\Str::limit(trim(strip_tags($response->body())), 200);
        }

        return $result;
    }

    /**
     * Cek status lewat host Snap memakai snap token. Dipakai saat host api.* menolak (403).
     * Mengembalikan array kosong jika gagal.
     */
    public function statusByToken(string $token): array
    {
        try {
            $response = $this->client()->timeout(20)->get($this->snapHost().'/snap/v1/transactions/'.rawurlencode($token).'/status');
        } catch (\Throwable $e) {
            return [];
        }

        $result = $response->json() ?? [];

        if (! isset($result['transaction_status'])) {
            $result['_http'] = $response->status();
            $result['_body'] = \Illuminate\Support\Str::limit(trim(strip_tags($response->body())), 200);
        }

        return $result;
    }

    /** signature_key = SHA512(order_id + status_code + gross_amount + server_key) */
    public function verifySignature(array $payload): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                return false;
            }
        }

        $expected = hash('sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$this->serverKey());

        return hash_equals($expected, (string) $payload['signature_key']);
    }
}
