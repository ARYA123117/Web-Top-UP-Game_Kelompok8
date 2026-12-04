@extends('layouts.admin')

@section('title', 'Produk')
@section('heading', 'Produk')

@section('actions')
    @if ($site->auto())
    <form method="POST" action="{{ route('admin.products.sync') }}" onsubmit="this.querySelector('button').disabled = true; this.querySelector('span').textContent = 'Menyinkronkan…';">
        @csrf
        <button class="btn btn-neon btn-sm"><x-icon name="refresh" class="h-4 w-4" /> <span>Sinkron Digiflazz</span></button>
    </form>
    @endif
@endsection

@section('content')
<div class="flex gap-2 overflow-x-auto pb-1 scroll-thin">
    @foreach ($games as $game)
        <a href="{{ route('admin.products.index', ['game' => $game->id]) }}"
           class="shrink-0 rounded-full border px-4 py-2 text-sm font-bold transition {{ (int) $gameId === $game->id ? 'border-transparent bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:bg-white/10' }}">
            {{ $game->name }}
        </a>
    @endforeach
</div>

<p class="mt-4 text-sm text-slate-400">
    @if ($site->auto())
        Harga jual otomatis dihitung dari harga modal + margin.
        Jika kamu mengubah harga jual manual, harga itu <span class="font-bold text-slate-200">dikunci</span> dan tidak ditimpa saat sinkron.
    @else
        Atur nominal, harga jual, dan status aktif tiap produk. Produk baru bisa ditambahkan lewat form di bawah.
    @endif
</p>

@if ($gameId)
    <form method="POST" action="{{ route('admin.products.store') }}" class="glass mt-5 p-5">
        @csrf
        <input type="hidden" name="game_id" value="{{ $gameId }}">
        <h2 class="font-display text-base font-bold text-white">Tambah produk manual</h2>
        <p class="mt-1 text-xs text-slate-400">Isi sendiri nama nominal dan harga jualnya.</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_auto] lg:items-end">
            <div>
                <label for="np-name" class="label">NAMA PRODUK</label>
                <input id="np-name" name="name" value="{{ old('name') }}" class="input" placeholder="86 Diamonds" required maxlength="80">
            </div>
            <div>
                <label for="np-price" class="label">HARGA JUAL (RP)</label>
                <input id="np-price" name="price" type="number" min="1" value="{{ old('price') }}" class="input" placeholder="21000" required>
            </div>
            <div>
                <label for="np-cost" class="label">HARGA MODAL <span class="font-medium normal-case text-slate-500">(ops.)</span></label>
                <input id="np-cost" name="cost_price" type="number" min="0" value="{{ old('cost_price') }}" class="input" placeholder="0">
            </div>
            <div>
                <label for="np-sku" class="label">KODE SKU <span class="font-medium normal-case text-slate-500">(ops.)</span></label>
                <input id="np-sku" name="sku" value="{{ old('sku') }}" class="input font-mono" placeholder="otomatis">
            </div>
            <button class="btn btn-neon">Tambah</button>
        </div>
    </form>
@endif

@php $cols = $site->auto() ? 'lg:grid-cols-[1.6fr_0.8fr_1fr_0.6fr_0.6fr_11rem]' : 'lg:grid-cols-[1.6fr_0.8fr_1fr_0.6fr_11rem]'; @endphp
<div class="glass mt-5 overflow-hidden">
    <div class="hidden gap-4 {{ $cols }} gap-4 border-b border-white/[0.07] px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-500 lg:grid">
        <span>Produk</span><span>Modal</span><span>Harga jual</span><span>Aktif</span>@if ($site->auto())<span>Kunci</span>@endif<span></span>
    </div>

    @forelse ($products as $product)
        <form method="POST" action="{{ route('admin.products.update', $product) }}"
              class="grid items-center gap-3 border-b border-white/[0.06] px-5 py-4 last:border-b-0 {{ $cols }} lg:gap-4 {{ $product->supplier_available ? '' : 'opacity-60' }}">
            @csrf
            @method('PATCH')

            <div class="min-w-0">
                <p class="truncate font-semibold text-white">{{ $product->name }}</p>
                <p class="truncate font-mono text-xs text-slate-500">{{ $product->sku }}
                    @if ($site->auto() && ! $product->supplier_available) <span class="font-sans font-bold text-rose-300">· tidak tersedia di supplier</span> @endif
                </p>
            </div>

            <div class="text-sm text-slate-300"><span class="text-xs text-slate-500 lg:hidden">Modal: </span>@rp($product->cost_price)</div>

            <div>
                <input type="number" name="price" min="1" value="{{ $product->price }}" aria-label="Harga jual {{ $product->name }}"
                       class="input !py-2 {{ $product->price < $product->cost_price ? '!border-rose-400' : '' }}">
                <p class="mt-1 text-xs {{ $product->profit >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">Laba @rp($product->profit)</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-violet-500" @checked($product->is_active)>
                <span class="lg:hidden">Aktif</span>
            </label>

            @if ($site->auto())
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input type="checkbox" name="price_locked" value="1" class="h-4 w-4 accent-violet-500" @checked($product->price_locked)>
                <span class="lg:hidden">Kunci harga</span>
            </label>
            @endif

            <div class="flex gap-2">
                <button class="btn btn-ghost btn-sm">Simpan</button>
                <button type="submit" form="delete-{{ $product->id }}" class="btn btn-danger btn-sm" aria-label="Hapus {{ $product->name }}">Hapus</button>
            </div>
        </form>
    @empty
        <div class="px-5 py-16 text-center text-sm text-slate-500">
            @if ($site->auto())
                Belum ada produk untuk game ini. Pastikan "Brand di Digiflazz" sudah diisi pada game, lalu klik <span class="font-bold text-slate-300">Sinkron Digiflazz</span>.
            @else
                Belum ada produk untuk game ini. Tambahkan lewat form "Tambah produk manual" di atas.
            @endif
        </div>
    @endforelse
</div>

{{-- Form hapus dipisah dari form simpan (tidak boleh bersarang); tombol Hapus terhubung lewat atribut form="" --}}
@foreach ($products as $product)
    <form id="delete-{{ $product->id }}" method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Produk yang sudah pernah dipesan tidak dihapus, hanya dinonaktifkan." data-confirm-title="Hapus produk ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="danger" class="hidden">
        @csrf
        @method('DELETE')
    </form>
@endforeach
@endsection
