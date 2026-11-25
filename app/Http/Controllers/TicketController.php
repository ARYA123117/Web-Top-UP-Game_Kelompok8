<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    /** Pelanggan (tanpa login) mengirim keluhan dari halaman invoice. Kunci akses = nomor invoice. */
    public function store(string $invoice, Request $request)
    {
        $order = Order::query()->where('invoice_no', strtoupper($invoice))->firstOrFail();

        if (! $order->paid_at) {
            return back()->with('ticket_error', 'Keluhan hanya bisa dikirim untuk pesanan yang sudah dibayar.');
        }

        if ($order->tickets()->whereIn('status', [Ticket::OPEN, Ticket::REPLIED])->count() >= 3) {
            return back()->with('ticket_error', 'Masih ada beberapa keluhan yang belum selesai untuk pesanan ini. Tunggu balasan admin ya.');
        }

        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(Ticket::CATEGORIES))],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'category.required' => 'Pilih jenis masalahnya.',
            'message.required' => 'Ceritakan masalahnya.',
            'message.min' => 'Ceritakan masalahnya minimal 10 karakter.',
            'message.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $order->tickets()->create($data);

        return redirect()->to(route('invoice.show', $order->invoice_no).'#bantuan')
            ->with('ticket_ok', 'Keluhanmu sudah terkirim. Admin akan menghubungi lewat WhatsApp ke nomor yang kamu isi saat pembelian.');
    }
}
