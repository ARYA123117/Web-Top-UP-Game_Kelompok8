@extends('layouts.admin')

@section('title', 'Pesanan')
@section('heading', 'Pesanan')

@section('content')
@php
    $filters = ['' => 'Semua', 'pending_payment' => 'Menunggu bayar', 'paid' => 'Dibayar', 'processing' => 'Diproses', 'success' => 'Berhasil', 'failed' => 'Gagal', 'needs_refund' => 'Perlu refund', 'refunded' => 'Direfund', 'expired' => 'Kedaluwarsa'];
@endphp

<form method="GET" class="glass flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
    <div class="flex gap-2 overflow-x-auto scroll-thin lg:flex-1">
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'q' => $q])) }}"
               class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-bold transition {{ (string) $status === (string) $key ? 'border-transparent bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:bg-white/10' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="flex gap-2">
        @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari invoice / ID / WhatsApp" class="input !py-2 lg:w-72">
        <button class="btn btn-ghost btn-sm"><x-icon name="search" class="h-4 w-4" /></button>
    </div>
</form>

<div class="glass mt-5 overflow-hidden">
    <div class="overflow-x-auto scroll-thin">
        <table class="w-full min-w-[46rem] text-left text-sm">
            <thead class="border-b border-white/[0.07] text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3 font-bold">Invoice</th>
                    <th class="px-5 py-3 font-bold">Pesanan</th>
                    <th class="px-5 py-3 font-bold">Akun</th>
                    <th class="px-5 py-3 text-right font-bold">Total</th>
                    <th class="px-5 py-3 font-bold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/[0.06]">
                @forelse ($orders as $order)
                    <tr class="transition hover:bg-white/[0.03]">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-bold text-violet-300 hover:text-violet-200">{{ $order->invoice_no }}</a>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $order->created_at->translatedFormat('d M, H:i') }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-white">{{ $order->game_name }}</p>
                            <p class="text-xs text-slate-400">{{ $order->product_name }}</p>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-300">{{ $order->account_id }}@if ($order->zone_id) <span class="text-slate-500">({{ $order->zone_id }})</span>@endif</td>
                        <td class="px-5 py-3.5 text-right font-bold text-white">@rp($order->total)</td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :order="$order" />
                            @if ($order->needs_refund) <span class="ml-1 text-xs font-bold text-rose-300">refund</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-14 text-center text-slate-500">Tidak ada pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">{{ $orders->links() }}</div>
@endsection
