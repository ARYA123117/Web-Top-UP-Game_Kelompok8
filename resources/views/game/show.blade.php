@extends('layouts.app')

@section('title', 'Top Up '.$game->name.' — '.$site->name())
@section('description', 'Top up '.$game->name.' murah, cepat, dan otomatis di '.$site->name().'. Bayar pakai QRIS, e-wallet, atau transfer bank.')

@section('content')
<div class="relative">
    {{-- Latar partikel (resources/js/particles.js) --}}
    <div data-particles="game" class="pointer-events-none fixed inset-0 -z-10 opacity-60" aria-hidden="true"></div>

    {{-- Latar banner dari warna game --}}
    <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[26rem] overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0 opacity-40 blur-3xl" style="background: radial-gradient(60% 80% at 20% 0%, {{ $game->color_from }}, transparent), radial-gradient(60% 80% at 85% 10%, {{ $game->color_to }}, transparent);"></div>
        <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-ink-950 to-transparent"></div>
    </div>

    <div class="mx-auto max-w-7xl px-4 pb-10 pt-8 sm:px-6 lg:px-8">
        <nav class="mb-6 flex items-center gap-2 text-sm text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">Beranda</a>
            <x-icon name="chevron" class="h-3.5 w-3.5" />
            <span class="font-semibold text-white">{{ $game->name }}</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-[22rem_1fr] xl:grid-cols-[24rem_1fr]">

            {{-- ============ Kolom kiri: info game ============ --}}
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="glass overflow-hidden">
                    <div class="relative h-44 overflow-hidden" style="background: linear-gradient(135deg, {{ $game->color_from }}, {{ $game->color_to }});">
                        @if ($game->image_url)
                            <img src="{{ $game->image_url }}" alt="{{ $game->name }}" class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <span class="cover-art absolute inset-0"></span>
                            <span class="absolute -right-3 -top-8 select-none font-display text-[9rem] font-extrabold leading-none text-white/20">{{ $game->initials() }}</span>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                    </div>

                    <div class="p-6">
                        <h1 class="text-2xl font-extrabold text-white">{{ $game->name }}</h1>
                        @if ($game->publisher)
                            <p class="mt-1 text-sm text-slate-400">{{ $game->publisher }}</p>
                        @endif

                        @if ($game->description)
                            <p class="mt-4 text-sm leading-relaxed text-slate-300">{{ $game->description }}</p>
                        @endif

                        <ul class="mt-5 space-y-3 text-sm">
                            <li class="flex items-center gap-3 text-slate-300"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-400/15 text-amber-300"><x-icon name="bolt" class="h-4 w-4" /></span> {{ $site->auto() ? 'Proses otomatis' : 'Diproses admin' }}</li>
                            <li class="flex items-center gap-3 text-slate-300"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-400/15 text-emerald-300"><x-icon name="shield" class="h-4 w-4" /></span> {{ $site->manual() ? 'Konfirmasi via WhatsApp' : 'Pembayaran aman via Midtrans' }}</li>
                            <li class="flex items-center gap-3 text-slate-300"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-400/15 text-cyan-300"><x-icon name="clock" class="h-4 w-4" /></span> Layanan 24 jam</li>
                        </ul>

                        @if ($game->instruction)
                            <details class="mt-6 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3">
                                <summary class="flex cursor-pointer items-center justify-between text-sm font-bold text-white">
                                    Di mana menemukan ID?
                                    <x-icon name="chevron" class="chev h-4 w-4 text-slate-400 transition" />
                                </summary>
                                <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ $game->instruction }}</p>
                            </details>
                        @endif
                    </div>
                </div>
            </aside>

            {{-- ============ Kolom kanan: form top up ============ --}}
            <form id="checkout-form" method="POST" action="{{ route('checkout.store', $game) }}" class="space-y-5">
                @csrf

                @if ($errors->any())
                    <div class="rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4 text-sm text-rose-200" role="alert">
                        <p class="font-bold">Mohon periksa kembali:</p>
                        <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-rose-200/90">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Langkah 1 --}}
                <section class="glass p-6">
                    <h2 class="flex items-center gap-3 font-display text-lg font-bold text-white">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-fuchsia-600 text-sm font-extrabold text-white">1</span>
                        Masukkan data akun
                    </h2>

                    <div class="mt-5 grid gap-4 {{ $game->needsZone() ? 'sm:grid-cols-2' : '' }}">
                        <div>
                            <label for="account_id" class="label">{{ strtoupper($game->id_label) }}</label>
                            <input id="account_id" name="account_id" type="{{ $game->idIsEmail() ? 'email' : 'text' }}" inputmode="{{ $game->idIsEmail() ? 'email' : 'text' }}" autocomplete="off"
                                   value="{{ old('account_id') }}" placeholder="{{ $game->idIsEmail() ? 'contoh: nama@gmail.com' : 'Masukkan '.$game->id_label }}"
                                   class="input" required maxlength="{{ $game->idIsEmail() ? 120 : 40 }}">
                        </div>

                        @if ($game->needsZone())
                            <div>
                                <label for="zone_id" class="label">{{ strtoupper($game->zone_label) }}</label>
                                @if ($game->zone_options)
                                    <select id="zone_id" name="zone_id" class="input" required>
                                        <option value="">Pilih {{ $game->zone_label }}</option>
                                        @foreach ($game->zone_options as $value => $label)
                                            <option value="{{ $value }}" @selected(old('zone_id') == $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input id="zone_id" name="zone_id" type="text" inputmode="numeric" autocomplete="off"
                                           value="{{ old('zone_id') }}" placeholder="{{ $game->zone_label }}"
                                           class="input" required maxlength="30">
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($nickEnabled)
                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <button type="button" id="check-nick" class="btn btn-ghost btn-sm">
                                <x-icon name="search" class="h-4 w-4" /> Cek ID
                            </button>
                            <p id="nick-result" class="min-h-[1.25rem] text-sm font-semibold" role="status" aria-live="polite"></p>
                        </div>
                    @endif

                    <p class="mt-3 flex items-start gap-2 text-xs text-slate-400">
                        <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" />
                        Pastikan ID sudah benar. Item yang sudah terkirim tidak dapat dibatalkan.
                    </p>
                </section>

                {{-- Langkah 2 --}}
                <section class="glass p-6">
                    <h2 class="flex items-center gap-3 font-display text-lg font-bold text-white">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-fuchsia-600 text-sm font-extrabold text-white">2</span>
                        Pilih nominal
                    </h2>

                    @if ($products->isEmpty())
                        <div class="mt-5 rounded-2xl border border-dashed border-white/15 p-8 text-center text-sm text-slate-400">
                            Belum ada nominal yang tersedia untuk game ini. Silakan coba lagi nanti.
                        </div>
                    @else
                        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($products as $product)
                                <label class="group relative cursor-pointer">
                                    <input type="radio" name="product_id" value="{{ $product->id }}"
                                           data-name="{{ $product->name }}" data-price="{{ $product->price }}"
                                           class="peer sr-only" required @checked((string) old('product_id') === (string) $product->id)>
                                    <span class="flex h-full min-h-[5.25rem] flex-col justify-between rounded-2xl border border-white/10 bg-white/[0.04] p-4 transition hover:border-white/30 hover:bg-white/[0.07] peer-checked:border-violet-400 peer-checked:bg-violet-500/15 peer-checked:shadow-[0_14px_40px_-14px_rgb(139_92_246/0.9)] peer-focus-visible:ring-2 peer-focus-visible:ring-violet-400">
                                        <span class="block pr-5 text-sm font-bold leading-snug text-white">{{ $product->name }}</span>
                                        <span class="mt-2 block font-display text-sm font-extrabold gradient-text">@rp($product->price)</span>
                                    </span>
                                    <span class="absolute right-2.5 top-2.5 hidden h-5 w-5 items-center justify-center rounded-full bg-violet-500 text-white peer-checked:flex">
                                        <x-icon name="check" class="h-5 w-5" />
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Langkah 3 --}}
                <section class="glass p-6">
                    <h2 class="flex items-center gap-3 font-display text-lg font-bold text-white">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-fuchsia-600 text-sm font-extrabold text-white">3</span>
                        Kontak
                    </h2>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="contact_whatsapp" class="label">NOMOR WHATSAPP</label>
                            <input id="contact_whatsapp" name="contact_whatsapp" type="tel" inputmode="tel" autocomplete="tel"
                                   value="{{ old('contact_whatsapp') }}" placeholder="08123456789" class="input" required>
                        </div>
                        <div>
                            <label for="contact_email" class="label">EMAIL <span class="font-medium normal-case text-slate-500">(opsional)</span></label>
                            <input id="contact_email" name="contact_email" type="email" autocomplete="email"
                                   value="{{ old('contact_email') }}" placeholder="nama@email.com" class="input">
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Nomor WhatsApp dipakai jika ada kendala pada pesananmu.</p>
                </section>

                {{-- Langkah 4: ringkasan --}}
                <section class="glass border-violet-400/25 p-6">
                    <h2 class="flex items-center gap-3 font-display text-lg font-bold text-white">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-fuchsia-600 text-sm font-extrabold text-white">4</span>
                        Ringkasan & bayar
                    </h2>

                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-slate-400">Game</dt><dd class="text-right font-semibold text-white">{{ $game->name }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-400">Akun tujuan</dt><dd id="sum-account" class="text-right font-semibold text-white">—</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-400">Nominal</dt><dd id="sum-product" class="text-right font-semibold text-white">—</dd></div>
                        <div class="flex items-center justify-between gap-4 border-t border-white/10 pt-4">
                            <dt class="font-bold text-white">Total bayar</dt>
                            <dd id="sum-total" class="font-display text-2xl font-extrabold gradient-text">Rp 0</dd>
                        </div>
                    </dl>

                    <button type="submit" id="submit-btn" class="btn btn-neon mt-6 w-full !py-4 text-base" @disabled($products->isEmpty() || $site->maintenance())>
                        <x-icon name="lock" class="h-5 w-5" />
                        <span id="submit-label">{{ $site->maintenance() ? 'Sedang maintenance' : 'Beli Sekarang' }}</span>
                    </button>

                    <p class="mt-3 text-center text-xs text-slate-500">Dengan melanjutkan, kamu menyetujui bahwa ID tujuan sudah benar.</p>
                </section>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('checkout-form');
        const idInput = document.getElementById('account_id');
        const zoneInput = document.getElementById('zone_id');
        const sumAccount = document.getElementById('sum-account');
        const sumProduct = document.getElementById('sum-product');
        const sumTotal = document.getElementById('sum-total');
        const submitBtn = document.getElementById('submit-btn');
        const submitLabel = document.getElementById('submit-label');
        const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

        const update = () => {
            const id = idInput.value.trim();
            const zone = zoneInput ? (zoneInput.tagName === 'SELECT' ? zoneInput.selectedOptions[0]?.text : zoneInput.value.trim()) : '';
            sumAccount.textContent = id ? (zone && zoneInput.value ? `${id} (${zone})` : id) : '—';

            const picked = form.querySelector('input[name="product_id"]:checked');
            sumProduct.textContent = picked ? picked.dataset.name : '—';
            sumTotal.textContent = picked ? rupiah(picked.dataset.price) : 'Rp 0';
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();

        @if ($nickEnabled)
        // Cek nickname lewat server kita (API key tidak pernah sampai ke browser)
        const checkBtn = document.getElementById('check-nick');
        const nickOut = document.getElementById('nick-result');
        const csrf = form.querySelector('input[name="_token"]').value;
        const showNick = (text, tone) => { nickOut.textContent = text; nickOut.className = 'min-h-[1.25rem] text-sm font-semibold ' + tone; };

        const runCheck = async () => {
            const id = idInput.value.trim();
            const zone = zoneInput ? zoneInput.value.trim() : '';
            if (!id) { showNick('Masukkan ID dulu.', 'text-amber-300'); return; }

            checkBtn.disabled = true;
            showNick('Mengecek…', 'text-slate-400');
            try {
                const res = await fetch(@json(route('game.nickname', $game)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ account_id: id, zone_id: zone }),
                });
                const data = await res.json().catch(() => ({}));

                if (res.status === 429) showNick('Terlalu sering mengecek, tunggu sebentar.', 'text-amber-300');
                else if (res.status === 422) showNick(Object.values(data.errors || {})[0]?.[0] || 'Data tidak valid.', 'text-rose-300');
                else if (data.result === 'found') showNick('✓ ' + data.nickname, 'text-emerald-300');
                else if (data.result === 'not_found') showNick(data.message, 'text-rose-300');
                else showNick(data.message || 'Cek nickname belum tersedia.', 'text-amber-300');
            } catch (e) {
                showNick('Gagal mengecek. Coba lagi.', 'text-amber-300');
            }
            checkBtn.disabled = false;
        };

        checkBtn.addEventListener('click', runCheck);
        [idInput, zoneInput].forEach((el) => el && el.addEventListener('input', () => showNick('', '')));
        @endif

        // Cegah klik ganda saat membuat pembayaran
        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitLabel.textContent = 'Membuat pembayaran…';
        });

        // Jika kembali dari halaman lain (bfcache), pulihkan tombol
        window.addEventListener('pageshow', (e) => {
            if (e.persisted && !{{ $site->maintenance() ? 'true' : 'false' }}) {
                submitBtn.disabled = false;
                submitLabel.textContent = 'Beli Sekarang';
            }
        });
    })();
</script>
@endpush
