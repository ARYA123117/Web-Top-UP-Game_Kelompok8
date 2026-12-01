@extends('layouts.app')

@section('content')

{{-- Latar animasi partikel (resources/js/antigravity.js) --}}
<div data-antigravity class="pointer-events-none fixed inset-0 -z-10 opacity-60" aria-hidden="true"></div>

{{-- ================= HERO ================= --}}
<section class="relative">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 pb-16 pt-14 sm:px-6 lg:grid-cols-[1fr_1.1fr] lg:px-8 lg:pb-24 lg:pt-20">
        <div class="animate-rise">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-bold text-violet-200 backdrop-blur">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                </span>
                {{ $site->manual() ? 'Cek ID langsung, pesan via WhatsApp' : ($site->auto() ? 'Proses otomatis 24 jam' : 'Bayar otomatis, diproses admin') }}
            </span>

            <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] text-white sm:text-5xl lg:text-[3.6rem]">
                Top up game favoritmu,
                <span class="gradient-text">cepat, aman & tanpa ribet.</span>
            </h1>

            <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                Pilih game, masukkan ID, bayar dengan QRIS, e-wallet, atau transfer bank. Item langsung masuk ke akunmu — tanpa perlu daftar.
            </p>

            <form action="#games" class="mt-8 max-w-xl" onsubmit="event.preventDefault(); document.getElementById('games').scrollIntoView({behavior:'smooth'});">
                <div class="glass flex items-center gap-2 p-2 pl-4 shadow-[0_20px_60px_-20px_rgb(139_92_246/0.3)]">
                    <x-icon name="search" class="h-5 w-5 shrink-0 text-slate-400" />
                    <input type="search" data-game-search placeholder="Cari game, mis. Mobile Legends…"
                           class="w-full bg-transparent py-2.5 text-[0.95rem] text-white outline-none placeholder:text-slate-500"
                           aria-label="Cari game">
                    <button class="btn btn-neon shrink-0 !px-5">Cari</button>
                </div>
            </form>

            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-sm font-semibold text-slate-300">
                <li class="flex items-center gap-2"><x-icon name="bolt" class="h-4 w-4 text-amber-300" /> {{ $site->auto() ? 'Proses otomatis' : 'Cek nickname' }}</li>
                <li class="flex items-center gap-2"><x-icon name="shield" class="h-4 w-4 text-emerald-300" /> Pembayaran aman</li>
                <li class="flex items-center gap-2"><x-icon name="wallet" class="h-4 w-4 text-cyan-300" /> QRIS, e-wallet, VA</li>
            </ul>
        </div>

        {{-- Ilustrasi dekoratif --}}
        <div class="relative mx-auto w-full max-w-[46rem] lg:h-[32.5rem]">
            <div class="absolute inset-8 rounded-[2.5rem] bg-gradient-to-br from-violet-600/30 via-fuchsia-600/18 to-cyan-500/22 blur-3xl" aria-hidden="true"></div>

            <div data-hero-tilt class="hero-card glass relative aspect-video w-full overflow-hidden rounded-[1.5rem] shadow-[0_30px_80px_-30px_rgb(168_85_247/0.4)] lg:absolute lg:left-2 lg:right-2 lg:top-8 lg:w-auto lg:rounded-[2rem]">
                @if ($hero->count())
                    <div id="hero-slides" data-interval="{{ $heroInterval }}" class="absolute inset-0">
                        @foreach ($hero as $i => $slide)
                            <div class="hero-slide absolute inset-0 transition-opacity duration-700 {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}" style="background: linear-gradient(135deg, {{ $slide->color_from }}, {{ $slide->color_to }});">
                                @if ($slide->image_url)
                                    <img src="{{ $slide->image_url }}" alt="" class="absolute inset-0 h-full w-full object-cover" @if ($i > 0) loading="lazy" @endif>
                                @else
                                    <span class="cover-art absolute inset-0"></span>
                                @endif
                                @if ($slide->title || $slide->subtitle)
                                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent px-5 pb-4 pt-12">
                                        @if ($slide->title)<p class="font-display text-lg font-extrabold leading-tight text-white">{{ $slide->title }}</p>@endif
                                        @if ($slide->subtitle)<p class="mt-0.5 text-xs text-slate-200">{{ $slide->subtitle }}</p>@endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($hero->count() > 1)
                        <button type="button" class="hero-arrow left-3" data-hero-prev aria-label="Slide sebelumnya"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /></button>
                        <button type="button" class="hero-arrow right-3" data-hero-next aria-label="Slide berikutnya"><x-icon name="arrow-right" class="h-4 w-4" /></button>
                        <div class="hero-dots" role="tablist" aria-label="Pilih slide">
                            @foreach ($hero as $i => $slide)
                                <button type="button" class="hero-dot" data-hero-dot="{{ $i }}" role="tab" aria-label="Slide {{ $i + 1 }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}"></button>
                            @endforeach
                        </div>
                    @endif
                    <span class="hero-glare" aria-hidden="true"></span>
                @else
                    <div class="flex h-full items-center justify-center">
                        <div class="flex h-28 w-28 items-center justify-center rounded-[1.75rem] bg-gradient-to-br from-violet-500 via-fuchsia-500 to-cyan-400 shadow-[0_20px_50px_-10px_rgb(168_85_247/0.9)]">
                            <x-icon name="gamepad" class="h-14 w-14 text-white" />
                        </div>
                    </div>
                @endif
            </div>

            <div class="relative mt-3 grid grid-cols-3 gap-2 lg:absolute lg:inset-x-2 lg:bottom-0 lg:mt-0 lg:gap-3">
                @foreach ([['bolt', 'Otomatis', 'Diproses cepat', 'text-amber-300 bg-amber-400/15'], ['shield', 'Aman', 'Dibayar via Midtrans', 'text-emerald-300 bg-emerald-400/15'], ['clock', '24 Jam', 'Buka setiap hari', 'text-cyan-300 bg-cyan-400/15']] as [$ic, $t, $d, $cls])
                    <div class="hero-pill glass flex items-center justify-center gap-2.5 px-2 py-2.5 sm:justify-start sm:px-3">
                        <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg sm:flex {{ $cls }}"><x-icon name="{{ $ic }}" class="h-4 w-4" /></span>
                        <span class="min-w-0 leading-tight"><span class="block truncate text-sm font-bold text-white">{{ $t }}</span><span class="hidden truncate text-[0.7rem] text-slate-400 sm:block">{{ $d }}</span></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ================= TRANSAKSI TERBARU ================= --}}
