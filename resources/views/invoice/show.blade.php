@extends('layouts.app')

@section('title', 'Invoice '.$order->invoice_no.' — '.$site->name())

@php
    $tone = [
        'amber' => ['ring' => 'from-amber-400/30 to-orange-500/10', 'text' => 'text-amber-300', 'icon' => 'clock'],
        'sky' => ['ring' => 'from-sky-400/30 to-cyan-500/10', 'text' => 'text-sky-300', 'icon' => 'bolt'],
        'violet' => ['ring' => 'from-violet-400/30 to-fuchsia-500/10', 'text' => 'text-violet-300', 'icon' => 'bolt'],
        'emerald' => ['ring' => 'from-emerald-400/30 to-teal-500/10', 'text' => 'text-emerald-300', 'icon' => 'check'],
        'rose' => ['ring' => 'from-rose-400/30 to-red-500/10', 'text' => 'text-rose-300', 'icon' => 'x'],
        'slate' => ['ring' => 'from-slate-400/25 to-slate-500/5', 'text' => 'text-slate-300', 'icon' => 'x'],
    ][$order->tone()];

    $headline = [
        'pending_payment' => 'Menunggu pembayaran',
        'paid' => 'Pembayaran diterima',
        'processing' => 'Top up sedang diproses',
        'success' => 'Top up berhasil!',
        'failed' => 'Top up gagal',
        'expired' => 'Pesanan kedaluwarsa',
        'cancelled' => 'Pesanan dibatalkan',
        'refunded' => 'Dana dikembalikan',
    ][$order->status] ?? $order->label();

    $subtext = [
        'pending_payment' => 'Selesaikan pembayaran agar pesananmu langsung diproses.',
        'paid' => 'Terima kasih! Kami sedang menyiapkan pesananmu.',
        'processing' => 'Biasanya selesai dalam hitungan detik hingga beberapa menit. Halaman ini diperbarui otomatis.',
        'success' => 'Item sudah dikirim ke akun game kamu. Selamat bermain!',
        'failed' => 'Maaf, top up tidak dapat diselesaikan. Dana kamu akan dikembalikan — hubungi kami jika butuh bantuan.',
        'expired' => 'Batas waktu pembayaran sudah lewat. Silakan buat pesanan baru.',
        'cancelled' => 'Pembayaran dibatalkan. Silakan buat pesanan baru jika masih ingin top up.',
        'refunded' => 'Dana untuk pesanan ini sudah dikembalikan.',
    ][$order->status] ?? '';

    $manualMode = config('suki.mode') === 'manual';

    // Mode semi/manual: item dikirim admin, jadi setelah dibayar tampilkan centang (bukan loading).
    if (config('suki.mode') !== 'auto' && $order->status === 'paid') {
        $tone['icon'] = 'check';
        $subtext = 'Pembayaran sudah kami terima. Admin akan mengirim item ke akun game kamu, biasanya dalam beberapa menit. Halaman ini otomatis berubah saat selesai.';
    }
    $manualPending = $manualMode && $order->status === 'pending_payment';

    if ($manualPending) {
        $subtext = 'Pesananmu sudah tercatat. Kirim detail pesanan ke admin lewat WhatsApp untuk pembayaran dan proses top up.';
        $waText = "Halo admin {$site->name()}, saya mau order top up:\n"
            ."- Invoice: {$order->invoice_no}\n"
            ."- Game: {$order->game_name}\n"
            .'- ID: '.$order->account_id.($order->zone_id ? " ({$order->zone_id})" : '')."\n"
            .($order->nickname ? "- Nickname: {$order->nickname}\n" : '')
            ."- Item: {$order->product_name}\n"
            .'- Total: Rp '.number_format($order->total, 0, ',', '.')."\n"
            .'Mohon info cara pembayarannya.';
    }

    $paymentLabels = [
        'manual' => 'Manual via WhatsApp',
        'bank_transfer' => 'Transfer Bank / Virtual Account', 'echannel' => 'Mandiri Bill', 'gopay' => 'GoPay',
        'qris' => 'QRIS', 'shopeepay' => 'ShopeePay', 'credit_card' => 'Kartu Kredit/Debit',
        'cstore' => 'Minimarket', 'akulaku' => 'Akulaku PayLater', 'dana' => 'DANA', 'danamon_online' => 'Danamon Online',
    ];

    $steps = [
        ['Pesanan dibuat', true],
        ['Pembayaran', (bool) $order->paid_at],
        ['Diproses', (bool) $order->processing_at || $order->status === 'success'],
        ['Selesai', $order->status === 'success'],
    ];
    $activeIndex = collect($steps)->filter(fn ($s) => $s[1])->count(); // langkah yang sedang berjalan
    $isBad = in_array($order->status, ['failed', 'expired', 'cancelled', 'refunded'], true);
    $payBefore = $manualMode
        ? $order->expires_at
        : $order->created_at->copy()->addMinutes((int) config('suki.payment_expiry_minutes', 60));
