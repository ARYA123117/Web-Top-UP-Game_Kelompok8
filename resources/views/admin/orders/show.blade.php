@extends('layouts.admin')

@section('title', 'Pesanan '.$order->invoice_no)
@section('heading', 'Detail pesanan')

@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-ghost btn-sm">&larr; Kembali</a>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1.3fr_1fr]">
    <div class="space-y-6">
        <div class="glass p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-mono text-lg font-extrabold text-white">{{ $order->invoice_no }}</p>
                    <p class="mt-1 text-xs text-slate-500">Dibuat {{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
                </div>
                <x-status-badge :order="$order" class="!text-sm" />
            </div>

            <dl class="mt-6 divide-y divide-white/[0.07] text-sm">
                @foreach ([
                    ['Game', $order->game_name],
                    ['Produk', $order->product_name.' ('.$order->sku.')'],
                    ['ID akun', $order->account_id.($order->zone_id ? ' / '.$order->zone_id : '')],
                    ['Nickname', $order->nickname ?: '—'],
                    ...($site->auto() ? [['Nomor tujuan ke supplier', $order->customer_no]] : []),
                    ['WhatsApp', $order->contact_whatsapp],
                    ['Email', $order->contact_email ?: '—'],
                    ['Metode bayar', $order->payment_type ?: '—'],
                ] as [$label, $value])
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-slate-400">{{ $label }}</dt>
                        <dd class="break-all text-right font-semibold text-white">{{ $value }}</dd>
                    </div>
                @endforeach
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Harga jual</dt><dd class="font-bold text-white">@rp($order->total)</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Harga modal</dt><dd class="font-semibold text-white">@rp($order->cost_price)</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Laba</dt><dd class="font-bold {{ $order->profit >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">@rp($order->profit)</dd></div>
            </dl>
        </div>

        <div class="glass p-6">
            <h2 class="font-display text-base font-bold text-white">{{ $site->auto() ? 'Supplier (Digiflazz)' : 'Waktu pesanan' }}</h2>
            <dl class="mt-4 divide-y divide-white/[0.07] text-sm">
                @foreach ([
                    ...($site->auto() ? [
                        ['Ref ID', $order->supplier_ref_id ?: '—'],
                        ['Percobaan', $order->supplier_attempts],
                        ['Status supplier', $order->supplier_status ?: '—'],
                        ['Kode respons (RC)', $order->supplier_rc ?: '—'],
                        ['Pesan', $order->supplier_message ?: '—'],
                        ['SN', $order->supplier_sn ?: '—'],
                    ] : []),
                    ['Dibayar', $order->paid_at?->translatedFormat('d M Y, H:i') ?: '—'],
                    ['Selesai', $order->completed_at?->translatedFormat('d M Y, H:i') ?: '—'],
                ] as [$label, $value])
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-slate-400">{{ $label }}</dt>
                        <dd class="break-all text-right font-semibold text-white">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>

    <div class="space-y-6">
        @php $orderTickets = $order->tickets; @endphp
        @if ($orderTickets->count())
            <div class="glass p-6">
                <h2 class="font-display text-base font-bold text-white">Keluhan pelanggan</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($orderTickets as $t)
                        <li>
                            <a href="{{ route('admin.tickets.show', $t) }}" class="flex items-center justify-between gap-3 rounded-xl border border-white/10 bg-white/[0.04] px-3 py-2.5 text-sm transition hover:bg-white/[0.08]">
                                <span class="min-w-0 truncate text-slate-200">{{ $t->categoryLabel() }} &middot; <span class="text-slate-400">{{ \Illuminate\Support\Str::limit($t->message, 40) }}</span></span>
                                <span class="shrink-0 text-xs font-bold {{ $t->status === 'open' ? 'text-amber-300' : ($t->status === 'replied' ? 'text-sky-300' : 'text-emerald-300') }}">{{ $t->statusLabel() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="glass p-6">
            <h2 class="font-display text-base font-bold text-white">Tindakan</h2>

            @if ($order->needs_refund)
                <p class="mt-3 rounded-xl border border-rose-400/30 bg-rose-500/10 p-3 text-sm text-rose-200">
                    Pesanan ini gagal setelah dibayar. Lakukan refund lewat dashboard Midtrans atau tawarkan coba kirim ulang.
                </p>
            @endif

            <div class="mt-4 space-y-3">
                @if (in_array(config('suki.mode'), ['manual', 'semi'], true))
                    <p class="rounded-xl border border-violet-400/25 bg-violet-500/10 p-3 text-sm text-violet-100">
                        {{ config('suki.mode') === 'semi'
                            ? 'Mode semi: pembayaran dikonfirmasi otomatis oleh Midtrans. Kirim item ke akun pelanggan secara manual, lalu tandai selesai.'
                            : 'Mode manual: konfirmasi pembayaran dari pelanggan lewat WhatsApp, kirim item ke akunnya, lalu ubah status di sini.' }}
                    </p>

                    @if (config('suki.mode') === 'manual' && in_array($order->status, ['pending_payment', 'expired'], true))
                        <form method="POST" action="{{ route('admin.orders.manual', ['order' => $order, 'action' => 'paid']) }}">
                            @csrf
                            <button class="btn btn-neon w-full">Tandai sudah dibayar</button>
                        </form>
                    @endif

                    @if (in_array($order->status, ['paid', 'processing'], true))
                        <form method="POST" action="{{ route('admin.orders.manual', ['order' => $order, 'action' => 'done']) }}" data-confirm="Pastikan item sudah dikirim ke akun pelanggan sebelum menandai selesai." data-confirm-title="Tandai selesai?" data-confirm-ok="Ya, tandai selesai" data-confirm-tone="ok">
                            @csrf
                            <button class="btn btn-neon w-full">Tandai selesai (item terkirim)</button>
                        </form>
                        <form method="POST" action="{{ route('admin.orders.manual', ['order' => $order, 'action' => 'fail']) }}" data-confirm="Pesanan akan masuk ke daftar Perlu refund." data-confirm-title="Tandai gagal?" data-confirm-ok="Ya, tandai gagal" data-confirm-tone="danger">
                            @csrf
                            <button class="btn btn-danger w-full">Tandai gagal (perlu refund)</button>
                        </form>
                    @endif

                    @if (config('suki.mode') === 'manual' ? in_array($order->status, ['pending_payment', 'paid', 'expired'], true) : $order->status === 'pending_payment')
                        <form method="POST" action="{{ route('admin.orders.manual', ['order' => $order, 'action' => 'cancel']) }}" data-confirm="Pesanan ini akan dibatalkan." data-confirm-title="Batalkan pesanan?" data-confirm-ok="Ya, batalkan" data-confirm-tone="danger">
                            @csrf
                            <button class="btn btn-danger w-full">Batalkan pesanan</button>
                        </form>
                    @endif
                @endif

                @unless (config('suki.mode') === 'manual')
                <form method="POST" action="{{ route('admin.orders.recheck', $order) }}">
                    @csrf
                    <button class="btn btn-ghost w-full"><x-icon name="refresh" class="h-4 w-4" /> Cek status terbaru</button>
                </form>

                @if (config('suki.mode') === 'auto' && in_array($order->status, ['failed', 'paid'], true))
                    <form method="POST" action="{{ route('admin.orders.retry', $order) }}" data-confirm="Pastikan ID tujuan sudah benar dan saldo supplier cukup." data-confirm-title="Kirim ulang ke supplier?" data-confirm-ok="Ya, kirim ulang" data-confirm-tone="warn">
                        @csrf
                        <button class="btn btn-neon w-full">Kirim ulang ke supplier</button>
                    </form>
                @endif

                @endunless

                @if (in_array($order->status, ['failed', 'paid', 'processing', 'success'], true))
                    <form method="POST" action="{{ route('admin.orders.refunded', $order) }}" data-confirm="Pesanan dikeluarkan dari omzet. Jangan lupa kembalikan dana di dashboard Midtrans." data-confirm-title="Refund pesanan ini?" data-confirm-ok="Ya, refund" data-confirm-tone="danger">
                        @csrf
                        <button class="btn btn-danger w-full">Refund ke pelanggan</button>
                    </form>
                    <p class="text-xs text-slate-500">Setelah direfund, pesanan tidak dihitung sebagai omzet/laba. Pengembalian dana di Midtrans dilakukan lewat dashboard Midtrans.</p>
                @endif

                <a href="https://wa.me/{{ $order->contact_whatsapp }}" target="_blank" rel="noopener" class="btn btn-ghost w-full">
                    <x-icon name="chat" class="h-4 w-4" /> Chat pelanggan
                </a>
                <a href="{{ route('invoice.show', $order->invoice_no) }}" target="_blank" class="btn btn-ghost w-full">Lihat halaman invoice</a>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="glass p-6">
            @csrf
            @method('PATCH')
            <label for="admin_note" class="font-display text-base font-bold text-white">Catatan admin</label>
            <textarea id="admin_note" name="admin_note" rows="5" class="input mt-3" placeholder="Catatan internal (tidak tampil ke pelanggan)">{{ old('admin_note', $order->admin_note) }}</textarea>
            <button class="btn btn-ghost btn-sm mt-3">Simpan catatan</button>
        </form>
    </div>
</div>
@endsection