@if ($latest->count() >= 3)
    <section class="border-y border-white/[0.07] bg-white/[0.02] py-3.5" aria-label="Transaksi terbaru">
        <div class="overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_8%,#000_92%,transparent)]">
            <div class="flex w-max animate-marquee gap-4 hover:[animation-play-state:paused]">
                @foreach ($latest->concat($latest) as $item)
                    <div class="flex shrink-0 items-center gap-2.5 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-400/20 text-emerald-300"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                        <span class="font-semibold text-white">{{ $item->game_name }}</span>
                        <span class="text-slate-400">{{ $item->product_name }}</span>
                        <span class="text-xs text-slate-500">{{ $item->completed_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- ================= DAFTAR GAME ================= --}}
<section id="games" class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-16 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-violet-300">Pilih game</p>
            <h2 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Mau top up apa hari ini?</h2>
        </div>

        <div class="flex gap-2 overflow-x-auto pb-1 scroll-thin" role="group" aria-label="Filter kategori">
            @foreach (['all' => 'Semua', 'mobile' => 'Mobile', 'pc' => 'PC', 'voucher' => 'Voucher'] as $key => $label)
                <button type="button" data-game-filter="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="shrink-0 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm font-bold text-slate-300 transition hover:bg-white/10 aria-pressed:border-transparent aria-pressed:bg-gradient-to-r aria-pressed:from-violet-600 aria-pressed:to-fuchsia-600 aria-pressed:text-white">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($games->isEmpty())
        <div class="glass mt-10 px-6 py-16 text-center">
            <x-icon name="gamepad" class="mx-auto h-12 w-12 text-slate-500" />
            <p class="mt-4 font-display text-lg font-bold text-white">Belum ada game yang tersedia</p>
            <p class="mt-1 text-sm text-slate-400">{{ $site->auto() ? 'Admin: sinkronkan produk dari Digiflazz lewat Admin › Produk.' : 'Admin: tambahkan game lewat Admin › Game.' }}</p>
        </div>
    @else
        <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
            @foreach ($games as $game)
                <x-game-card :game="$game" />
            @endforeach
        </div>

        <div data-game-empty class="glass mt-8 hidden px-6 py-12 text-center">
            <x-icon name="search" class="mx-auto h-10 w-10 text-slate-500" />
            <p class="mt-3 font-bold text-white">Game tidak ditemukan</p>
            <p class="mt-1 text-sm text-slate-400">Coba kata kunci lain atau pilih kategori “Semua”.</p>
        </div>
    @endif
