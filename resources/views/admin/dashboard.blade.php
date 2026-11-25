@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
@php $max = max(1, $days->max('total')); @endphp

{{-- Perlu perhatian --}}
@if ($attention['tickets'] || $attention['needs_refund'] || $attention['paid_stuck'] || $attention['processing'])
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @if ($attention['tickets'])
            <a href="{{ route('admin.tickets.index') }}" class="flex items-center gap-3 rounded-2xl border border-amber-400/30 bg-amber-500/10 p-4 transition hover:bg-amber-500/15">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500/20 text-amber-300"><x-icon name="chat" class="h-5 w-5" /></span>
                <span><span class="block text-xl font-extrabold text-white">{{ $attention['tickets'] }}</span><span class="text-sm text-amber-200">Keluhan baru</span></span>
            </a>
        @endif
        @if ($attention['needs_refund'])
            <a href="{{ route('admin.orders.index', ['status' => 'needs_refund']) }}" class="flex items-center gap-3 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4 transition hover:bg-rose-500/15">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-500/20 text-rose-300"><x-icon name="wallet" class="h-5 w-5" /></span>
                <span><span class="block text-xl font-extrabold text-white">{{ $attention['needs_refund'] }}</span><span class="text-sm text-rose-200">Perlu refund</span></span>
            </a>
        @endif
        @if ($attention['paid_stuck'])
            <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}" class="flex items-center gap-3 rounded-2xl border border-sky-400/30 bg-sky-500/10 p-4 transition hover:bg-sky-500/15">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500/20 text-sky-300"><x-icon name="clock" class="h-5 w-5" /></span>
                <span><span class="block text-xl font-extrabold text-white">{{ $attention['paid_stuck'] }}</span><span class="text-sm text-sky-200">Dibayar, belum terkirim</span></span>
            </a>
        @endif
        @if ($attention['processing'])
            <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="flex items-center gap-3 rounded-2xl border border-violet-400/30 bg-violet-500/10 p-4 transition hover:bg-violet-500/15">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/20 text-violet-300"><x-icon name="refresh" class="h-5 w-5" /></span>
                <span><span class="block text-xl font-extrabold text-white">{{ $attention['processing'] }}</span><span class="text-sm text-violet-200">Sedang diproses supplier</span></span>
            </a>
        @endif
    </div>
@endif

{{-- Statistik --}}
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="glass p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Omzet hari ini</p>
        <p class="mt-2 font-display text-2xl font-extrabold text-white">@rp($stats['revenue_today'])</p>
        <p class="mt-1 text-xs text-emerald-300">Laba @rp($stats['profit_today'])</p>
    </div>
    <div class="glass p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pesanan hari ini</p>
        <p class="mt-2 font-display text-2xl font-extrabold text-white">{{ $stats['orders_today'] }}</p>
        <p class="mt-1 text-xs text-slate-400">{{ $attention['pending_payment'] }} menunggu pembayaran</p>
    </div>
    <div class="glass p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Omzet bulan ini</p>
        <p class="mt-2 font-display text-2xl font-extrabold text-white">@rp($stats['revenue_month'])</p>
        <p class="mt-1 text-xs text-emerald-300">Laba @rp($stats['profit_month']) &middot; {{ $stats['success_month'] }} transaksi</p>
    </div>
    @unless ($site->auto())
    <div class="glass p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Direfund bulan ini</p>
        <p class="mt-2 font-display text-2xl font-extrabold text-white">@rp($stats['refund_month'])</p>
        <p class="mt-1 text-xs text-rose-300">{{ $stats['refund_month_count'] }} pesanan &middot; tidak dihitung di omzet</p>
    </div>
    @else
    <div class="glass p-5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Saldo Digiflazz</p>
            <button type="button" id="balance-refresh" class="text-slate-400 hover:text-white" aria-label="Muat ulang saldo"><x-icon name="refresh" class="h-4 w-4" /></button>
        </div>
        <p id="balance-value" class="mt-2 font-display text-2xl font-extrabold text-white">…</p>
        <p id="balance-note" class="mt-1 text-xs text-slate-400">Saldo deposit supplier</p>
    </div>
    @endunless
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1.4fr]">
    {{-- Grafik 7 hari --}}
    <div class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Omzet 7 hari terakhir</h2>
        <div class="mt-6 flex h-44 items-end gap-3">
            @foreach ($days as $day)
                <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2" title="{{ $day['date'] }}: Rp {{ number_format($day['total'], 0, ',', '.') }}">
                    <div class="w-full rounded-t-lg bg-gradient-to-t from-violet-600 to-fuchsia-400 opacity-90 transition group-hover:opacity-100"
                         style="height: {{ max(3, round($day['total'] / $max * 100)) }}%"></div>
                    <span class="text-[0.7rem] font-semibold text-slate-400">{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Pesanan terbaru --}}
    <div class="glass p-6">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-base font-bold text-white">Pesanan terbaru</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-sm font-bold text-violet-300 hover:text-violet-200">Lihat semua</a>
        </div>

        <div class="mt-4 divide-y divide-white/[0.07]">
            @forelse ($recent as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 py-3 transition hover:bg-white/[0.03]">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-white">{{ $order->game_name }} <span class="font-medium text-slate-400">· {{ $order->product_name }}</span></p>
                        <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $order->invoice_no }} · {{ $order->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <span class="text-sm font-bold text-white">@rp($order->total)</span>
                        <x-status-badge :order="$order" />
                    </div>
                </a>
            @empty
                <p class="py-10 text-center text-sm text-slate-500">Belum ada pesanan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@if ($site->auto())
@push('scripts')
<script>
    (() => {
        const value = document.getElementById('balance-value');
        const note = document.getElementById('balance-note');
        const load = async () => {
            value.textContent = '…';
            try {
                const res = await fetch(@json(route('admin.balance')), { headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (data.balance === null || data.balance === undefined) {
                    value.textContent = '—';
                    note.textContent = data.error || 'Tidak dapat mengambil saldo';
                } else {
                    value.textContent = 'Rp ' + Number(data.balance).toLocaleString('id-ID');
                    note.textContent = 'Saldo deposit supplier';
                }
            } catch (e) {
                value.textContent = '—';
                note.textContent = 'Gagal memuat saldo';
            }
        };
        document.getElementById('balance-refresh').addEventListener('click', load);
        load();
    })();
</script>
@endpush
@endif
