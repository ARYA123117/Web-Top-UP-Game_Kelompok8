@extends('layouts.app')

@section('title', 'Cek Pesanan — '.$site->name())

@section('content')
<div class="mx-auto max-w-xl px-4 pb-6 pt-14 sm:px-6 sm:pt-20">
    <div class="text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-500/30 to-fuchsia-500/20 text-violet-200 ring-1 ring-inset ring-white/10">
            <x-icon name="receipt" class="h-7 w-7" />
        </span>
        <h1 class="mt-5 text-3xl font-extrabold text-white sm:text-4xl">Cek pesanan</h1>
        <p class="mt-3 text-slate-400">Masukkan nomor invoice untuk melihat status top up kamu.</p>
    </div>

    <form method="POST" action="{{ route('track.search') }}" class="glass mt-10 p-6">
        @csrf
        <label for="invoice" class="label">NOMOR INVOICE</label>
        <input id="invoice" name="invoice" type="text" value="{{ old('invoice') }}" placeholder="Contoh: SC261122AB12CD"
               class="input font-mono uppercase" autocomplete="off" autofocus required>
        @error('invoice')
            <p class="field-error">{{ $message }}</p>
        @enderror

        <button class="btn btn-neon mt-5 w-full">
            <x-icon name="search" class="h-5 w-5" /> Cek status
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Nomor invoice ada di halaman setelah checkout dan diawali huruf <span class="font-mono font-bold text-slate-300">SC</span>.
    </p>
</div>
@endsection