</section>

{{-- ================= CARA ORDER ================= --}}
<section id="cara-order" class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-24 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-sm font-bold uppercase tracking-widest text-fuchsia-300">Cara order</p>
        <h2 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Top up dalam 4 langkah</h2>
    </div>

    @php
        $orderSteps = [
            ['title' => 'Pilih game', 'text' => 'Cari game favoritmu, buka halaman top up.'],
            ['title' => 'Isi ID & nominal', 'text' => 'Masukkan ID akun dan pilih paket.'],
            ['title' => 'Bayar', 'text' => 'QRIS, e-wallet, VA bank, atau kartu.'],
            ['title' => 'Item masuk', 'text' => 'Pembayaran terkonfirmasi, pesanan selesai.'],
        ];
    @endphp
    <p class="mt-3 text-center text-sm text-slate-400">Klik folder untuk membuka, lalu klik kartunya untuk melihat lebih dekat.</p>
    <div data-order-folder data-steps='@json($orderSteps)' class="relative mx-auto mt-2 flex min-h-[27rem] items-end justify-center overflow-x-clip">
        <ol data-folder-fallback class="grid w-full gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($orderSteps as $i => $st)
                <li class="glass p-5"><span class="text-xs font-bold text-fuchsia-300">Langkah {{ $i + 1 }}</span>
                    <h3 class="mt-1 font-display font-bold text-white">{{ $st['title'] }}</h3>
                    <p class="mt-1 text-sm text-slate-400">{{ $st['text'] }}</p></li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ================= KENAPA ================= --}}
<section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
    <div class="glass relative overflow-hidden p-8 sm:p-12">
        <div class="orb -right-20 -top-20 h-72 w-72 bg-violet-600"></div>
        <div class="relative grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:items-center">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-cyan-300">Kenapa {{ $site->name() }}</p>
                <h2 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Top up yang nyaman, dari awal sampai akhir.</h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ([
                    ['Proses otomatis', 'Pesananmu langsung diteruskan ke sistem begitu pembayaran masuk, tanpa antre admin.', 'bolt', 'text-amber-300 bg-amber-400/15'],
                    ['Pembayaran aman', 'Pembayaran diproses lewat Midtrans. Kami tidak menyimpan data kartu atau e-wallet kamu.', 'shield', 'text-emerald-300 bg-emerald-400/15'],
                    ['Banyak metode bayar', 'QRIS, e-wallet, virtual account bank, hingga minimarket — pilih yang paling mudah.', 'wallet', 'text-cyan-300 bg-cyan-400/15'],
                    ['Bantuan via WhatsApp', 'Ada kendala? Hubungi kami dengan nomor invoice dan kami bantu cek.', 'chat', 'text-fuchsia-300 bg-fuchsia-400/15'],
                ] as [$title, $text, $icon, $tone])
                    <div class="flex gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                            <x-icon :name="$icon" class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="font-display text-base font-bold text-white">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-400">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ================= FAQ ================= --}}
<section id="faq" class="mx-auto max-w-3xl scroll-mt-24 px-4 pt-24 sm:px-6">
    <div class="text-center">
        <p class="text-sm font-bold uppercase tracking-widest text-violet-300">FAQ</p>
        <h2 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Pertanyaan yang sering ditanyakan</h2>
    </div>

    <div class="mt-10 space-y-3">
        @foreach ([
            ['Berapa lama top up diproses?', 'Biasanya hitungan detik hingga beberapa menit setelah pembayaran terkonfirmasi.'.($site->auto() ? ' Jika supplier sedang padat, statusnya akan tampil “Sedang Diproses” dan diperbarui otomatis di halaman invoice.' : ' Statusnya diperbarui otomatis di halaman invoice.')],
            ['Apakah harus membuat akun?', 'Tidak perlu. Cukup masukkan ID game dan nomor WhatsApp. Simpan nomor invoice untuk mengecek pesananmu kapan saja.'],
            ['Saya salah memasukkan ID, bagaimana?', 'Item yang sudah terkirim ke ID tujuan tidak bisa ditarik kembali. Selalu periksa ID dan Zone/Server sebelum membayar. Jika masih ragu, hubungi kami sebelum membayar.'],
            ['Pembayaran sudah berhasil tapi item belum masuk?', 'Buka menu Cek Pesanan dan masukkan nomor invoice. Jika status gagal, kami akan mengembalikan dana. Kamu juga bisa menghubungi kami via WhatsApp dengan menyertakan nomor invoice.'],
            ['Metode pembayaran apa saja yang tersedia?', 'Metode yang tampil mengikuti yang aktif di akun Midtrans kami, umumnya QRIS, e-wallet, virtual account bank, dan minimarket.'],
        ] as [$q, $a])
            <details class="glass group px-5 py-4 open:border-violet-400/30">
                <summary class="flex cursor-pointer items-center justify-between gap-4 font-display text-[0.98rem] font-bold text-white">
                    {{ $q }}
                    <x-icon name="chevron" class="chev h-5 w-5 shrink-0 text-slate-400 transition" />
                </summary>
                <p class="mt-3 text-sm leading-relaxed text-slate-400">{{ $a }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- ================= TIM / CREDIT ================= --}}
