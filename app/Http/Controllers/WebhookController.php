<?php

namespace App\Http\Controllers;

use App\Jobs\SubmitTopup;
use App\Models\Order;
use App\Services\DigiflazzService;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\TopupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /**
     * Notifikasi pembayaran Midtrans.
     * Atur di Midtrans Dashboard > Settings > Payment > Notification URL:
     *   https://domainmu.com/api/webhooks/midtrans
     */
    public function midtrans(Request $request, MidtransService $midtrans, OrderService $orders): JsonResponse
    {
        $payload = $request->all();

        if (! $midtrans->verifySignature($payload)) {
            abort(403, 'Signature tidak valid');
        }

        $order = Order::query()->where('invoice_no', $payload['order_id'])->orWhere('pay_ref', $payload['order_id'])->first();

        // Pesanan tidak dikenal (mis. tombol "Test notification" di dashboard): balas 200 agar tidak di-retry.
        if (! $order) {
            return response()->json(['ok' => true, 'note' => 'order tidak ditemukan']);
        }

        // Notifikasi tagihan lama (sudah diganti metode) selain pembayaran sukses diabaikan,
        // supaya pembatalan tagihan lama tidak membatalkan pesanan.
        $current = $order->pay_ref ?: $order->invoice_no;
        if ($payload['order_id'] !== $current && ! in_array($payload['transaction_status'] ?? '', ['settlement', 'capture'], true)) {
            return response()->json(['ok' => true, 'note' => 'tagihan lama diabaikan']);
        }

        if ($orders->applyPayment($order, $payload) && config('suki.mode') === 'auto') {
            // Balas 200 ke Midtrans dulu, lalu kirim top up ke supplier.
            // (Mode semi: pesanan berhenti di "Dibayar", admin mengirim item manual.)
            SubmitTopup::dispatchAfterResponse($order->id);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Callback status transaksi Digiflazz.
     * Atur di Digiflazz > Atur Koneksi > API > Webhook:
     *   URL    : https://domainmu.com/api/webhooks/digiflazz
     *   Secret : isi sama dengan DIGIFLAZZ_WEBHOOK_SECRET di .env
     */
    public function digiflazz(Request $request, DigiflazzService $digiflazz, TopupService $topup): JsonResponse
    {
        $secret = (string) config('suki.digiflazz.webhook_secret');

        if ($secret === '') {
            abort(403, 'Webhook secret belum diatur');
        }

        $expected = 'sha1='.hash_hmac('sha1', $request->getContent(), $secret);

        if (! hash_equals($expected, (string) $request->header('X-Hub-Signature'))) {
            abort(403, 'Signature tidak valid');
        }

        $data = $request->input('data');

        // Event "ping" tidak membawa data transaksi
        if (! is_array($data) || empty($data['ref_id'])) {
            return response()->json(['ok' => true]);
        }

        $order = Order::query()->where('supplier_ref_id', (string) $data['ref_id'])->first();

        if ($order) {
            $topup->applyResult($order, $digiflazz->normalize($data));
        }

        return response()->json(['ok' => true]);
    }
}
