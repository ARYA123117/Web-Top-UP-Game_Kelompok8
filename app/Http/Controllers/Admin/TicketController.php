<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status', 'open');

        $tickets = Ticket::query()
            ->with('order')
            ->when($filter === 'open', fn ($q) => $q->where('status', Ticket::OPEN))
            ->when($filter === 'replied', fn ($q) => $q->where('status', Ticket::REPLIED))
            ->when($filter === 'resolved', fn ($q) => $q->where('status', Ticket::RESOLVED))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'filter' => $filter,
            'counts' => [
                'open' => Ticket::query()->where('status', Ticket::OPEN)->count(),
                'replied' => Ticket::query()->where('status', Ticket::REPLIED)->count(),
                'resolved' => Ticket::query()->where('status', Ticket::RESOLVED)->count(),
            ],
        ]);
    }

    public function show(Ticket $ticket)
    {
        return view('admin.tickets.show', ['ticket' => $ticket->load('order.game')]);
    }

    /** Simpan balasan (tampil juga di halaman invoice pelanggan). Balasan ke WhatsApp dikirim lewat tombol di halaman. */
    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['admin_reply' => ['required', 'string', 'max:1000']], [
            'admin_reply.required' => 'Tulis balasan dulu.',
        ]);

        $ticket->update([
            'admin_reply' => $data['admin_reply'],
            'status' => $ticket->status === Ticket::RESOLVED ? Ticket::RESOLVED : Ticket::REPLIED,
            'replied_at' => now(),
        ]);

        return back()->with('success', 'Balasan disimpan dan tampil di halaman invoice pelanggan.');
    }

    public function resolve(Ticket $ticket)
    {
        $ticket->update(['status' => Ticket::RESOLVED, 'resolved_at' => now()]);

        return back()->with('success', 'Keluhan ditandai selesai.');
    }
}
