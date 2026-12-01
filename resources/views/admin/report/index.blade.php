@extends('layouts.admin')

@section('title', 'Laporan')
@section('heading', 'Cetak laporan')

@section('content')
<form method="GET" action="{{ route('admin.report.index') }}" class="glass flex flex-wrap items-end gap-3 p-5">
    <div><label for="from" class="label">DARI TANGGAL</label><input id="from" name="from" type="date" value="{{ $from }}" class="input !w-44" required></div>
    <div><label for="to" class="label">SAMPAI TANGGAL</label><input id="to" name="to" type="date" value="{{ $to }}" class="input !w-44" required></div>
    <button class="btn btn-ghost">Tampilkan</button>
    <a href="{{ route('admin.report.index') }}" class="px-2 pb-3 text-sm font-semibold text-slate-400 hover:text-white">Bulan ini</a>
</form>
<p class="mt-2 text-xs text-slate-500">Bawaan: bulan berjalan. Yang dihitung adalah transaksi yang sudah dibayar (termasuk yang di-refund), berdasarkan tanggal bayar.</p>

<div class="mt-5 grid gap-4 sm:grid-cols-2">
    <div class="glass p-5"><p class="label">JUMLAH TRANSAKSI</p><p class="font-display text-3xl font-extrabold text-white">{{ number_format($count, 0, ',', '.') }}</p></div>
    <div class="glass p-5"><p class="label">PENDAPATAN (TANPA REFUND)</p><p class="font-display text-3xl font-extrabold text-white">Rp{{ number_format($total, 0, ',', '.') }}</p></div>
</div>

<form method="GET" action="{{ route('admin.report.download') }}" class="glass mt-5 flex flex-wrap items-end gap-3 p-5">
    <input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="to" value="{{ $to }}">
    <div>
        <label for="sep" class="label">PEMISAH KOLOM CSV</label>
        <select id="sep" name="sep" class="input !w-72">
            <option value="semicolon">Titik koma ( ; ) - Excel bahasa Indonesia</option>
            <option value="comma">Koma ( , ) - Google Sheets / Excel bahasa Inggris</option>
        </select>
    </div>
    <button class="btn btn-neon" @disabled($count === 0)>Unduh CSV ({{ $count }} baris)</button>
    <button name="format" value="xls" class="btn btn-ghost" @disabled($count === 0)>Unduh Excel (.xls, kolom otomatis lebar)</button>
    <p class="w-full text-xs text-slate-500">Kolom: Tanggal, Jenis Game, Jenis Transaksi (metode bayar), Keterangan Top Up (paket, ID, nominal, invoice, status).</p>
</form>

<div class="glass mt-5 overflow-x-auto">
    <table class="w-full min-w-[40rem] text-left text-sm">
        <thead class="border-b border-white/[0.07] text-xs uppercase tracking-wider text-slate-500">
            <tr><th class="px-5 py-3 font-bold">Tanggal</th><th class="px-5 py-3 font-bold">Game</th><th class="px-5 py-3 font-bold">Transaksi</th><th class="px-5 py-3 font-bold">Keterangan</th></tr>
        </thead>
        <tbody class="divide-y divide-white/[0.05] text-slate-300">
            @forelse ($preview as $o)
                @php($key = strtolower((string) ($o->pay_method ?: $o->payment_type)))
                <tr>
                    <td class="whitespace-nowrap px-5 py-3">{{ ($o->paid_at ?? $o->created_at)->format('d/m/Y H:i') }}</td>
                    <td class="px-5 py-3">{{ $o->game_name }}</td>
                    <td class="px-5 py-3">{{ $methods[$key] ?? ($key !== '' ? strtoupper($key) : 'Midtrans') }}</td>
                    <td class="px-5 py-3">{{ $o->product_name }} · ID {{ $o->customer_no }} · {{ $o->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Tidak ada transaksi pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($count > 15)<p class="border-t border-white/[0.07] px-5 py-3 text-xs text-slate-500">Menampilkan 15 terbaru. Semua {{ $count }} baris ada di file CSV.</p>@endif
</div>
@endsection