@if (($team ?? collect())->isNotEmpty())
<section id="tim" class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-24 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-sm font-bold uppercase tracking-widest text-fuchsia-300">Credit</p>
        <h2 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Tim di balik Suki Cell</h2>
        <p class="mt-3 text-sm text-slate-400">Arahkan kursor ke kartu untuk melihat anggotanya.</p>
    </div>
    <div data-team='@json($team)' class="mt-10 min-h-[18rem]">
        <ul data-team-fallback class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($team as $m)
                <li class="glass p-4 text-center"><p class="font-bold text-white">{{ $m['name'] }}</p><p class="text-sm text-slate-400">{{ $m['role'] }}</p></li>
            @endforeach
        </ul>
    </div>
</section>
@endif

{{-- ================= CTA ================= --}}
<section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
    <div class="glass relative overflow-hidden rounded-[1.75rem] border border-violet-400/20 p-8 text-center sm:p-12">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_0%,rgb(124_58_237/0.22),transparent_65%)]"></div>
        <div class="relative">
            <h2 class="text-3xl font-extrabold text-white sm:text-4xl">Siap naik level?</h2>
            <p class="mx-auto mt-3 max-w-lg text-slate-400">Pilih game favoritmu dan selesaikan top up dalam hitungan menit.</p>
            <a href="#games" class="btn btn-neon mt-7">
                Mulai top up <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </div>
</section>

@push('scripts')
<script>
(function () {
    var card = document.querySelector('[data-hero-tilt]');
    if (!card) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    // Efek miring + kilau mengikuti kursor
    if (fine && !reduce) {
        card.addEventListener('pointermove', function (e) {
            var r = card.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
            card.style.transform = 'perspective(1100px) rotateX(' + ((0.5 - y) * 7).toFixed(2) + 'deg) rotateY(' + ((x - 0.5) * 9).toFixed(2) + 'deg) scale(1.015)';
            card.style.setProperty('--gx', (x * 100) + '%');
            card.style.setProperty('--gy', (y * 100) + '%');
        });
        card.addEventListener('pointerleave', function () { card.style.transform = ''; });
    }

    // Slider
    var box = document.getElementById('hero-slides');
    if (!box) return;
    var slides = box.querySelectorAll('.hero-slide');
    if (slides.length < 2) return;
    var dots = card.querySelectorAll('[data-hero-dot]');
    var i = 0, ms = (parseInt(box.dataset.interval, 10) || 4) * 1000, timer = null, hover = false;

    function show(n) {
        slides[i].classList.replace('opacity-100', 'opacity-0');
        i = (n + slides.length) % slides.length;
        slides[i].classList.replace('opacity-0', 'opacity-100');
        dots.forEach(function (d, k) { d.setAttribute('aria-current', k === i ? 'true' : 'false'); });
    }
    function play() {
        stop();
        if (reduce || hover) return;
        timer = setInterval(function () { show(i + 1); }, ms);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }

    var prev = card.querySelector('[data-hero-prev]'), next = card.querySelector('[data-hero-next]');
    if (prev) prev.addEventListener('click', function () { show(i - 1); play(); });
    if (next) next.addEventListener('click', function () { show(i + 1); play(); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.dataset.heroDot, 10)); play(); }); });
    card.addEventListener('mouseenter', function () { hover = true; stop(); });
    card.addEventListener('mouseleave', function () { hover = false; play(); });

    // Geser (swipe) di layar sentuh
    var sx = null;
    card.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    card.addEventListener('touchend', function (e) {
        if (sx === null) return;
        var dx = e.changedTouches[0].clientX - sx; sx = null;
        if (Math.abs(dx) > 40) { show(i + (dx < 0 ? 1 : -1)); play(); }
    });
    play();
})();
</script>
@endpush
@endsection
