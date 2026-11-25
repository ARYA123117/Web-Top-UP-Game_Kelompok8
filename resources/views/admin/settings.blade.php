@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('heading', 'Pengaturan')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="mx-auto max-w-2xl space-y-6">
    @csrf
    @method('PUT')

    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Toko</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="site_name" class="label">NAMA TOKO</label>
                <input id="site_name" name="site_name" value="{{ old('site_name', $values['site_name']) }}" class="input" required>
            </div>
            <div>
                <label for="whatsapp" class="label">WHATSAPP BANTUAN</label>
                <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $values['whatsapp']) }}" class="input font-mono" placeholder="6281234567890" required>
                <p class="mt-1.5 text-xs text-slate-500">Pakai format internasional tanpa +, contoh 6281234567890</p>
            </div>
            <div class="sm:col-span-2">
                <label for="announcement" class="label">PENGUMUMAN <span class="font-medium normal-case text-slate-500">— tampil di bagian atas website, kosongkan untuk menyembunyikan</span></label>
                <input id="announcement" name="announcement" value="{{ old('announcement', $values['announcement']) }}" class="input" maxlength="200" placeholder="Promo akhir tahun: top up lebih hemat!">
            </div>
        </div>
    </section>

    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Harga</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="margin_percent" class="label">MARGIN (%)</label>
                <input id="margin_percent" name="margin_percent" type="number" step="0.1" min="0" max="100" value="{{ old('margin_percent', $values['margin_percent']) }}" class="input" required>
                <p class="mt-1.5 text-xs text-slate-500">Harga jual = harga modal + margin.</p>
            </div>
            <div>
                <label for="price_rounding" class="label">PEMBULATAN KE ATAS</label>
                <select id="price_rounding" name="price_rounding" class="input">
                    @foreach (['1' => 'Tanpa pembulatan', '100' => 'Rp 100', '500' => 'Rp 500', '1000' => 'Rp 1.000'] as $value => $label)
                        <option value="{{ $value }}" @selected((string) old('price_rounding', $values['price_rounding']) === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <p class="mt-4 rounded-xl border border-white/10 bg-white/[0.03] p-3 text-xs leading-relaxed text-slate-400">
            @if ($site->auto())
                Margin berlaku saat <span class="font-bold text-slate-200">Sinkron Digiflazz</span> di menu Produk.
            @endif
            Biaya Midtrans per transaksi dipotong dari uang yang kamu terima, jadi pastikan margin cukup menutupinya.
        </p>
    </section>

    <section class="glass p-6">
        <h2 class="font-display text-base font-bold text-white">Mode maintenance</h2>
        <label class="mt-4 flex items-start gap-3 text-sm text-slate-300">
            <input type="checkbox" name="maintenance" value="1" class="mt-0.5 h-4 w-4 accent-violet-500" @checked(old('maintenance', $values['maintenance']) == '1')>
            <span>Nonaktifkan pemesanan sementara. Pelanggan tetap bisa melihat toko dan mengecek pesanan lama.</span>
        </label>
    </section>

    <div class="flex justify-end">
        <button class="btn btn-neon">Simpan pengaturan</button>
    </div>
</form>
@endsection
