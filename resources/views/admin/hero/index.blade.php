@extends('layouts.admin')

@section('title', 'Slide hero')
@section('heading', 'Slide hero beranda')

@section('content')
<p class="text-sm text-slate-400">
    Banner yang berganti-ganti di kartu besar beranda. Unggah gambar <span class="font-bold text-slate-200">landscape 16:9 (mis. 1280×720 px)</span>,
    JPG/PNG/WebP maks. 4 MB. Tanpa gambar, slide tampil sebagai banner gradien dengan teksnya. Pakai gambar yang kamu punya hak pakainya.
</p>

<form method="POST" action="{{ route('admin.hero.interval') }}" class="glass mt-5 flex flex-wrap items-end gap-3 p-5">
    @csrf @method('PUT')
    <div>
        <label for="hero_interval" class="label">GANTI SLIDE SETIAP (DETIK)</label>
        <input id="hero_interval" name="hero_interval" type="number" min="2" max="15" value="{{ old('hero_interval', $interval) }}" class="input !w-40" required>
    </div>
    <button class="btn btn-ghost">Simpan</button>
</form>

{{-- Tambah slide --}}
<form method="POST" action="{{ route('admin.hero.store') }}" enctype="multipart/form-data" class="glass mt-5 p-5">
    @csrf
    <h2 class="font-display text-base font-bold text-white">Tambah slide</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        <div><label class="label">JUDUL</label><input name="title" class="input" maxlength="60" placeholder="Promo Diamond"></div>
        <div><label class="label">TEKS KECIL</label><input name="subtitle" class="input" maxlength="120" placeholder="Diskon spesial akhir pekan"></div>
        <div class="sm:col-span-2">
            <label class="label">GAMBAR</label>
            <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="input !p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-violet-600 file:px-3 file:py-1.5 file:text-sm file:font-bold file:text-white">
        </div>
        <div><label class="label">WARNA AWAL</label><input name="color_from" type="color" value="#7c3aed" class="input !h-12 !p-1.5"></div>
        <div><label class="label">WARNA AKHIR</label><input name="color_to" type="color" value="#ec4899" class="input !h-12 !p-1.5"></div>
        <div><label class="label">URUTAN</label><input name="sort_order" type="number" min="0" value="{{ ($slides->max('sort_order') ?? 0) + 1 }}" class="input"></div>
        <label class="flex items-center gap-3 self-end pb-3 text-sm font-semibold text-slate-200"><input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 accent-violet-500"> Aktif</label>
    </div>
    <div class="mt-4 flex justify-end"><button class="btn btn-neon">Tambah slide</button></div>
</form>

{{-- Daftar slide --}}
<div class="mt-6 space-y-4">
    @forelse ($slides as $slide)
        <div class="glass p-5">
            <div class="flex flex-col gap-4 sm:flex-row">
                <div class="relative h-28 w-full shrink-0 overflow-hidden rounded-xl border border-white/10 sm:w-44" style="background: linear-gradient(135deg, {{ $slide->color_from }}, {{ $slide->color_to }});">
                    @if ($slide->image_url)
                        <img src="{{ $slide->image_url }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                    @endif
                    <div class="absolute inset-x-0 bottom-0 bg-black/50 px-2 py-1 text-xs font-bold text-white">{{ $slide->title }}</div>
                </div>

                <form method="POST" action="{{ route('admin.hero.update', $slide) }}" enctype="multipart/form-data" class="grid min-w-0 flex-1 gap-3 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <div><label class="label">JUDUL</label><input name="title" value="{{ $slide->title }}" class="input" maxlength="60"></div>
                    <div><label class="label">TEKS KECIL</label><input name="subtitle" value="{{ $slide->subtitle }}" class="input" maxlength="120"></div>
                    <div class="sm:col-span-2">
                        <label class="label">GANTI GAMBAR</label>
                        <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="input !p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-violet-600 file:px-3 file:py-1.5 file:text-sm file:font-bold file:text-white">
                        @if ($slide->image_url)
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-300"><input type="checkbox" name="remove_image" value="1" class="h-4 w-4 accent-violet-500"> Hapus gambar</label>
                        @endif
                    </div>
                    <div><label class="label">WARNA AWAL</label><input name="color_from" type="color" value="{{ $slide->color_from }}" class="input !h-12 !p-1.5"></div>
                    <div><label class="label">WARNA AKHIR</label><input name="color_to" type="color" value="{{ $slide->color_to }}" class="input !h-12 !p-1.5"></div>
                    <div><label class="label">URUTAN</label><input name="sort_order" type="number" min="0" value="{{ $slide->sort_order }}" class="input"></div>
                    <label class="flex items-center gap-3 self-end pb-3 text-sm font-semibold text-slate-200"><input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-violet-500" @checked($slide->is_active)> Aktif</label>
                    <div class="sm:col-span-2 flex justify-end"><button class="btn btn-neon btn-sm">Simpan slide</button></div>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.hero.destroy', $slide) }}" data-confirm="Slide ini akan dihapus dari halaman depan." data-confirm-title="Hapus slide?" data-confirm-ok="Ya, hapus" data-confirm-tone="danger" class="mt-3 text-right">
                @csrf @method('DELETE')
                <button class="text-sm font-bold text-rose-300 hover:text-rose-200">Hapus slide</button>
            </form>
        </div>
    @empty
        <p class="glass p-6 text-center text-sm text-slate-400">Belum ada slide. Tambahkan lewat form di atas.</p>
    @endforelse
</div>
@endsection
