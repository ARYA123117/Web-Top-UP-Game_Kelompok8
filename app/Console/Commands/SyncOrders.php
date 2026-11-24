<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\TopupService;
use Illuminate\Console\Command;
use Throwable;

class SyncOrders extends Command
{
    protected $signature = 'suki:sync-orders';

    protected $description = 'Jaring pengaman: cek pembayaran tertunda, kirim ulang top up tertahan, dan cek status top up';

    public function handle(OrderService $orders, TopupService $topup): int
    {
        $mode = config('suki.mode');

        // Mode manual: tidak ada Midtrans/Digiflazz, cukup kedaluwarsakan pesanan yang tidak dikonfirmasi.
        if ($mode === 'manual') {
            Order::query()
                ->where('status', Order::PENDING)
                ->where('expires_at', '<=', now())
                ->update(['status' => Order::EXPIRED]);

            return self::SUCCESS;
        }

        // Hanya mode auto yang mengirim pesanan ke supplier (Digiflazz). Mode semi: admin kirim item manual.
        $auto = $mode === 'auto';

        // 1. Pembayaran yang belum terkonfirmasi (webhook terlambat / tidak masuk)
        Order::query()
            ->where('status', Order::PENDING)
            ->where('created_at', '<=', now()->subMinute())
            ->where('expires_at', '>', now())
            ->limit(40)->get()
            ->each(function (Order $order) use ($orders, $topup, $auto) {
                $this->guard($order, function () use ($orders, $topup, $order, $auto) {
                    if ($orders->syncPayment($order) && $auto) {
                        $topup->submit($order->id);
                    }
                });
            });

        // 2. Pesanan lewat batas bayar -> cek terakhir ke Midtrans, lalu kedaluwarsakan
        Order::query()
            ->where('status', Order::PENDING)
            ->where('expires_at', '<=', now())
            ->limit(50)->get()
            ->each(function (Order $order) use ($orders, $topup, $auto) {
                $this->guard($order, function () use ($orders, $topup, $order, $auto) {
                    if ($orders->syncPayment($order)) {
                        if ($auto) {
                            $topup->submit($order->id);
                        }

                        return;
                    }

                    if ($order->fresh()->status === Order::PENDING) {
                        $order->update(['status' => Order::EXPIRED]);
                    }
                });
            });

        if (! $auto) {
            return self::SUCCESS;
        }

        // 3. Sudah dibayar tapi belum terkirim ke supplier
        Order::query()
            ->where('status', Order::PAID)
            ->where('paid_at', '<=', now()->subMinute())
            ->limit(30)->get()
            ->each(fn (Order $order) => $this->guard($order, fn () => $topup->submit($order->id)));

        // 4. Masih diproses supplier -> tanyakan statusnya
        Order::query()
            ->where('status', Order::PROCESSING)
            ->where('processing_at', '<=', now()->subSeconds(20))
            ->limit(30)->get()
            ->each(fn (Order $order) => $this->guard($order, fn () => $topup->recheck($order)));

        return self::SUCCESS;
    }

    private function guard(Order $order, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            $this->error($order->invoice_no.': '.$e->getMessage());
            report($e);
        }
    }
}
