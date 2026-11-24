<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim pesanan yang sudah dibayar ke supplier dan mencatat hasilnya.
 */
class TopupService
{
    public function __construct(private DigiflazzService $digiflazz)
    {
    }

    /** Kirim pesanan berstatus PAID ke supplier (aman dipanggil berulang). */
    public function submit(int $orderId): void
    {
        $order = null;

        DB::transaction(function () use ($orderId, &$order) {
            $locked = Order::query()->whereKey($orderId)->lockForUpdate()->first();

            if (! $locked || $locked->status !== Order::PAID) {
                return;
            }

            $attempt = $locked->supplier_attempts + 1;

            $locked->update([
                'status' => Order::PROCESSING,
                'processing_at' => now(),
                'supplier_attempts' => $attempt,
                // ref_id baru tiap percobaan ulang supaya tidak bentrok dengan transaksi gagal sebelumnya
                'supplier_ref_id' => $attempt === 1 ? $locked->invoice_no : $locked->invoice_no.'-R'.$attempt,
            ]);

            $order = $locked;
        });

        if ($order) {
            $this->send($order);
        }
    }

    /** Cek ulang pesanan yang masih diproses (kirim ulang dengan ref_id yang sama). */
    public function recheck(Order $order): void
    {
        if ($order->status === Order::PROCESSING && $order->supplier_ref_id) {
            $this->send($order);
        }
    }

    private function send(Order $order): void
    {
        try {
            $result = $this->digiflazz->topup($order);
        } catch (Throwable $e) {
            // Belum tahu apakah permintaan sampai ke supplier. Biarkan PROCESSING,
            // jadwal `suki:sync-orders` akan mengecek ulang dengan ref_id yang sama.
            Log::error('Top up '.$order->invoice_no.' belum terkonfirmasi: '.$e->getMessage());

            return;
        }

        $this->applyResult($order, $result);
    }

    /** Terapkan hasil dari supplier (API atau webhook). Hanya mengubah pesanan PROCESSING. */
    public function applyResult(Order $order, array $result): void
    {
        DB::transaction(function () use ($order, $result) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== Order::PROCESSING) {
                return;
            }

            $base = [
                'supplier_status' => $result['status'],
                'supplier_rc' => $result['rc'],
                'supplier_message' => $result['message'],
            ];

            if ($result['status'] === 'success') {
                $locked->update($base + [
                    'status' => Order::SUCCESS,
                    'supplier_sn' => $result['sn'],
                    'completed_at' => now(),
                ]);
            } elseif ($result['status'] === 'failed') {
                $locked->update($base + [
                    'status' => Order::FAILED,
                    'needs_refund' => true,
                    'completed_at' => now(),
                ]);
            } else {
                $locked->update($base);
            }
        });
    }

    /** Admin: coba kirim ulang pesanan gagal / tertahan. */
    public function retry(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if ($locked && in_array($locked->status, [Order::FAILED, Order::PAID], true)) {
                $locked->update([
                    'status' => Order::PAID,
                    'needs_refund' => false,
                    'completed_at' => null,
                    'supplier_status' => null,
                    'supplier_rc' => null,
                    'supplier_message' => null,
                ]);
            }
        });

        $this->submit($order->id);
    }
}
