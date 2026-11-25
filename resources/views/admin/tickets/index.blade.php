@extends('layouts.admin')

@section('title', 'Keluhan')
@section('heading', 'Keluhan pelanggan')

@section('content')
@php
    $tabs = ['open' => 'Baru', 'replied' => 'Sudah dibalas', 'resolved' => 'Selesai', 'all' => 'Semua'];
@endphp

<div class="glass flex gap-2 overflow-x-auto p-4 scroll-thin">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.tickets.index', ['status' => $key]) }}"
           class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-bold transition {{ $filter === $key ? 'border-transparent bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:bg-white/10' }}">
            {{ $label }}@if (isset($counts[$key])) <span class="ml-1 opacity-70">{{ $counts[$key] }}</span>@endif
        </a>
    @endforeach
</div>

<div class="mt-5 space-y-3">
    @forelse ($tickets as $t)
        <a href="{{ route('admin.tickets.show', $t) }}" class="glass block p-5 transition hover:bg-white/[0.06]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-white">{{ $t->categoryLabel() }}
                    <span class="ml-2 font-mono text-xs font-bold text-violet-300">{{ $t->order->invoice_no }}</span>
                </p>
                <span class="text-xs font-bold {{ $t->status === 'open' ? 'text-amber-300' : ($t->status === 'replied' ? 'text-sky-300' : 'text-emerald-300') }}">{{ $t->statusLabel() }}</span>
            </div>
            <p class="mt-2 line-clamp-2 text-sm text-slate-300">{{ $t->message }}</p>
            <p class="mt-2 text-xs text-slate-500">{{ $t->order->game_name }} &middot; {{ $t->order->contact_whatsapp }} &middot; {{ $t->created_at->diffForHumans() }}</p>
        </a>
    @empty
        <p class="glass p-10 text-center text-slate-500">Tidak ada keluhan di sini.</p>
    @endforelse
</div>

<div class="mt-5">{{ $tickets->links() }}</div>
@endsection
