@extends('layouts.admin')

@section('title', 'Keluhan '.$ticket->order->invoice_no)
@section('heading', 'Detail keluhan')

@section('actions')
    <a href="{{ route('admin.tickets.index') }}" class="btn btn-ghost btn-sm">&larr; Kembali</a>
@endsection

@section('content')
@php
    $order = $ticket->order;
    $defaultReply = $ticket->admin_reply ?: 'Halo, kami dari '.$site->name().'. Soal pesanan '.$order->invoice_no.' ('.$order->product_name.'): ';
@endphp

<div class="grid gap-6 xl:grid-cols-[1.3fr_1fr]">
    <div class="space-y-6">
        <div class="glass p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="font-display text-lg font-extrabold text-white">{{ $ticket->categoryLabel() }}</p>
                <span class="text-sm font-bold {{ $ticket->status === 'open' ? 'text-amber-300' : ($ticket->status === 'replied' ? 'text-sky-300' : 'text-emerald-300') }}">{{ $ticket->statusLabel() }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Dikirim {{ $ticket->created_at->translatedFormat('d M Y, H:i') }}</p>
            <p class="mt-4 whitespace-pre-line rounded-xl border border-white/10 bg-white/[0.04] p-4 text-sm leading-relaxed text-slate-200">{{ $ticket->message }}</p>
        </div>

        <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="glass p-6">
            @csrf
            <h2 class="font-display text-base font-bold text-white">Balas pelanggan</h2>
            <p class="mt-1 text-sm text-slate-400">Pelanggan tidak punya akun, jadi balasan dikirim lewat WhatsApp ke <span class="font-bold text-slate-200">{{ $order->contact_whatsapp }}</span>. Balasan yang disimpan juga tampil di halaman invoice pelanggan.</p>
            @error('admin_reply') <p class="mt-2 text-sm text-rose-300">{{ $message }}</p> @enderror
            <textarea id="reply" name="admin_reply" rows="4" maxlength="1000" class="input mt-3" required>{{ old('admin_reply', $defaultReply) }}</textarea>
            <div class="mt-4 flex flex-wrap justify-end gap-2.5">
                <button type="button" id="wa-send" class="btn btn-ghost"><x-icon name="chat" class="h-4 w-4" /> Kirim lewat WhatsApp</button>
                <button class="btn btn-neon">Simpan balasan</button>
            </div>
        </form>
    </div>

    <div class="space-y-6">
        <div class="glass p-6">
            <h2 class="font-display text-base font-bold text-white">Pesanan terkait</h2>
            <dl class="mt-3 divide-y divide-white/[0.07] text-sm">
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-400">Invoice</dt><dd><a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-violet-300">{{ $order->invoice_no }}</a></dd></div>
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-400">Item</dt><dd class="text-right text-white">{{ $order->game_name }} - {{ $order->product_name }}</dd></div>
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-400">ID akun</dt><dd class="font-mono text-white">{{ $order->account_id }}{{ $order->zone_id ? ' / '.$order->zone_id : '' }}</dd></div>
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-400">Total</dt><dd class="font-bold text-white">@rp($order->total)</dd></div>
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-400">Status</dt><dd><x-status-badge :order="$order" /></dd></div>
            </dl>
        </div>

        <div class="glass space-y-3 p-6">
            <h2 class="font-display text-base font-bold text-white">Tindakan</h2>
            @if (in_array($order->status, ['failed', 'paid', 'processing', 'success'], true))
                <form method="POST" action="{{ route('admin.orders.refunded', $order) }}" data-confirm="Pesanan dikeluarkan dari omzet dan keluhan ditandai selesai. Kembalikan juga dana di dashboard Midtrans." data-confirm-title="Refund pesanan ini?" data-confirm-ok="Ya, refund" data-confirm-tone="danger">
                    @csrf
                    <button class="btn btn-danger w-full">Refund ke pelanggan</button>
                </form>
                <p class="text-xs text-slate-500">Setelah direfund, omzet dan laba berkurang sebesar pesanan ini, dan keluhan otomatis selesai.</p>
            @elseif ($order->status === 'refunded')
                <p class="rounded-xl border border-emerald-400/30 bg-emerald-500/10 p-3 text-sm text-emerald-200">Pesanan ini sudah direfund.</p>
            @endif

            @if ($ticket->status !== 'resolved')
                <form method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}">
                    @csrf
                    <button class="btn btn-ghost w-full">Tandai keluhan selesai</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('wa-send').addEventListener('click', () => {
        const text = document.getElementById('reply').value.trim();
        window.open('https://wa.me/{{ $order->contact_whatsapp }}?text=' + encodeURIComponent(text), '_blank', 'noopener');
    });
</script>
@endpush
