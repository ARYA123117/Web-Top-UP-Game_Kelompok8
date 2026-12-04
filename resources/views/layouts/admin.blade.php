<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') — {{ $site->name() }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Cpath d='M20 2.5 35.5 11.25v17.5L20 37.5 4.5 28.75v-17.5Z' fill='%23150f2e' stroke='%238b5cf6' stroke-width='2'/%3E%3Cpath d='M22.4 9.5 12.5 21.2h6.4l-1.5 9.3 9.9-11.9h-6.5l1.6-9.1Z' fill='%23fff'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php
    $openTickets = \App\Models\Ticket::query()->where('status', 'open')->count();
    $nav = [
        ['admin.dashboard', 'Dashboard', 'dashboard', 'admin.dashboard'],
        ['admin.orders.index', 'Pesanan', 'receipt', 'admin.orders.*'],
        ['admin.tickets.index', 'Keluhan', 'chat', 'admin.tickets.*'],
        ['admin.games.index', 'Game', 'gamepad', 'admin.games.*'],
        ['admin.products.index', 'Produk', 'cube', 'admin.products.*'],
        ['admin.hero.index', 'Slide hero', 'star', 'admin.hero.*'],
        ['admin.team.index', 'Tim (credit)', 'star', 'admin.team.*'],
        ['admin.report.index', 'Laporan', 'receipt', 'admin.report.*'],
        ['admin.settings.edit', 'Pengaturan', 'sliders', 'admin.settings.*'],
    ];
@endphp

<div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
    <div class="orb -left-40 -top-40 h-[26rem] w-[26rem] bg-violet-700"></div>
    <div class="orb -right-40 bottom-0 h-[24rem] w-[24rem] bg-fuchsia-700/70"></div>
</div>

{{-- Latar partikel (resources/js/particles.js) --}}
<div data-particles="admin" class="pointer-events-none fixed inset-0 -z-10 opacity-50" aria-hidden="true"></div>

<div class="flex min-h-screen flex-col lg:flex-row">
    {{-- Sidebar --}}
    <aside class="border-b border-white/[0.07] bg-ink-900/80 backdrop-blur-xl lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:border-b-0 lg:border-r">
        <div class="flex items-center justify-between px-5 py-4 lg:block lg:py-6">
            <a href="{{ route('admin.dashboard') }}"><x-logo :size="34" sub="Admin panel" /></a>
        </div>

        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 scroll-thin lg:block lg:space-y-1 lg:overflow-visible lg:pb-0" aria-label="Menu admin">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}"
                   class="flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs($pattern) ? 'bg-gradient-to-r from-violet-600/40 to-fuchsia-600/20 text-white ring-1 ring-inset ring-violet-400/30' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                    <x-icon :name="$icon" class="h-[1.15rem] w-[1.15rem]" /> {{ $label }}
                    @if ($route === 'admin.tickets.index' && $openTickets)
                        <span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[0.65rem] font-extrabold text-white" aria-label="{{ $openTickets }} keluhan baru">{{ $openTickets }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="hidden border-t border-white/[0.07] p-4 lg:absolute lg:inset-x-0 lg:bottom-0 lg:block">
            <p class="truncate px-1 text-xs text-slate-500">{{ auth()->user()->email }}</p>
            <div class="mt-3 flex gap-2">
                <a href="{{ route('home') }}" target="_blank" class="btn btn-ghost btn-sm flex-1">Lihat toko</a>
                <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">
                    @csrf
                    <button class="btn btn-ghost btn-sm w-full" aria-label="Keluar"><x-icon name="logout" class="h-4 w-4" /> Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="flex items-center justify-between gap-4 border-b border-white/[0.07] px-5 py-4 sm:px-8">
            <h1 class="font-display text-xl font-extrabold text-white sm:text-2xl">@yield('heading')</h1>
            <div class="flex items-center gap-2">
                @yield('actions')
                <form method="POST" action="{{ route('admin.logout') }}" class="lg:hidden">
                    @csrf
                    <button class="btn btn-ghost btn-sm" aria-label="Keluar"><x-icon name="logout" class="h-4 w-4" /></button>
                </form>
            </div>
        </header>

        <main class="px-5 py-6 sm:px-8">
            @if (session('success'))
                <div class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-400/30 bg-emerald-500/10 p-4 text-sm text-emerald-200" role="status">
                    <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" /> <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4 text-sm text-rose-200" role="alert">
                    <x-icon name="x" class="mt-0.5 h-5 w-5 shrink-0" /> <span>{{ session('error') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4 text-sm text-rose-200" role="alert">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<x-dialog />
@stack('scripts')
</body>
</html>
