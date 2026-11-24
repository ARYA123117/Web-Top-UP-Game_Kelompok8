@extends('layouts.admin')

@section('title', 'Impor game')
@section('heading', 'Impor game dari Digiflazz')

@section('actions')
    <a href="{{ route('admin.games.index') }}" class="btn btn-ghost btn-sm">&larr; Kembali</a>
@endsection

@section('content')
<div class="mb-5 rounded-2xl border border-amber-400/25 bg-amber-400/10 p-4 text-sm leading-relaxed text-amber-100">
    Game yang diimpor dibuat <span class="font-bold">nonaktif</span> dengan form ID saja. Beberapa game butuh Zone/Server atau format nomor tujuan khusus,
    jadi buka tiap game, cocokkan dengan dokumentasi produknya di Digiflazz, tambahkan gambar, baru tekan <span class="font-bold">Aktifkan</span>.
</div>

@if ($brands->isEmpty())
    <div class="glass p-14 text-center text-slate-400">
        Tidak ada brand baru. Semua brand Games &amp; Voucher dari Digiflazz sudah ada di tokomu.
    </div>
@else
    <form method="POST" action="{{ route('admin.games.import.store') }}">
        @csrf

        <div class="glass flex flex-wrap items-center gap-3 p-4">
            <input type="search" id="brand-filter" placeholder="Cari brand…" class="input !py-2 sm:max-w-xs" aria-label="Cari brand">
            <button type="button" id="select-all" class="btn btn-ghost btn-sm">Pilih semua yang tampil</button>
            <button type="button" id="select-none" class="btn btn-ghost btn-sm">Kosongkan</button>
            <span class="ml-auto text-sm text-slate-400"><span id="selected-count" class="font-bold text-white">0</span> dipilih dari {{ $brands->count() }}</span>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($brands as $brand => $info)
                <label data-brand="{{ strtolower($brand) }}" class="group relative flex cursor-pointer items-start gap-3 rounded-2xl border border-white/10 bg-white/[0.04] p-4 transition hover:border-white/25 has-[:checked]:border-violet-400 has-[:checked]:bg-violet-500/15">
                    <input type="checkbox" name="brands[]" value="{{ $brand }}" class="mt-1 h-4 w-4 shrink-0 accent-violet-500">
                    <span class="min-w-0">
                        <span class="block truncate font-bold text-white">{{ $brand }}</span>
                        <span class="mt-0.5 block text-xs text-slate-400">{{ $info['category'] }} · {{ $info['count'] }} produk · mulai @rp($info['min_price'])</span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="sticky bottom-4 mt-6 flex justify-end">
            <button class="btn btn-neon shadow-2xl">Impor game terpilih</button>
        </div>
    </form>
@endif
@endsection

@push('scripts')
<script>
    (() => {
        const items = [...document.querySelectorAll('[data-brand]')];
        const count = document.getElementById('selected-count');
        const filter = document.getElementById('brand-filter');
        if (!filter) return;

        const refresh = () => { count.textContent = document.querySelectorAll('[data-brand] input:checked').length; };
        const visible = () => items.filter((el) => !el.classList.contains('hidden'));

        filter.addEventListener('input', () => {
            const q = filter.value.trim().toLowerCase();
            items.forEach((el) => el.classList.toggle('hidden', q !== '' && !el.dataset.brand.includes(q)));
        });
        document.getElementById('select-all').addEventListener('click', () => { visible().forEach((el) => (el.querySelector('input').checked = true)); refresh(); });
        document.getElementById('select-none').addEventListener('click', () => { items.forEach((el) => (el.querySelector('input').checked = false)); refresh(); });
        document.addEventListener('change', refresh);
        refresh();
    })();
</script>
@endpush
