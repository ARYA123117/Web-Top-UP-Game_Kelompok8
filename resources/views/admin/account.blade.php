@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('heading', 'Pengaturan')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="mx-auto max-w-xl space-y-6" autocomplete="off">
    @csrf
    @method('PUT')

    @if (session('status'))
        <div class="glass border-emerald-400/30 p-4 text-sm text-emerald-300">{{ session('status') }}</div>
    @endif

    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Akun</h2>
        <div class="mt-5 grid gap-4">
            <div>
                <label for="name" class="label">NAMA</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required maxlength="60">
                @error('name') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">EMAIL LOGIN <span class="font-medium normal-case text-slate-500">— tidak bisa diganti</span></label>
                <input value="{{ $user->email }}" class="input cursor-not-allowed opacity-60" disabled>
            </div>
        </div>
    </section>

    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Ganti password</h2>
        <p class="mt-1 text-xs text-slate-500">Kosongkan kalau tidak ingin mengganti password. Minimal 10 karakter, ada huruf dan angka.</p>
        <div class="mt-5 grid gap-4">
            <div>
                <label for="new_password" class="label">PASSWORD BARU</label>
                <input id="new_password" name="new_password" type="password" class="input" autocomplete="new-password">
                @error('new_password') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new_password_confirmation" class="label">ULANGI PASSWORD BARU</label>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" class="input" autocomplete="new-password">
            </div>
        </div>
    </section>

    <section class="glass p-6">
        <label for="current_password" class="label">PASSWORD SAAT INI <span class="font-medium normal-case text-slate-500">— wajib untuk menyimpan perubahan</span></label>
        <input id="current_password" name="current_password" type="password" class="input" required autocomplete="current-password">
        @error('current_password') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
        <button class="btn btn-neon mt-5 w-full">Simpan perubahan</button>
    </section>
</form>

<form method="POST" action="{{ route('admin.settings.maintenance') }}" class="mx-auto mt-6 max-w-xl">
    @csrf
    @method('PUT')
    <section class="glass p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="font-display text-base font-bold text-white">Mode maintenance</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-400">Saat aktif, pembeli tidak bisa membuat pesanan baru (muncul pesan "Toko sedang maintenance"). Mereka tetap bisa melihat toko dan mengecek pesanan lama. Pakai kalau ada masalah.</p>
            </div>
            <span class="shrink-0 rounded-full border px-3 py-1 text-xs font-bold {{ $maintenance ? 'border-rose-400/40 bg-rose-500/10 text-rose-300' : 'border-emerald-400/30 bg-emerald-500/10 text-emerald-300' }}">
                {{ $maintenance ? 'AKTIF' : 'Mati' }}
            </span>
        </div>
        <input type="hidden" name="maintenance" value="{{ $maintenance ? '0' : '1' }}">
        <button class="btn btn-neon mt-5 w-full">{{ $maintenance ? 'Matikan maintenance (buka pemesanan)' : 'Aktifkan maintenance (tutup pemesanan)' }}</button>
    </section>
</form>
@endsection
