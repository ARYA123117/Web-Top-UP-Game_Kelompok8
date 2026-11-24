<?php

namespace App\Jobs;

use App\Services\TopupService;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Kirim pesanan yang sudah dibayar ke supplier.
 *
 * Sengaja TIDAK memakai antrean (queue worker), jadi website bisa jalan di hosting biasa.
 * Dipanggil dengan SubmitTopup::dispatchAfterResponse($orderId) agar webhook
 * langsung dibalas 200 ke Midtrans, lalu top up diproses setelahnya.
 */
class SubmitTopup
{
    use Dispatchable;

    public function __construct(public int $orderId)
    {
    }

    public function handle(TopupService $topup): void
    {
        $topup->submit($this->orderId);
    }
}
