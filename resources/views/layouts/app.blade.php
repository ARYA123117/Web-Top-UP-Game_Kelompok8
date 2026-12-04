<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $site->name().' — Top Up Game Cepat, Aman & Otomatis')</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Cpath d='M20 2.5 35.5 11.25v17.5L20 37.5 4.5 28.75v-17.5Z' fill='%23150f2e' stroke='%238b5cf6' stroke-width='2'/%3E%3Cpath d='M22.4 9.5 12.5 21.2h6.4l-1.5 9.3 9.9-11.9h-6.5l1.6-9.1Z' fill='%23fff'/%3E%3C/svg%3E">
    <meta name="description" content="@yield('description', 'Top up diamond, UC, dan voucher game favoritmu di '.$site->name().'. Pembayaran QRIS, e-wallet & transfer bank, diproses otomatis 24 jam.')">
    <meta name="theme-color" content="#05040c">
    <meta property="og:title" content="@yield('title', $site->name().' — Top Up Game Cepat, Aman & Otomatis')">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0' stop-color='%237c3aed'/%3E%3Cstop offset='1' stop-color='%23c026d3'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='32' height='32' rx='9' fill='url(%23g)'/%3E%3Cpath d='M18.5 5 8 18h7l-1.5 9L24 14h-7z' fill='white'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen">

{{-- Latar belakang dekoratif --}}
<div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
    <div class="orb -left-32 -top-32 h-[28rem] w-[28rem] bg-violet-600"></div>
    <div class="orb -right-40 top-40 h-[26rem] w-[26rem] bg-fuchsia-600/80"></div>
    <div class="orb bottom-0 left-1/3 h-[24rem] w-[24rem] bg-cyan-500/50"></div>
    <div class="bg-grid absolute inset-x-0 top-0 h-[40rem]"></div>
</div>

@if ($site->announcement())
    <div class="bg-gradient-to-r from-violet-600/90 via-fuchsia-600/90 to-cyan-600/90 px-4 py-2 text-center text-sm font-semibold text-white">
        {{ $site->announcement() }}
    </div>
@endif

@if ($site->maintenance())
    <div role="status" class="relative overflow-hidden border-b border-amber-400/25 bg-[#120c05]">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_140%_at_50%_-40%,rgba(251,191,36,.22),transparent)]"></div>
        <div class="relative mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-3 gap-y-1 px-4 py-2.5 text-center">
            <span class="relative flex h-2.5 w-2.5">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400/60"></span>
                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-amber-400"></span>
            </span>
            <span class="text-sm font-bold tracking-wide text-amber-200">Sedang maintenance</span>
            <span class="hidden h-3 w-px bg-amber-400/30 sm:block"></span>
            <span class="text-xs text-amber-100/70 sm:text-sm">Pemesanan dijeda sementara. Kamu tetap bisa melihat toko dan mengecek pesanan.</span>
        </div>
    </div>
@endif

{{-- Navbar --}}
<header class="sticky top-0 z-40 border-b border-white/[0.07] bg-ink-950/70 backdrop-blur-xl">
    <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" aria-label="{{ $site->name() }}"><x-logo /></a>

        <div class="hidden items-center gap-1 md:flex">
            <a href="{{ route('home') }}#games" class="rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">Top Up</a>
            <a href="{{ route('home') }}#cara-order" class="rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">Cara Order</a>
            <a href="{{ route('home') }}#faq" class="rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">FAQ</a>
            <a href="{{ route('track') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">Cek Pesanan</a>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ $site->waLink() }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm hidden sm:inline-flex">
                <x-icon name="chat" class="h-4 w-4" /> Bantuan
            </a>
            <button type="button" data-nav-toggle="#mobile-menu" aria-expanded="false" aria-label="Buka menu"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-white md:hidden">
                <x-icon name="menu" />
            </button>
        </div>
    </nav>

    <div id="mobile-menu" class="hidden border-t border-white/[0.07] px-4 pb-4 pt-2 md:hidden">
        <a href="{{ route('home') }}#games" class="block rounded-xl px-3 py-3 font-semibold text-slate-200 hover:bg-white/5">Top Up</a>
        <a href="{{ route('home') }}#cara-order" class="block rounded-xl px-3 py-3 font-semibold text-slate-200 hover:bg-white/5">Cara Order</a>
        <a href="{{ route('home') }}#faq" class="block rounded-xl px-3 py-3 font-semibold text-slate-200 hover:bg-white/5">FAQ</a>
        <a href="{{ route('track') }}" class="block rounded-xl px-3 py-3 font-semibold text-slate-200 hover:bg-white/5">Cek Pesanan</a>
        <a href="{{ $site->waLink() }}" target="_blank" rel="noopener" class="block rounded-xl px-3 py-3 font-semibold text-emerald-300 hover:bg-white/5">Hubungi via WhatsApp</a>
    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="mt-24 border-t border-white/[0.07] bg-ink-900/60">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-3 lg:px-8">
        <div>
            <a href="{{ route('home') }}" aria-label="{{ $site->name() }}"><x-logo /></a>
            <p class="mt-4 max-w-xs text-sm leading-relaxed text-slate-400">
                Top up game favoritmu dengan proses otomatis, pembayaran lengkap, dan bantuan cepat lewat WhatsApp.
            </p>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white">Menu</h3>
            <ul class="mt-4 space-y-2.5 text-sm text-slate-400">
                <li><a href="{{ route('home') }}#games" class="hover:text-white">Daftar Game</a></li>
                <li><a href="{{ route('home') }}#cara-order" class="hover:text-white">Cara Order</a></li>
                <li><a href="{{ route('track') }}" class="hover:text-white">Cek Pesanan</a></li>
                <li><a href="{{ route('home') }}#faq" class="hover:text-white">Pertanyaan Umum</a></li>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white">Butuh bantuan?</h3>
            <p class="mt-4 text-sm text-slate-400">Sertakan nomor invoice saat menghubungi kami agar lebih cepat dibantu.</p>
            <a href="{{ $site->waLink() }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm mt-4">
                <x-icon name="chat" class="h-4 w-4" /> Chat WhatsApp
            </a>
        </div>
    </div>

    <div class="border-t border-white/[0.07] py-5 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ $site->name() }}. Semua nama dan merek game adalah milik pemegang hak masing-masing.
    </div>
</footer>

<x-dialog />
@stack('scripts')
</body>
</html>
