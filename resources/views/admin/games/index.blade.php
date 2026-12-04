@extends('layouts.admin')

@section('title', 'Game')
@section('heading', 'Game')

@section('actions')
    @if ($site->auto())
        <a href="{{ route('admin.games.import') }}" class="btn btn-ghost btn-sm">Impor dari Digiflazz</a>
    @endif
    <a href="{{ route('admin.games.create') }}" class="btn btn-neon btn-sm">+ Tambah game</a>
@endsection

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse ($games as $game)
        <div class="glass overflow-hidden {{ $game->is_active ? '' : 'opacity-60' }}">
            <div class="relative flex h-24 items-end p-4" style="background: linear-gradient(135deg, {{ $game->color_from }}, {{ $game->color_to }});">
                <span class="cover-art absolute inset-0"></span>
                @if ($game->image_url)
                    <img src="{{ $game->image_url }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                    <span class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></span>
                @else
                    <span class="absolute -right-2 -top-4 select-none font-display text-7xl font-extrabold leading-none text-white/20">{{ $game->initials() }}</span>
                @endif
                <div class="relative">
                    <p class="font-display text-lg font-extrabold text-white">{{ $game->name }}</p>
                    <p class="text-xs text-white/70">{{ $game->publisher ?: '—' }}</p>
                </div>
            </div>

            <div class="p-4">
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    <span class="rounded-full px-2.5 py-1 ring-1 ring-inset {{ $game->is_active ? 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/30' : 'bg-slate-400/10 text-slate-400 ring-slate-400/30' }}">
                        {{ $game->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    @if ($game->is_popular) <span class="rounded-full bg-amber-400/10 px-2.5 py-1 text-amber-300 ring-1 ring-inset ring-amber-400/30">Populer</span> @endif
                    <span class="rounded-full bg-white/5 px-2.5 py-1 text-slate-300 ring-1 ring-inset ring-white/10">{{ $game->products_count }} produk</span>
                </div>

                <dl class="mt-4 space-y-1.5 text-xs text-slate-400">
                    @if ($site->auto())
                        <div class="flex justify-between gap-3"><dt>Brand supplier</dt><dd class="truncate font-mono text-slate-200">{{ $game->supplier_brand ?: '—' }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt>Format nomor tujuan</dt><dd class="font-mono text-slate-200">{{ $game->customer_no_format }}</dd></div>
                </dl>

                <div class="mt-4 flex gap-2">
                    <a href="{{ route('admin.games.edit', $game) }}" class="btn btn-ghost btn-sm flex-1">Edit</a>
                    <a href="{{ route('admin.products.index', ['game' => $game->id]) }}" class="btn btn-ghost btn-sm flex-1">Produk</a>
                    <form method="POST" action="{{ route('admin.games.toggle', $game) }}" class="flex-1">
                        @csrf
                        <button class="btn btn-sm w-full {{ $game->is_active ? 'btn-ghost' : 'btn-neon' }}">{{ $game->is_active ? 'Sembunyikan' : 'Aktifkan' }}</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('admin.games.destroy', $game) }}" class="mt-2"
                      data-confirm="{{ $game->name }} beserta {{ $game->products_count }} produknya akan dihapus permanen. Kalau game ini sudah punya riwayat pesanan, ia hanya akan disembunyikan." data-confirm-title="Hapus game {{ $game->name }}?" data-confirm-ok="Ya, hapus game" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger btn-sm w-full">Hapus game</button>
                </form>
            </div>
        </div>
    @empty
        <div class="glass col-span-full p-14 text-center text-slate-500">Belum ada game.</div>
    @endforelse
</div>
@endsection
