<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\TopupService;
use Illuminate\Http\Request;
use Throwable;

class OrderController extends Controller
{
    public function index(Request $request, OrderService $sync)
    {
        $sync->syncPending();

        $status = $request->string('status')->toString();
        $q = trim($request->string('q')->toString());

        $orders = Order::query()
            ->when($status === 'needs_refund', fn ($query) => $query->where('needs_refund', true))
            ->when($status && $status !== 'needs_refund' && isset(Order::STATUSES[$status]), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('invoice_no', 'like', '%'.$q.'%')
                        ->orWhere('account_id', 'like', '%'.$q.'%')
                        ->orWhere('contact_whatsapp', 'like', '%'.$q.'%')
                        ->orWhere('supplier_ref_id', 'like', '%'.$q.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'status', 'q'));
    }

    public function show(Order $order, OrderService $sync)
    {
        if ($order->status === Order::PENDING && config('suki.mode') !== 'manual') {
            try {
                $sync->syncPayment($order);
                $order->refresh();
            } catch (Throwable $e) {
                report($e);
            }
        }

        return view('admin.orders.show', compact('order'));
    }

    public function retry(Order $order, TopupService $topup)
    {
        abort_unless(config('suki.mode') === 'auto', 404);

        if (! in_array($order->status, [Order::FAILED, Order::PAID], true)) {
            return back()->with('error', 'Hanya pesanan Gagal atau Dibayar yang bisa dikirim ulang.');
        }

        try {
            $topup->retry($order);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengirim ulang: '.$e->getMessage());
        }

        return back()->with('success', 'Pesanan dikirim ulang ke supplier. Muat ulang halaman untuk melihat hasilnya.');
    }

    public function recheck(Order $order, TopupService $topup, OrderService $orders)
    {
        try {
            if ($order->status === Order::PENDING) {
                if ($orders->syncPayment($order) && config('suki.mode') === 'auto') {
                    $topup->submit($order->id);
                }
            } else {
                $topup->recheck($order);
            }
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengecek status: '.$e->getMessage());
        }

        return back()->with('success', 'Status diperbarui. Balasan Midtrans: '.($orders->lastNote ?: '-'));
    }

    /**
     * Refund: uang dikembalikan ke pelanggan. Status jadi REFUNDED sehingga pesanan TIDAK lagi dihitung
     * sebagai omzet/laba di dashboard (omzet hanya menghitung pesanan dibayar/diproses/berhasil).
     * Pengembalian dana di sisi Midtrans dilakukan admin lewat dashboard Midtrans.
     */
    public function refunded(Request $request, Order $order)
    {
        if (! in_array($order->status, [Order::FAILED, Order::PAID, Order::PROCESSING, Order::SUCCESS], true)) {
            return back()->with('error', 'Hanya pesanan yang sudah dibayar yang bisa direfund.');
        }

        $order->update([
            'status' => Order::REFUNDED,
            'needs_refund' => false,
            'admin_note' => trim($order->admin_note."\nDirefund oleh admin pada ".now()->translatedFormat('d M Y H:i')),
        ]);

        // Keluhan terkait otomatis selesai
        $order->tickets()->whereIn('status', [\App\Models\Ticket::OPEN, \App\Models\Ticket::REPLIED])->update([
            'status' => \App\Models\Ticket::RESOLVED,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Pesanan direfund dan dikeluarkan dari omzet. Lakukan juga pengembalian dana di dashboard Midtrans.');
    }

    /** Mode manual: admin menandai pesanan dibayar / selesai / dibatalkan. */
    public function manual(Order $order, string $action)
    {
        abort_unless(in_array(config('suki.mode'), ['manual', 'semi'], true), 404);

        [$from, $attributes, $message] = match ($action) {
            'paid' => [
                [Order::PENDING, Order::EXPIRED],
                ['status' => Order::PAID, 'paid_at' => now(), 'payment_type' => $order->payment_type ?: 'manual'],
                'Pesanan ditandai sudah dibayar. Setelah item dikirim, tandai selesai.',
            ],
            'done' => [
                [Order::PAID, Order::PROCESSING],
                ['status' => Order::SUCCESS, 'completed_at' => now()],
                'Pesanan ditandai selesai. Pelanggan melihat statusnya di halaman invoice.',
            ],
            'cancel' => [
                [Order::PENDING, Order::PAID, Order::EXPIRED],
                ['status' => Order::CANCELLED, 'completed_at' => now()],
                'Pesanan dibatalkan.',
            ],
            // Item tidak bisa dikirim: masuk daftar "Perlu refund" (refund dilakukan di dashboard Midtrans / manual).
            'fail' => [
                [Order::PAID, Order::PROCESSING],
                ['status' => Order::FAILED, 'needs_refund' => true, 'completed_at' => now()],
                'Pesanan ditandai gagal dan masuk daftar Perlu refund.',
            ],
            default => abort(404),
        };

        if (config('suki.mode') === 'semi') {
            if ($action === 'paid') {
                return back()->with('error', 'Di mode semi, pembayaran dikonfirmasi otomatis oleh Midtrans.');
            }

            if ($action === 'cancel' && $order->status !== Order::PENDING) {
                return back()->with('error', 'Pesanan yang sudah dibayar tidak dibatalkan. Pakai "Tandai gagal" agar masuk daftar refund.');
            }
        }

        if (! in_array($order->status, $from, true)) {
            return back()->with('error', 'Status pesanan saat ini tidak bisa diubah dengan tindakan itu.');
        }

        $order->update($attributes);

        return back()->with('success', $message);
    }

    public function note(Request $request, Order $order)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:2000']]);
        $order->update(['admin_note' => $data['admin_note']]);

        return back()->with('success', 'Catatan disimpan.');
    }
}
