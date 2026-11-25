<?php

namespace App\Services;

use App\Models\Game;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderService
{
    public function __construct(private MidtransService $midtrans)
    {
    }

    /**
     * Buat pesanan baru + transaksi pembayaran Midtrans.
     *
     * @param  array{account_id: string, zone_id: ?string, contact_whatsapp: string, contact_email: ?string}  $data
     *
     * @throws Throwable jika pembayaran gagal dibuat (pesanan otomatis dibatalkan)
     */
    public function create(Game $game, Product $product, array $data): Order
    {
        $order = Order::query()->create([
            'invoice_no' => Order::generateInvoice(),
            'game_id' => $game->id,
            'product_id' => $product->id,
            'game_name' => $game->name,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'account_id' => $data['account_id'],
            'zone_id' => $data['zone_id'] ?? null,
            'nickname' => $data['nickname'] ?? null,
            'customer_no' => $game->customerNo($data['account_id'], $data['zone_id'] ?? null),
            'contact_whatsapp' => $data['contact_whatsapp'],
            'contact_email' => $data['contact_email'] ?? null,
            'cost_price' => $product->cost_price,
            'total' => $product->price,
            'status' => Order::PENDING,
            // diberi jeda 5 menit setelah kedaluwarsa Midtrans agar notifikasi terakhir sempat masuk
            'expires_at' => config('suki.mode') === 'manual'
                ? now()->addHours((int) config('suki.manual_expiry_hours', 24))
                : now()->addMinutes((int) config('suki.payment_expiry_minutes', 60) + 5),
        ]);

        // Mode manual: tidak ada payment gateway. Pesanan menunggu konfirmasi admin via WhatsApp.
        if (config('suki.mode') === 'manual') {
            return $order;
        }

        // Tampilan custom: tagihan baru dibuat saat pelanggan memilih metode bayar (startPayment).
        if (config('suki.payment_ui') === 'custom') {
            return $order;
        }

        try {
            $snap = $this->midtrans->createSnapTransaction($order);
        } catch (Throwable $e) {
            $order->update([
                'status' => Order::CANCELLED,
                'admin_note' => 'Gagal membuat pembayaran: '.$e->getMessage(),
            ]);

            throw $e;
        }

        $order->update([
            'snap_token' => $snap['token'],
            'payment_url' => $snap['redirect_url'],
        ]);

        return $order;
    }

    /**
     * Terapkan notifikasi/status pembayaran dari Midtrans.
     * Mengembalikan true jika pesanan BARU SAJA berubah menjadi PAID.
     */
    public function applyPayment(Order $order, array $payload): bool
    {
        $status = (string) ($payload['transaction_status'] ?? '');
        $fraud = $payload['fraud_status'] ?? null;
        $paymentType = $payload['payment_type'] ?? null;
        $amount = isset($payload['gross_amount']) ? (int) round((float) $payload['gross_amount']) : (int) $order->total;
        $becamePaid = false;

        DB::transaction(function () use ($order, $status, $fraud, $paymentType, $amount, &$becamePaid) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked) {
                return;
            }

            $isPaid = $status === 'settlement'
                || ($status === 'capture' && ($fraud === null || $fraud === 'accept'));

            if ($isPaid) {
                if ($amount !== (int) $locked->total) {
                    Log::critical('Nominal pembayaran tidak cocok untuk '.$locked->invoice_no
                        ."  (Midtrans: {$amount}, pesanan: {$locked->total})");

                    return;
                }

                // Pembayaran yang masuk terlambat (setelah kedaluwarsa/dibatalkan) tetap dihitung.
                if (in_array($locked->status, [Order::PENDING, Order::EXPIRED, Order::CANCELLED], true)) {
                    $locked->update([
                        'status' => Order::PAID,
                        'paid_at' => now(),
                        'payment_type' => $paymentType ?: $locked->payment_type,
                    ]);
                    $becamePaid = true;

                    // Demo: pengiriman item disimulasikan, pesanan langsung selesai (hanya mode semi).
                    if (config('suki.mode') === 'semi' && config('suki.demo_delivery')) {
                        $locked->update([
                            'status' => Order::SUCCESS,
                            'processing_at' => now(),
                            'completed_at' => now(),
                            'admin_note' => trim($locked->admin_note."\nPengiriman item disimulasikan otomatis (mode demo)."),
                        ]);
                    }
                }

                return;
            }

            if ($locked->status !== Order::PENDING) {
                return;
            }

            if ($status === 'expire') {
                $locked->update(['status' => Order::EXPIRED]);
            } elseif ($status === 'cancel') {
                $locked->update(['status' => Order::CANCELLED]);
            } elseif ($paymentType && $locked->payment_type !== $paymentType) {
                // pending / deny / failure: simpan metode saja, pelanggan masih bisa mencoba lagi
                $locked->update(['payment_type' => $paymentType]);
            }
        });

        return $becamePaid;
    }

    /** Tanya status ke Midtrans lalu terapkan. True jika baru berubah menjadi PAID. */
    public function syncPayment(Order $order): bool
    {
        $current = $order->pay_ref ?: $order->invoice_no;

        // Semua order_id yang pernah dipakai pesanan ini (ganti metode membuat order_id baru).
        $refs = [$current, $order->invoice_no];
        for ($i = 2, $max = (int) (((array) $order->pay_data)['attempt'] ?? 1); $i <= $max; $i++) {
            $refs[] = $order->invoice_no.'-'.$i;
        }

        $currentResult = null;
        $lastEmpty = [];

        foreach (array_unique($refs) as $ref) {
            $result = $this->midtrans->status($ref);

            if (! isset($result['transaction_status'])) {
                if ($ref === $current) {
                    $lastEmpty = $result;
                }

                continue; // belum ada transaksi dengan order_id ini
            }

            if ($ref === $current) {
                $currentResult = $result;
            }

            $paid = $result['transaction_status'] === 'settlement'
                || ($result['transaction_status'] === 'capture' && ($result['fraud_status'] ?? 'accept') === 'accept');

            if ($paid) {
                $this->lastNote = $ref.': '.$result['transaction_status'];

                return $this->applyPayment($order, $result);
            }
        }

        // Host api.* menolak (403)? Coba cek lewat host Snap memakai snap token pesanan ini.
        if (! $currentResult) {
            $tokens = array_filter(array_unique(array_merge(
                [$order->snap_token],
                (array) (((array) $order->pay_data)['snap_tokens'] ?? []),
            )));

            foreach ($tokens as $token) {
                $result = $this->midtrans->statusByToken($token);

                if (! isset($result['transaction_status'])) {
                    $lastEmpty = $lastEmpty ?: $result;

                    continue;
                }

                $paid = $result['transaction_status'] === 'settlement'
                    || ($result['transaction_status'] === 'capture' && ($result['fraud_status'] ?? 'accept') === 'accept');

                if ($paid || $token === end($tokens)) {
                    $this->lastNote = 'snap: '.$result['transaction_status'];

                    return $this->applyPayment($order, $result);
                }
            }
        }

        if (! $currentResult) {
            $http = (int) ($lastEmpty['_http'] ?? 200);
            $msg = $lastEmpty['status_message'] ?? ($lastEmpty['_body'] ?? '');
            $this->lastNote = 'HTTP '.$http.' - '.($msg ?: 'belum ada transaksi di Midtrans untuk '.$current);
            Log::warning('Midtrans status '.$order->invoice_no.': '.json_encode($lastEmpty));

            return false;
        }

        $this->lastNote = $current.': '.$currentResult['transaction_status'];

        return $this->applyPayment($order, $currentResult);
    }

    /** Ringkasan balasan Midtrans terakhir (untuk pesan di panel admin). */
    public string $lastNote = '';

    /**
     * Tampilan custom: buat tagihan Midtrans untuk metode yang dipilih pelanggan.
     * Jika sebelumnya sudah memilih metode lain, tagihan lama dibatalkan dan dibuat yang baru.
     *
     * @return array<string, mixed> data yang ditampilkan ke pelanggan
     */
    public function startPayment(Order $order, string $method): array
    {
        if (! isset(MidtransService::METHODS[$method])) {
            throw new \InvalidArgumentException('Metode pembayaran tidak dikenal.');
        }

        $old = (array) $order->pay_data;

        // Jika tagihan lama ternyata sudah dibayar, jangan dibuat ulang.
        if ($order->pay_ref && $this->syncPayment($order)) {
            return ['paid' => true];
        }

        $order->refresh();

        if ($order->status !== Order::PENDING) {
            return ['paid' => $order->status !== Order::EXPIRED && $order->status !== Order::CANCELLED];
        }

        if ($order->pay_ref && ($old['method'] ?? null) === $method) {
            return $old; // metode sama: tampilkan tagihan yang sudah ada
        }

        $attempt = (int) ($old['attempt'] ?? 0) + 1;
        $ref = $attempt === 1 ? $order->invoice_no : $order->invoice_no.'-'.$attempt;

        $fallback = false;

        try {
            if (! config('suki.core_api') || $method === 'card') {
                $result = $this->midtrans->chargeViaHostedPage($order, $method, $ref);
                $fallback = true;
            } else {
                $result = $this->midtrans->charge($order, $method, $ref);
            }
        } catch (Throwable $e) {
            // Core API ditolak (mis. metode belum aktif di akun / 403): pakai halaman Snap untuk metode ini saja.
            Log::warning('Core API gagal untuk '.$method.' ('.$ref.'): '.$e->getMessage());
            $result = $this->midtrans->chargeViaHostedPage($order, $method, $ref);
            $fallback = true;
        }

        if ($order->pay_ref) {
            $this->midtrans->cancel($order->pay_ref);
        }

        $data = [
            'method' => $method,
            'label' => MidtransService::METHODS[$method][0],
            'attempt' => $attempt,
            'fallback' => $fallback,
            'va' => $result['va_numbers'][0]['va_number'] ?? ($result['permata_va_number'] ?? null),
            'biller_code' => $result['biller_code'] ?? null,
            'bill_key' => $result['bill_key'] ?? null,
            'qr_string' => $result['qr_string'] ?? null,
            'qr_url' => collect($result['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null,
            'snap_tokens' => array_values(array_filter(array_merge((array) ($old['snap_tokens'] ?? []), [$result['snap_token'] ?? null]))),
            'pay_url' => $result['pay_url'] ?? (collect($result['actions'] ?? [])->firstWhere('name', 'deeplink-redirect')['url'] ?? null),
        ];

        $order->update([
            'pay_ref' => $ref,
            'pay_method' => $method,
            'pay_data' => $data,
            'payment_type' => $result['payment_type'] ?? $order->payment_type,
        ]);

        return $data;
    }

    /**
     * Cek pembayaran semua pesanan yang masih menunggu (dipakai panel admin agar status
     * ter-update tanpa webhook / scheduler saat testing lokal). Dibatasi per pesanan 10 detik.
     */
    public function syncPending(int $limit = 10): void
    {
        if (config('suki.mode') === 'manual') {
            return;
        }

        Order::query()
            ->where('status', Order::PENDING)
            ->where(fn ($q) => $q->whereNotNull('snap_token')->orWhereNotNull('pay_ref'))
            ->latest()
            ->limit($limit)
            ->get()
            ->each(function (Order $order) {
                if (! \Illuminate\Support\Facades\Cache::add('suki.sync.'.$order->id, 1, 10)) {
                    return;
                }

                try {
                    if ($this->syncPayment($order) && config('suki.mode') === 'auto') {
                        \App\Jobs\SubmitTopup::dispatchAfterResponse($order->id);
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });
    }
}
