<?php

namespace App\Http\Controllers;

use App\Jobs\SubmitTopup;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Cache;
use Throwable;

class InvoiceController extends Controller
{
    public function show(string $invoice, MidtransService $midtrans)
    {
        $order = Order::query()->with('game')->where('invoice_no', strtoupper($invoice))->firstOrFail();

        return view('invoice.show', [
            'order' => $order,
            'snapJs' => $midtrans->snapJsUrl(),
            'clientKey' => $midtrans->clientKey(),
        ]);
    }

    /**
     * Dipanggil berkala oleh halaman invoice untuk memperbarui status.
     * Untuk pesanan yang belum dibayar, sekalian tanya Midtrans (maks. 1x / 10 detik)
     * sebagai cadangan jika webhook belum masuk (mis. saat testing di komputer lokal).
     */
    public function status(string $invoice, \Illuminate\Http\Request $request, OrderService $orders)
    {
        $order = Order::query()->where('invoice_no', strtoupper($invoice))->firstOrFail();

        if (config('suki.mode') !== 'manual' && $order->status === Order::PENDING && Cache::add('suki.sync.'.$order->id, 1, $request->boolean('force') ? 1 : 4)) {
            try {
                if ($orders->syncPayment($order) && config('suki.mode') === 'auto') {
                    SubmitTopup::dispatchAfterResponse($order->id);
                }
            } catch (Throwable $e) {
                report($e);
            }

            $order->refresh();
        }

        return response()->json([
            'status' => $order->status,
            'label' => $order->label(),
            'final' => $order->isFinal(),
        ]);
    }

    /** Tampilan custom: pelanggan memilih metode bayar -> buat tagihan Midtrans. */
    public function pay(string $invoice, \Illuminate\Http\Request $request, OrderService $orders)
    {
        abort_unless(config('suki.mode') !== 'manual' && config('suki.payment_ui') === 'custom', 404);

        $order = Order::query()->where('invoice_no', strtoupper($invoice))->firstOrFail();
        $method = (string) $request->input('method');

        if (! isset(\App\Services\MidtransService::METHODS[$method])) {
            return response()->json(['ok' => false, 'message' => 'Metode pembayaran tidak dikenal.'], 422);
        }

        if (! $order->isPayable()) {
            return response()->json(['ok' => false, 'message' => 'Pesanan ini tidak bisa dibayar lagi. Muat ulang halaman.'], 422);
        }

        try {
            $data = $orders->startPayment($order, $method);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'paid' => (bool) ($data['paid'] ?? false), 'data' => $data]);
    }
}
