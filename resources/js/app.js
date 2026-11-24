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
