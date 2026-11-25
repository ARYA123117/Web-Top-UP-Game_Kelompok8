<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DigiflazzService;
use Illuminate\Support\Facades\DB;
use Throwable;

class DashboardController extends Controller
{
    public function index(\App\Services\OrderService $sync)
    {
        $sync->syncPending();

        // Pendapatan = semua pesanan yang sudah DIBAYAR (dibayar / diproses / selesai), dihitung per tanggal bayar.
        $success = fn () => Order::query()->whereIn('status', [Order::PAID, Order::PROCESSING, Order::SUCCESS]);

        $stats = [
            'revenue_today' => (int) $success()->whereDate('paid_at', today())->sum('total'),
            'profit_today' => (int) $success()->whereDate('paid_at', today())->sum(DB::raw('total - cost_price')),
            'orders_today' => Order::query()->whereDate('created_at', today())->count(),
            'revenue_month' => (int) $success()->whereYear('paid_at', now()->year)->whereMonth('paid_at', now()->month)->sum('total'),
            'profit_month' => (int) $success()->whereYear('paid_at', now()->year)->whereMonth('paid_at', now()->month)->sum(DB::raw('total - cost_price')),
            'refund_month' => (int) Order::query()->where('status', Order::REFUNDED)->whereYear('updated_at', now()->year)->whereMonth('updated_at', now()->month)->sum('total'),
            'refund_month_count' => Order::query()->where('status', Order::REFUNDED)->whereYear('updated_at', now()->year)->whereMonth('updated_at', now()->month)->count(),
            'success_month' => $success()->whereYear('paid_at', now()->year)->whereMonth('paid_at', now()->month)->count(),
        ];

        $attention = [
            'processing' => Order::query()->where('status', Order::PROCESSING)->count(),
            'paid_stuck' => Order::query()->where('status', Order::PAID)->count(),
            'needs_refund' => Order::query()->where('needs_refund', true)->count(),
            'pending_payment' => Order::query()->where('status', Order::PENDING)->count(),
            'tickets' => \App\Models\Ticket::query()->where('status', 'open')->count(),
        ];

        // Omzet 7 hari terakhir (pesanan berhasil)
        $days = collect(range(6, 0))->map(function (int $ago) use ($success) {
            $date = today()->subDays($ago);

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->translatedFormat('d M'),
                'total' => (int) $success()->whereDate('paid_at', $date)->sum('total'),
            ];
        });

        $recent = Order::query()->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'attention', 'days', 'recent'));
    }

    /** Saldo deposit Digiflazz, dimuat lewat AJAX supaya dashboard tetap cepat. */
    public function balance(DigiflazzService $digiflazz)
    {
        try {
            return response()->json(['balance' => $digiflazz->balance()]);
        } catch (Throwable $e) {
            return response()->json(['balance' => null, 'error' => $e->getMessage()]);
        }
    }
}
