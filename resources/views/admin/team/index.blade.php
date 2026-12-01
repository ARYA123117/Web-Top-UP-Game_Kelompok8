@extends('layouts.admin')

@section('title', 'Tim (credit)')
@section('heading', 'Kartu tim / credit')

@section('content')
<p class="text-sm text-slate-400">
    Kartu yang tampil di bagian <span class="font-bold text-slate-200">"Tim di balik Suki Cell"</span> pada beranda. Ubah foto, nama, dan peran tiap anggota di sini.
    Foto <span class="font-bold text-slate-200">persegi/portrait (mis. 800×800 px)</span>, JPG/PNG/WebP maks. 4 MB. Tanpa foto, kartu menampilkan inisial nama.
</p>

<div class="mt-6 space-y-4">
    @foreach ($members as $m)
        <form method="POST" action="{{ route('admin.team.update', $m) }}" enctype="multipart/form-data" class="glass p-5">
            @csrf @method('PUT')
            <div class="flex flex-col gap-4 sm:flex-row">
                <div class="h-32 w-32 shrink-0 overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-br from-violet-600 to-fuchsia-600">
                    @if ($m->photo_url)
                        <img src="{{ $m->photo_url }}" alt="" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center text-3xl font-extrabold text-white/90">{{ collect(explode(' ', $m->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') }}</div>
                    @endif
                </div>
                <div class="grid min-w-0 flex-1 gap-3 sm:grid-cols-2">
                    <div><label class="label">NAMA</label><input name="name" value="{{ old('name', $m->name) }}" class="input" maxlength="60" required></div>
                    <div><label class="label">PERAN</label><input name="role" value="{{ old('role', $m->role) }}" class="input" maxlength="80" placeholder="Backend Developer"></div>
                    <div class="sm:col-span-2">
                        <label class="label">FOTO</label>
                        <input name="photo" type="file" accept="image/png,image/jpeg,image/webp" class="input !p-2 text-sm">
                        @if ($m->photo_url)
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-300"><input type="checkbox" name="remove_photo" value="1" class="h-4 w-4 accent-violet-500"> Hapus foto</label>
                        @endif
                    </div>
                    <div><label class="label">LENCANA (KIRI ATAS KARTU)</label><input name="badge" value="{{ $m->badge }}" class="input" maxlength="40"></div>
                    <div><label class="label">URUTAN</label><input name="sort_order" type="number" min="0" value="{{ $m->sort_order }}" class="input"></div>
                    <div><label class="label">LABEL KECIL (MIS. NIM)</label><input name="id_label" value="{{ $m->id_label }}" class="input" maxlength="30"></div>
                    <div><label class="label">ISI LABEL (MIS. 2024001)</label><input name="id_value" value="{{ $m->id_value }}" class="input" maxlength="40"></div>
                    <label class="flex items-center gap-3 text-sm font-semibold text-slate-200"><input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-violet-500" @checked($m->is_active)> Tampilkan di beranda</label>
                    <div class="flex justify-end"><button class="btn btn-neon btn-sm">Simpan</button></div>
                </div>
            </div>
        </form>
    @endforeach
</div>
@endsection