@endphp

@section('content')
<div class="mx-auto max-w-3xl px-4 pb-6 pt-10 sm:px-6">

    {{-- Kartu status --}}
    <div class="glass relative overflow-hidden p-8 text-center">
        <div class="absolute inset-x-0 top-0 h-40 bg-gradient-to-b {{ $tone['ring'] }} opacity-80" aria-hidden="true"></div>

        <div class="relative">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-ink-900/80 ring-1 ring-white/15 {{ $tone['text'] }}">
                @if (in_array($order->status, ['paid', 'processing'], true) && $site->auto())
                    <span class="h-9 w-9 animate-spin rounded-full border-[3px] border-current border-t-transparent" role="status" aria-label="Memproses"></span>
                @else
                    <x-icon :name="$tone['icon']" class="h-10 w-10" />
                @endif
            </div>

            <h1 class="mt-5 text-2xl font-extrabold text-white sm:text-3xl" id="status-headline">{{ $headline }}</h1>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-300">{{ $subtext }}</p>

            @if ($order->status === 'success' && $order->supplier_sn)
                <div class="mx-auto mt-5 max-w-sm rounded-xl border border-emerald-400/25 bg-emerald-400/10 px-4 py-3 text-sm">
                    <span class="text-emerald-200/80">Nomor referensi (SN)</span>
                    <p class="mt-0.5 break-all font-mono font-bold text-emerald-200">{{ $order->supplier_sn }}</p>
                </div>
            @endif

            {{-- Aksi --}}
            <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row">
                @if ($manualPending)
                    <a href="{{ $site->waLink($waText) }}" target="_blank" rel="noopener" class="btn btn-neon w-full sm:w-auto !px-8">
                        <x-icon name="chat" class="h-5 w-5" /> Pesan via WhatsApp
                    </a>
                @elseif ($order->isPayable())
                    <button type="button" id="pay-btn" class="btn btn-neon w-full sm:w-auto !px-8">
                        <x-icon name="wallet" class="h-5 w-5" /> Bayar Sekarang
                    </button>
                    @if ($order->payment_url)
                        <a href="{{ $order->payment_url }}" target="_blank" rel="noopener" class="btn btn-ghost w-full sm:w-auto">Buka halaman pembayaran</a>
                    @endif
                @elseif (in_array($order->status, ['expired', 'cancelled'], true) && $order->game)
                    <a href="{{ route('game.show', $order->game) }}" class="btn btn-neon w-full sm:w-auto">Buat pesanan baru</a>
                @elseif ($order->status === 'success' && $order->game)
                    <a href="{{ route('game.show', $order->game) }}" class="btn btn-neon w-full sm:w-auto">Top up lagi</a>
                @endif

                @if ($order->paid_at)
                    <a href="#bantuan" class="btn btn-ghost w-full sm:w-auto">
                        <x-icon name="chat" class="h-4 w-4" /> Hubungi kami
                    </a>
                @endif
            </div>

            @if ($order->status === 'pending_payment')
                <p class="mt-5 text-xs text-slate-400">Bayar sebelum <span class="font-bold text-slate-200">{{ $payBefore->translatedFormat('d M Y, H:i') }}</span></p>
            @endif
        </div>
    </div>

    {{-- Progres --}}
    <ol class="glass mt-5 grid grid-cols-4 gap-2 p-5" aria-label="Progres pesanan">
        @foreach ($steps as $i => [$label, $done])
            @php
                $current = ! $isBad && ! $done && $i === $activeIndex;
                $failedHere = $isBad && $i === $activeIndex;
            @endphp
            <li class="flex flex-col items-center gap-2 text-center">
                <span class="flex h-9 w-9 items-center justify-center rounded-full text-xs font-extrabold
                    {{ $done ? 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white' : ($failedHere ? 'bg-rose-500/20 text-rose-300 ring-1 ring-rose-400/40' : ($current ? 'bg-white/10 text-white ring-1 ring-violet-400/60' : 'bg-white/5 text-slate-500')) }}">
                    @if ($done) <x-icon name="check" class="h-5 w-5" />
                    @elseif ($failedHere) <x-icon name="x" class="h-5 w-5" />
                    @else {{ $i + 1 }} @endif
                </span>
                <span class="text-[0.7rem] font-semibold leading-tight {{ $done || $current ? 'text-white' : 'text-slate-500' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    {{-- Detail pesanan --}}
    <div class="glass mt-5 p-6">
        <h2 class="font-display text-lg font-bold text-white">Detail pesanan</h2>

        <dl class="mt-5 divide-y divide-white/[0.07] text-sm">
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-slate-400">No. invoice</dt>
                <dd class="flex items-center gap-2 font-mono font-bold text-white">
                    {{ $order->invoice_no }}
                    <button type="button" data-copy="{{ $order->invoice_no }}" class="rounded-lg bg-white/5 px-2 py-1 text-xs font-sans font-bold text-slate-300 hover:bg-white/10" aria-label="Salin nomor invoice">
                        <x-icon name="copy" class="h-3.5 w-3.5" />
                    </button>
                </dd>
            </div>
            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Status</dt><dd><x-status-badge :order="$order" /></dd></div>
            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Game</dt><dd class="text-right font-semibold text-white">{{ $order->game_name }}</dd></div>
            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Item</dt><dd class="text-right font-semibold text-white">{{ $order->product_name }}</dd></div>
            <div class="flex justify-between gap-4 py-3">
                <dt class="text-slate-400">Akun tujuan</dt>
                <dd class="text-right font-mono font-semibold text-white">{{ $order->maskedAccount() }}@if ($order->zone_id) <span class="text-slate-400">({{ $order->zone_id }})</span>@endif</dd>
            </div>
            @if ($order->nickname)
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Nickname</dt><dd class="text-right font-semibold text-white">{{ $order->nickname }}</dd></div>
            @endif
            @if ($order->payment_type)
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Metode bayar</dt><dd class="text-right font-semibold text-white">{{ $paymentLabels[$order->payment_type] ?? ucwords(str_replace('_', ' ', $order->payment_type)) }}</dd></div>
            @endif
            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-400">Dibuat</dt><dd class="text-right text-white">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
            <div class="flex items-center justify-between gap-4 py-4">
                <dt class="font-bold text-white">Total</dt>
                <dd class="font-display text-xl font-extrabold gradient-text">@rp($order->total)</dd>
            </div>
        </dl>
    </div>

    @if ($order->paid_at)
        @php $tickets = $order->tickets; @endphp
        <section id="bantuan" class="glass mt-6 scroll-mt-24 p-6">
            <h2 class="font-display text-lg font-bold text-white">Ada masalah dengan pesananmu?</h2>
            <p class="mt-1 text-sm text-slate-400">Misalnya item belum masuk, salah akun, atau ingin refund. Ceritakan di sini, admin akan menghubungi lewat WhatsApp ke nomor yang kamu isi saat membeli.</p>

            @if (session('ticket_ok'))
                <p class="mt-4 rounded-xl border border-emerald-400/30 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-200">{{ session('ticket_ok') }}</p>
            @endif
            @if (session('ticket_error'))
                <p class="mt-4 rounded-xl border border-rose-400/30 bg-rose-400/10 px-4 py-3 text-sm text-rose-200">{{ session('ticket_error') }}</p>
            @endif

            @if ($tickets->count())
                <ul class="mt-4 space-y-3">
                    @foreach ($tickets as $t)
                        <li class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-white">{{ $t->categoryLabel() }}</span>
                                <span class="text-xs font-bold {{ $t->status === 'open' ? 'text-amber-300' : ($t->status === 'replied' ? 'text-sky-300' : 'text-emerald-300') }}">{{ $t->statusLabel() }}</span>
                            </div>
                            <p class="mt-1.5 whitespace-pre-line text-slate-300">{{ $t->message }}</p>
                            @if ($t->admin_reply)
                                <div class="mt-3 rounded-xl border border-violet-400/25 bg-violet-500/10 p-3">
                                    <p class="text-xs font-bold uppercase tracking-wider text-violet-300">Balasan admin</p>
                                    <p class="mt-1 whitespace-pre-line text-slate-100">{{ $t->admin_reply }}</p>
                                </div>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">{{ $t->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($order->status !== 'refunded')
                <form method="POST" action="{{ route('ticket.store', $order->invoice_no) }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="t-category" class="label">JENIS MASALAH</label>
                        <select id="t-category" name="category" class="input" required>
                            <option value="">Pilih…</option>
                            @foreach (\App\Models\Ticket::CATEGORIES as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="mt-1 text-sm text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="t-message" class="label">CERITAKAN MASALAHNYA</label>
                        <textarea id="t-message" name="message" rows="3" maxlength="1000" class="input" placeholder="Contoh: Diamond belum masuk padahal pembayaran sudah berhasil." required>{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-sm text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <button class="btn btn-neon w-full sm:w-auto">Kirim keluhan</button>
                </form>
            @endif
        </section>
    @endif
</div>
@endsection

@push('scripts')
@if ($order->isPayable() && config('suki.payment_ui') === 'custom')
    <script src="{{ $snapJs }}" data-client-key="{{ $clientKey }}"></script>
    <style>
        @keyframes payPop { from { opacity: 0; transform: translateY(24px) scale(.96); } to { opacity: 1; transform: none; } }
        @keyframes payFade { from { opacity: 0; } to { opacity: 1; } }
        #pay-modal.is-open { animation: payFade .2s ease-out; }
        #pay-modal.is-open > .pay-card { animation: payPop .32s cubic-bezier(.2,.9,.3,1.1); }
        #snap-embed { display: flex; justify-content: center; }
        #snap-embed iframe { border: 0; display: block; margin: 0 auto; width: min(100%, 420px) !important; max-width: 100%; border-radius: 1rem; }
        #pay-modal .pay-method:hover { transform: translateY(-1px); }
    </style>

    <div id="pay-modal" class="fixed inset-0 z-[100] hidden items-end justify-center bg-black/80 p-0 backdrop-blur-md sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="pay-title">
        <div class="pay-card relative max-h-[94vh] w-full max-w-lg overflow-y-auto rounded-t-3xl border border-white/10 bg-ink-900 shadow-[0_40px_120px_-20px_rgb(168_85_247/0.75)] sm:rounded-3xl" style="background:#0b0b18">
            {{-- Header --}}
            <div class="relative overflow-hidden px-6 pb-5 pt-6" style="background:linear-gradient(135deg,#6d28d9 0%,#c026d3 55%,#0891b2 100%)">
                <span class="cover-art absolute inset-0 opacity-30"></span>
                <button type="button" id="pay-close" class="absolute right-4 top-4 rounded-full bg-black/25 p-2 text-white/90 transition hover:bg-black/40" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                <p id="pay-title" class="relative text-xs font-bold uppercase tracking-[0.18em] text-white/80">Pembayaran aman</p>
                <p class="relative mt-1 font-display text-3xl font-extrabold text-white">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                <p class="relative mt-1 truncate pr-10 text-sm text-white/85">{{ $order->game_name }} &middot; {{ $order->product_name }}</p>
                <div class="relative mt-4 flex items-center justify-between gap-3 text-xs text-white/90">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-black/25 px-3 py-1.5 font-bold"><x-icon name="clock" class="h-3.5 w-3.5" /> Bayar dalam <span id="pay-countdown" class="font-mono">--:--</span></span>
                    <span class="inline-flex items-center gap-1.5 font-semibold"><x-icon name="lock" class="h-3.5 w-3.5" /> Terenkripsi</span>
                </div>
            </div>

            {{-- Stepper --}}
            <div class="flex items-center gap-2 px-6 pt-5 text-xs font-bold">
                <span id="step-1" class="flex items-center gap-2 text-white"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-violet-500 text-[0.7rem]">1</span> Pilih metode</span>
                <span class="h-px flex-1 bg-white/15"></span>
                <span id="step-2" class="flex items-center gap-2 text-slate-500"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-[0.7rem]">2</span> Bayar</span>
            </div>

            <div class="px-6 pb-6 pt-4">
                <p id="pay-error" class="mb-4 hidden rounded-xl border border-rose-400/30 bg-rose-400/10 px-3 py-2 text-sm text-rose-200"></p>

                {{-- Langkah 1: pilih metode --}}
                <div id="pay-list" class="grid gap-2.5">
                    @foreach ([
                        'qris' => ['QRIS', 'Semua e-wallet & m-banking', 'from-fuchsia-500 to-violet-500', 'QRIS'],
                        'gopay' => ['GoPay', 'Scan atau buka aplikasi Gojek', 'from-cyan-400 to-emerald-500', 'GOPAY'],
                        'shopeepay' => ['ShopeePay', 'Bayar lewat aplikasi Shopee', 'from-orange-500 to-red-500', 'SHOPEE'],
                        'card' => ['Kartu Kredit / Debit', 'Visa, Mastercard, JCB', 'from-slate-500 to-slate-700', 'CARD'],
                        'bca' => ['BCA Virtual Account', 'ATM / m-banking BCA', 'from-sky-500 to-blue-600', 'BCA'],
                        'bni' => ['BNI Virtual Account', 'ATM / m-banking BNI', 'from-orange-400 to-amber-500', 'BNI'],
                        'bri' => ['BRI Virtual Account', 'ATM / BRImo', 'from-blue-500 to-indigo-600', 'BRI'],
                        'permata' => ['Permata Virtual Account', 'ATM / PermataMobile', 'from-emerald-500 to-teal-600', 'PERMATA'],
                        'mandiri' => ['Mandiri Bill', 'Livin\' / ATM Mandiri', 'from-yellow-400 to-blue-600', 'MANDIRI'],
                    ] as $code => [$label, $hint, $grad, $badge])
                        <button type="button" data-method="{{ $code }}" class="pay-method group flex w-full items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.04] p-3 text-left transition hover:border-violet-400/60 hover:bg-white/[0.08] disabled:opacity-50">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br {{ $grad }} text-[0.6rem] font-extrabold tracking-wide text-white shadow-lg">{{ $badge }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-white">{{ $label }}</span>
                                <span class="block truncate text-xs text-slate-400">{{ $hint }}</span>
                            </span>
                            <x-icon name="chevron" class="h-4 w-4 shrink-0 text-slate-500 transition group-hover:translate-x-0.5 group-hover:text-violet-300" />
                        </button>
                    @endforeach
                </div>

                {{-- Memuat --}}
                <div id="pay-loading" class="hidden py-14 text-center">
                    <span class="mx-auto block h-10 w-10 animate-spin rounded-full border-[3px] border-violet-400 border-t-transparent"></span>
                    <p class="mt-4 text-sm text-slate-300">Menyiapkan pembayaran…</p>
                </div>

                {{-- Langkah 2: bayar --}}
                <div id="pay-detail" class="hidden">
                    <p id="pay-method-label" class="mb-3 text-center text-sm font-bold text-violet-300"></p>

                    {{-- Tampilan pembayaran Midtrans di dalam popup ini --}}
                    <div id="pay-embed-wrap" class="hidden overflow-hidden rounded-2xl bg-white p-1">
                        <div id="snap-embed" style="min-height:360px"></div>
                    </div>

                    {{-- Cadangan bila tampilan di atas gagal dimuat --}}
                    <div id="pay-open-wrap" class="hidden text-center">
                        <a id="pay-open" href="#" target="_blank" rel="noopener" class="btn btn-neon w-full"></a>
                    </div>

                    <div id="pay-qr" class="hidden text-center">
                        <img id="pay-qr-img" alt="Kode QRIS" class="mx-auto h-56 w-56 rounded-2xl bg-white p-2">
                    </div>
                    <div id="pay-va" class="mt-3 hidden rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-center">
                        <p id="pay-va-label" class="text-xs font-bold uppercase tracking-wider text-slate-400">Nomor Virtual Account</p>
                        <p id="pay-va-number" class="mt-1 break-all font-mono text-2xl font-extrabold tracking-wider text-white"></p>
                        <button type="button" id="pay-copy" class="btn btn-ghost btn-sm mt-3"><x-icon name="copy" class="h-4 w-4" /> <span>Salin nomor</span></button>
                    </div>
                    <div id="pay-bill" class="mt-3 hidden rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-center text-sm text-slate-300">
                        Kode perusahaan <span id="pay-biller" class="font-mono font-extrabold text-white"></span>
                    </div>

                    <p class="mt-4 flex items-center justify-center gap-2 text-xs text-slate-400">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-400"></span> Menunggu pembayaran, halaman otomatis berubah setelah kamu bayar.
                    </p>
                    <button type="button" id="pay-back" class="btn btn-ghost mt-3 w-full">Ganti metode pembayaran</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const $ = (id) => document.getElementById(id);
            const modal = $('pay-modal');
            const payUrl = @json(route('invoice.pay', $order->invoice_no));
            const statusUrl = @json(route('invoice.status', $order->invoice_no));
            const csrf = @json(csrf_token());
            const deadline = {{ $payBefore->timestamp * 1000 }};
            let current = @json($order->pay_data ?: null);

            const show = (el, on) => el && el.classList.toggle('hidden', !on);
            const err = (msg) => { $('pay-error').textContent = msg || ''; show($('pay-error'), !!msg); };
            const setStep = (n) => {
                $('step-1').className = 'flex items-center gap-2 ' + (n === 1 ? 'text-white' : 'text-slate-400');
                $('step-2').className = 'flex items-center gap-2 ' + (n === 2 ? 'text-white' : 'text-slate-500');
                $('step-1').firstElementChild.className = 'flex h-6 w-6 items-center justify-center rounded-full text-[0.7rem] ' + (n === 1 ? 'bg-violet-500' : 'bg-emerald-500');
                $('step-2').firstElementChild.className = 'flex h-6 w-6 items-center justify-center rounded-full text-[0.7rem] ' + (n === 2 ? 'bg-violet-500' : 'bg-white/10');
            };

            // Hitung mundur batas bayar
            const tick = () => {
                const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                const m = String(Math.floor(left / 60)).padStart(2, '0'), s = String(left % 60).padStart(2, '0');
                $('pay-countdown').textContent = m + ':' + s;
            };
            tick(); setInterval(tick, 1000);

            const finish = async () => {
                try { await fetch(statusUrl + '?force=1', { headers: { Accept: 'application/json' }, cache: 'no-store' }); } catch (e) {}
                window.location.reload();
            };

            const clearEmbed = () => { $('snap-embed').innerHTML = ''; };

            const openModal = () => {
                modal.classList.remove('hidden'); modal.classList.add('flex', 'is-open');
                document.body.style.overflow = 'hidden';
                current && current.method ? renderDetail(current) : showList();
            };
            const closeModal = () => { modal.classList.add('hidden'); modal.classList.remove('flex', 'is-open'); document.body.style.overflow = ''; };

            const showList = () => {
                err(''); clearEmbed(); setStep(1);
                show($('pay-list'), true); show($('pay-detail'), false); show($('pay-loading'), false);
            };

            const renderDetail = (d) => {
                err(''); setStep(2);
                show($('pay-list'), false); show($('pay-loading'), false); show($('pay-detail'), true);
                $('pay-method-label').textContent = d.label || '';

                // 1) Tampilan Midtrans di dalam popup (embed), 2) QR/VA bila ada, 3) tombol tab baru sebagai cadangan
                const token = d.snap_tokens && d.snap_tokens.length ? d.snap_tokens[d.snap_tokens.length - 1] : null;
                let embedded = false;

                if (token && window.snap && typeof window.snap.embed === 'function') {
                    try {
                        show($('pay-embed-wrap'), true);
                        clearEmbed();
                        window.snap.embed(token, {
                            embedId: 'snap-embed',
                            onSuccess: finish, onPending: finish,
                            onError: () => err('Pembayaran gagal diproses. Coba metode lain.'),
                            onClose: () => {},
                        });
                        embedded = true;
                    } catch (e) { show($('pay-embed-wrap'), false); }
                } else {
                    show($('pay-embed-wrap'), false);
                }

                show($('pay-qr'), !embedded && (d.method === 'qris' || d.method === 'gopay') && !!d.qr_url);
                if (d.qr_url) $('pay-qr-img').src = d.qr_url;
                show($('pay-open-wrap'), !embedded && !!d.pay_url);
                if (d.pay_url) { $('pay-open').href = d.pay_url; $('pay-open').textContent = 'Lanjut bayar dengan ' + (d.label || ''); }

                const isBill = d.method === 'mandiri';
                show($('pay-va'), !embedded && !!(d.va || d.bill_key));
                show($('pay-bill'), !embedded && isBill);
                $('pay-va-label').textContent = isBill ? 'Kode pembayaran' : 'Nomor Virtual Account';
                $('pay-va-number').textContent = isBill ? (d.bill_key || '') : (d.va || '');
                $('pay-biller').textContent = d.biller_code || '';
            };

            const choose = async (method) => {
                err('');
                show($('pay-list'), false); show($('pay-loading'), true);
                try {
                    const res = await fetch(payUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ method }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || !json.ok) { showList(); err(json.message || 'Gagal membuat tagihan. Coba lagi.'); return; }
                    if (json.paid) { window.location.reload(); return; }
                    current = json.data;
                    renderDetail(current);
                } catch (e) {
                    showList(); err('Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.');
                }
            };

            const copy = async (text, btn) => {
                try { await navigator.clipboard.writeText(text); } catch (e) {}
                const span = btn.querySelector('span') || btn;
                const old = span.textContent; span.textContent = 'Tersalin!';
                setTimeout(() => span.textContent = old, 1500);
            };

            // Saat popup terbuka di langkah bayar: cek tiap 3 detik, begitu lunas halaman dimuat ulang.
            let watching = false;
            setInterval(async () => {
                if (watching || modal.classList.contains('hidden') || $('pay-detail').classList.contains('hidden')) return;
                watching = true;
                try {
                    const res = await fetch(statusUrl + '?force=1', { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    const data = await res.json();
                    if (data.status !== 'pending_payment') window.location.reload();
                } catch (e) { /* coba lagi */ }
                watching = false;
            }, 3000);

            document.querySelectorAll('.pay-method').forEach(b => b.addEventListener('click', () => choose(b.dataset.method)));
            $('pay-close').addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
            $('pay-back').addEventListener('click', showList);
            $('pay-copy').addEventListener('click', () => copy($('pay-va-number').textContent, $('pay-copy')));
            $('pay-btn')?.addEventListener('click', openModal);

            if (new URLSearchParams(location.search).get('pay') === '1') window.addEventListener('load', () => setTimeout(openModal, 250));
        })();
    </script>
@endif

@if ($order->isPayable() && config('suki.payment_ui') === 'snap')
    <script src="{{ $snapJs }}" data-client-key="{{ $clientKey }}"></script>
    <script>
        (() => {
            const btn = document.getElementById('pay-btn');
            const target = @json(route('invoice.show', $order->invoice_no));
            // Setelah bayar: minta server cek ke Midtrans dulu (tanpa menunggu), baru muat ulang halaman.
            const done = async () => {
                try { await fetch(@json(route('invoice.status', $order->invoice_no)) + '?force=1', { headers: { Accept: 'application/json' }, cache: 'no-store' }); } catch (e) {}
                window.location.href = target;
            };

            const pay = () => {
                if (!window.snap) { sukiAlert('Modul pembayaran belum termuat. Coba muat ulang halaman.', {title: 'Pembayaran belum siap'}); return; }
                if (!@json((bool) $clientKey)) { sukiAlert('MIDTRANS_CLIENT_KEY di .env masih kosong.', {title: 'Konfigurasi belum lengkap'}); return; }
                window.snap.pay(@json($order->snap_token), {
                    onSuccess: done,
                    onPending: done,
                    onError: () => sukiAlert('Pembayaran gagal diproses. Silakan coba lagi.', {title: 'Pembayaran gagal', tone: 'danger'}),
                    onClose: () => {},
                });
            };

            btn?.addEventListener('click', pay);

            // Buka otomatis sekali setelah checkout
            if (new URLSearchParams(location.search).get('pay') === '1') {
                window.addEventListener('load', () => setTimeout(pay, 300));
            }
        })();
    </script>
@endif

@unless ($order->isFinal())
    <script>
        // Perbarui status otomatis
        (() => {
            const current = @json($order->status);
            const url = @json(route('invoice.status', $order->invoice_no));
            const target = @json(route('invoice.show', $order->invoice_no));
            let busy = false;

            const check = async () => {
                if (busy) return;
                busy = true;
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.status !== current) window.location.href = target;
                    }
                } catch (e) { /* abaikan, coba lagi nanti */ }
                busy = false;
            };

            setInterval(() => { if (!document.hidden) check(); }, 5000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
        })();
    </script>
@endunless
@endpush
