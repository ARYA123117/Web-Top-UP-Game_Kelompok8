@extends('layouts.admin')

@php $editing = $game->exists; @endphp

@section('title', $editing ? 'Edit '.$game->name : 'Tambah game')
@section('heading', $editing ? 'Edit game' : 'Tambah game')

@section('actions')
    <a href="{{ route('admin.games.index') }}" class="btn btn-ghost btn-sm">&larr; Kembali</a>
@endsection

@section('content')
<form method="POST" action="{{ $editing ? route('admin.games.update', $game) : route('admin.games.store') }}" class="mx-auto max-w-3xl space-y-6" enctype="multipart/form-data">
    @csrf
    @if ($editing) @method('PUT') @endif

    {{-- Info dasar --}}
    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Info dasar</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="label">NAMA GAME</label>
                <input id="name" name="name" value="{{ old('name', $game->name) }}" class="input" required>
            </div>
            <div>
                <label for="slug" class="label">SLUG (URL) <span class="font-medium normal-case text-slate-500">— kosongkan = otomatis</span></label>
                <input id="slug" name="slug" value="{{ old('slug', $game->slug) }}" class="input font-mono" placeholder="mobile-legends">
            </div>
            <div>
                <label for="publisher" class="label">PUBLISHER</label>
                <input id="publisher" name="publisher" value="{{ old('publisher', $game->publisher) }}" class="input">
            </div>
            <div>
                <label for="category" class="label">KATEGORI</label>
                <select id="category" name="category" class="input">
                    @foreach (['mobile' => 'Mobile', 'pc' => 'PC', 'voucher' => 'Voucher'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $game->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="description" class="label">DESKRIPSI <span class="font-medium normal-case text-slate-500">(opsional)</span></label>
                <textarea id="description" name="description" rows="2" class="input">{{ old('description', $game->description) }}</textarea>
            </div>
        </div>
    </section>

    {{-- Tampilan --}}
    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Tampilan kartu</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="relative aspect-[4/5] w-32 shrink-0 overflow-hidden rounded-xl border border-white/10" style="background: linear-gradient(145deg, {{ old('color_from', $game->color_from) }}, {{ old('color_to', $game->color_to) }});">
                        <span class="cover-art absolute inset-0"></span>
                        @if ($game->image_url)
                            <img src="{{ $game->image_url }}" alt="Gambar {{ $game->name }}" class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <span class="absolute inset-0 flex items-center justify-center font-display text-4xl font-extrabold text-white/40">{{ $game->exists ? $game->initials() : '?' }}</span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-3">
                        <div>
                            <label for="image" class="label">UNGGAH GAMBAR</label>
                            <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp"
                                   class="input !p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-violet-600 file:px-3 file:py-1.5 file:text-sm file:font-bold file:text-white">
                            <p class="mt-1.5 text-xs text-slate-500">JPG/PNG/WebP, maks. 3 MB. Paling pas rasio <span class="font-bold text-slate-300">4:5 (potret)</span>, mis. 800×1000 px. Pakai gambar resmi dari press kit publisher atau karya yang kamu punya hak pakainya.</p>
                        </div>

                        <div>
                            <label for="image_url" class="label">ATAU URL GAMBAR <span class="font-medium normal-case text-slate-500">(opsional)</span></label>
                            <input id="image_url" name="image_url" value="{{ old('image_url', $game->image_url) }}" class="input" placeholder="https://…">
                        </div>

                        @if ($game->image_url)
                            <label class="flex items-center gap-2 text-sm text-slate-300">
                                <input type="checkbox" name="remove_image" value="1" class="h-4 w-4 accent-violet-500"> Hapus gambar (kembali ke tampilan gradien)
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <label for="color_from" class="label">WARNA AWAL GRADIEN</label>
                <input id="color_from" name="color_from" type="color" value="{{ old('color_from', $game->color_from) }}" class="input !h-12 !p-1.5">
            </div>
            <div>
                <label for="color_to" class="label">WARNA AKHIR GRADIEN</label>
                <input id="color_to" name="color_to" type="color" value="{{ old('color_to', $game->color_to) }}" class="input !h-12 !p-1.5">
            </div>
        </div>
    </section>

    {{-- Form akun --}}
    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">{{ $site->auto() ? 'Form akun & supplier' : 'Form akun pembeli' }}</h2>
        <p class="mt-1 text-sm text-slate-400">{{ $site->auto() ? 'Pastikan format nomor tujuan sesuai dokumentasi produk di Digiflazz.' : 'Kolom yang harus diisi pembeli saat memesan, dan kode untuk Cek ID.' }}</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="id_label" class="label">LABEL ID</label>
                <input id="id_label" name="id_label" value="{{ old('id_label', $game->id_label) }}" class="input" placeholder="User ID" required>
            </div>
            <div>
                <label for="zone_label" class="label">LABEL ZONE/SERVER <span class="font-medium normal-case text-slate-500">— kosong = tidak dipakai</span></label>
                <input id="zone_label" name="zone_label" value="{{ old('zone_label', $game->zone_label) }}" class="input" placeholder="Zone ID">
            </div>
            <div class="sm:col-span-2">
                <label for="zone_options_text" class="label">PILIHAN SERVER <span class="font-medium normal-case text-slate-500">— opsional (dropdown), satu per baris: nilai|Label</span></label>
                <textarea id="zone_options_text" name="zone_options_text" rows="3" class="input font-mono text-sm" placeholder="os_asia|Asia&#10;os_usa|America">{{ old('zone_options_text', $game->zoneOptionsText()) }}</textarea>
            </div>
            <div>
                <label for="customer_no_format" class="label">FORMAT NOMOR TUJUAN</label>
                <input id="customer_no_format" name="customer_no_format" value="{{ old('customer_no_format', $game->customer_no_format) }}" class="input font-mono" placeholder="{id}{zone}" required>
                <p class="mt-1.5 text-xs text-slate-500">Gunakan <code>{id}</code> dan <code>{zone}</code>. Contoh: <code>{id}{zone}</code></p>
            </div>
            @if ($site->auto())
            <div>
                <label for="supplier_brand" class="label">BRAND DI DIGIFLAZZ</label>
                <input id="supplier_brand" name="supplier_brand" value="{{ old('supplier_brand', $game->supplier_brand) }}" class="input font-mono" placeholder="MOBILE LEGENDS">
                <p class="mt-1.5 text-xs text-slate-500">Dipakai untuk sinkron produk. Harus sama dengan kolom brand di daftar harga.</p>
            </div>
            @endif
            <div>
                <label for="nick_code" class="label">KODE CEK NICKNAME</label>
                <input id="nick_code" name="nick_code" value="{{ old('nick_code', $game->nick_code) }}" class="input font-mono" placeholder="ml">
                <p class="mt-1.5 text-xs text-slate-500">Provider isan: <span class="font-mono">ml ff aov cod gi hi hsr zzz valo pb mcgg sm ld pgr sus la</span>. KokinPay: lihat halaman "Kode Game" mereka. Kosong = tombol Cek ID tidak muncul.</p>
            </div>
            <div class="sm:col-span-2">
                <label for="instruction" class="label">PETUNJUK MENEMUKAN ID <span class="font-medium normal-case text-slate-500">(opsional)</span></label>
                <textarea id="instruction" name="instruction" rows="2" class="input">{{ old('instruction', $game->instruction) }}</textarea>
            </div>
        </div>
    </section>

    {{-- Status --}}
    <section class="glass p-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <label class="flex items-center gap-3 text-sm font-semibold text-slate-200">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-violet-500" @checked(old('is_active', $game->is_active))> Tampilkan di toko
            </label>
            <label class="flex items-center gap-3 text-sm font-semibold text-slate-200">
                <input type="checkbox" name="is_popular" value="1" class="h-4 w-4 accent-violet-500" @checked(old('is_popular', $game->is_popular))> Tandai populer
            </label>
            <div>
                <label for="sort_order" class="label">URUTAN</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $game->sort_order ?? 0) }}" class="input !py-2">
            </div>
        </div>
    </section>

    <div class="flex justify-end gap-3">
        <a href="{{ route('admin.games.index') }}" class="btn btn-ghost">Batal</a>
        <button class="btn btn-neon">{{ $editing ? 'Simpan perubahan' : 'Tambah game' }}</button>
    </div>
</form>
@endsection
