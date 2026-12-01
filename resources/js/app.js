// Interaksi ringan tanpa framework

// Menu mobile
document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const target = document.querySelector(button.dataset.navToggle);
        if (!target) return;
        const open = target.classList.toggle('hidden') === false;
        button.setAttribute('aria-expanded', String(open));
    });
});

// Cari + filter kategori game di beranda
(() => {
    const input = document.querySelector('[data-game-search]');
    const chips = document.querySelectorAll('[data-game-filter]');
    const cards = document.querySelectorAll('[data-game-card]');
    const empty = document.querySelector('[data-game-empty]');
    if (!cards.length) return;

    let category = 'all';

    const apply = () => {
        const q = (input?.value || '').trim().toLowerCase();
        let visible = 0;

        cards.forEach((card) => {
            const matchName = !q || card.dataset.name.includes(q);
            const matchCat = category === 'all' || card.dataset.category === category;
            const show = matchName && matchCat;
            card.classList.toggle('hidden', !show);
            if (show) visible++;
        });

        empty?.classList.toggle('hidden', visible > 0);
    };

    input?.addEventListener('input', apply);

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            category = chip.dataset.gameFilter;
            chips.forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
            apply();
        });
    });
})();

// Salin teks (mis. nomor invoice)
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            const original = button.innerHTML;
            button.textContent = 'Tersalin!';
            setTimeout(() => (button.innerHTML = original), 1500);
        } catch (e) {
            /* browser tidak mengizinkan, abaikan */
        }
    });
});

// Latar animasi partikel di landing page (WebGL2, dimuat hanya jika elemennya ada)
(() => {
    const bg = document.querySelector('[data-antigravity]');
    if (!bg) return;

    const small = window.matchMedia('(max-width: 640px)').matches;

    import('./antigravity.js')
        .then(({ mountAntigravity }) => {
            mountAntigravity(bg, {
                colors: ['#7c3aed', '#d946ef', '#22d3ee'],
                count: small ? 450 : 900,
                magnetRadius: 9,
                ringRadius: 7,
                particleSize: small ? 0.75 : 0.9,
                ambient: 0.3,
                clickBurst: false,
                maxDevicePixelRatio: 1.5,
            });
        })
        .catch(() => { /* tanpa WebGL2: latar statis tetap tampil */ });
})();

// Latar partikel (WebGL2) untuk panel admin & halaman top up. Dimuat hanya jika elemennya ada.
(() => {
    const layers = document.querySelectorAll('[data-particles]');
    if (!layers.length) return;

    const small = window.matchMedia('(max-width: 640px)').matches;

    const presets = {
        // Panel admin: tipis supaya tabel & angka tetap nyaman dibaca
        admin: {
            particleColors: ['#a855f7', '#7c3aed', '#22d3ee'],
            particleCount: small ? 70 : 130,
            particleSpread: 10,
            speed: 0.08,
            particleBaseSize: small ? 55 : 70,
            glow: 0.4,
            twinkle: 0.3,
            hoverEffect: 'parallax',
            particleHoverFactor: 0.6,
            clickBurst: false,
            pixelRatio: 1.5,
        },
        // Halaman top up: konstelasi dengan garis penghubung
        game: {
            particleColors: ['#ec4899', '#a855f7', '#7c3aed'],
            particleCount: small ? 90 : 170,
            particleSpread: 10,
            speed: 0.1,
            particleBaseSize: small ? 70 : 90,
            glow: 0.5,
            twinkle: 0.35,
            connections: !small,
            connectionDistance: 120,
            hoverEffect: 'repel',
            particleHoverFactor: 0.8,
            clickBurst: false,
            pixelRatio: 1.5,
        },
    };

    import('./particles.js')
        .then(({ mountParticles }) => {
            layers.forEach((el) => {
                mountParticles(el, presets[el.dataset.particles] || presets.admin);
            });
        })
        .catch(() => { /* tanpa WebGL2: latar statis tetap tampil */ });
})();


// Folder "Cara Order" (React island, dimuat hanya jika ada di halaman)
(() => {
    const el = document.querySelector('[data-order-folder]');
    if (!el) return;
    import('./order-folder.jsx').then((m) => {
        el.querySelector('[data-folder-fallback]')?.remove();
        m.mountOrderFolder(el);
    }).catch(() => {});
})();

// Kartu tim / credit (React island, hanya jika ada di halaman)
(() => {
    const el = document.querySelector('[data-team]');
    if (!el) return;
    import('./team-credit.jsx').then((m) => {
        el.querySelector('[data-team-fallback]')?.remove();
        m.mountTeam(el);
    }).catch(() => {});
})();
