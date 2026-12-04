{{-- Dialog konfirmasi & pemberitahuan bertema (pengganti confirm()/alert() bawaan browser).
     Pakai: <form data-confirm="Pesan" data-confirm-title="Judul" data-confirm-ok="Teks tombol" data-confirm-tone="danger|warn|ok">
     atau dari JS: await sukiConfirm({...}) / sukiAlert('pesan') --}}
<style>
    .sk-dialog { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 1rem; }
    .sk-dialog.is-open { display: flex; }
    .sk-dialog__bg { position: absolute; inset: 0; background: rgba(4, 2, 12, .72); backdrop-filter: blur(6px); opacity: 0; transition: opacity .18s ease; }
    .sk-dialog__card { position: relative; width: 100%; max-width: 26rem; border-radius: 1.25rem; padding: 1.5rem; text-align: center;
        background: linear-gradient(180deg, rgba(30, 20, 56, .96), rgba(14, 9, 30, .98)); border: 1px solid rgba(255, 255, 255, .1);
        box-shadow: 0 30px 80px -20px rgba(0, 0, 0, .8), 0 0 0 1px rgba(139, 92, 246, .12), 0 0 60px -20px var(--sk-glow, rgba(139, 92, 246, .55));
        opacity: 0; transform: translateY(14px) scale(.96); transition: opacity .2s ease, transform .22s cubic-bezier(.2, .9, .3, 1.2); }
    .sk-dialog.is-show .sk-dialog__bg { opacity: 1; }
    .sk-dialog.is-show .sk-dialog__card { opacity: 1; transform: none; }
    .sk-dialog__icon { margin: 0 auto 1rem; display: grid; height: 3.5rem; width: 3.5rem; place-items: center; border-radius: 9999px;
        color: var(--sk-tone, #c4b5fd); background: color-mix(in srgb, var(--sk-tone, #c4b5fd) 14%, transparent);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--sk-tone, #c4b5fd) 40%, transparent); }
    .sk-dialog__title { font-family: var(--font-display, inherit); font-size: 1.125rem; font-weight: 800; color: #fff; }
    .sk-dialog__msg { margin-top: .5rem; font-size: .875rem; line-height: 1.6; color: #a8a3c0; white-space: pre-line; }
    .sk-dialog__actions { margin-top: 1.5rem; display: flex; gap: .75rem; }
    .sk-dialog__actions .btn { flex: 1; }
    .sk-dialog[data-tone="danger"] { --sk-tone: #fb7185; --sk-glow: rgba(244, 63, 94, .45); }
    .sk-dialog[data-tone="warn"] { --sk-tone: #fbbf24; --sk-glow: rgba(245, 158, 11, .4); }
    .sk-dialog[data-tone="ok"] { --sk-tone: #34d399; --sk-glow: rgba(16, 185, 129, .4); }
</style>

<div id="sk-dialog" class="sk-dialog" role="dialog" aria-modal="true" aria-labelledby="sk-dialog-title" aria-describedby="sk-dialog-msg" data-tone="warn" hidden>
    <div class="sk-dialog__bg" data-sk-cancel></div>
    <div class="sk-dialog__card">
        <div class="sk-dialog__icon" id="sk-dialog-icon" aria-hidden="true"></div>
        <h3 class="sk-dialog__title" id="sk-dialog-title"></h3>
        <p class="sk-dialog__msg" id="sk-dialog-msg"></p>
        <div class="sk-dialog__actions">
            <button type="button" class="btn btn-ghost" id="sk-dialog-cancel" data-sk-cancel>Batal</button>
            <button type="button" class="btn btn-neon" id="sk-dialog-ok">Ya, lanjut</button>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('sk-dialog');
    if (!root) return;
    var $ = function (id) { return document.getElementById(id); };
    var ICONS = {
        danger: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v5M14 11v5"/></svg>',
        warn: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>',
        ok: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/></svg>'
    };
    var resolveFn = null, lastFocus = null, closing = null;

    function close(result) {
        root.classList.remove('is-show');
        clearTimeout(closing);
        closing = setTimeout(function () { root.classList.remove('is-open'); root.hidden = true; }, 180);
        document.removeEventListener('keydown', onKey, true);
        if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
        var fn = resolveFn; resolveFn = null;
        if (fn) fn(result);
    }
    function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        if (e.key === 'Tab') {
            var f = [$('sk-dialog-cancel'), $('sk-dialog-ok')].filter(function (b) { return b.offsetParent !== null; });
            if (!f.length) return;
            var i = f.indexOf(document.activeElement);
            e.preventDefault();
            f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
        }
    }

    function open(o) {
        if (resolveFn) close(false);
        o = o || {};
        var tone = o.tone || 'warn';
        root.dataset.tone = tone;
        $('sk-dialog-icon').innerHTML = ICONS[tone] || ICONS.warn;
        $('sk-dialog-title').textContent = o.title || 'Konfirmasi';
        $('sk-dialog-msg').textContent = o.message || '';
        var ok = $('sk-dialog-ok'), cancel = $('sk-dialog-cancel');
        ok.textContent = o.confirmText || 'Ya, lanjut';
        ok.className = 'btn ' + (tone === 'danger' ? 'btn-danger' : 'btn-neon');
        cancel.textContent = o.cancelText || 'Batal';
        cancel.style.display = o.hideCancel ? 'none' : '';
        lastFocus = document.activeElement;
        clearTimeout(closing);
        root.hidden = false; root.classList.add('is-open');
        var focusEl = (!o.hideCancel && tone === 'danger') ? cancel : ok;
        requestAnimationFrame(function () { root.classList.add('is-show'); focusEl.focus(); });
        document.addEventListener('keydown', onKey, true);
        return new Promise(function (res) { resolveFn = res; });
    }

    root.addEventListener('click', function (e) { if (e.target.closest('[data-sk-cancel]')) close(false); });
    $('sk-dialog-ok').addEventListener('click', function () { close(true); });

    window.sukiConfirm = open;
    window.sukiAlert = function (message, o) {
        o = o || {};
        return open({ title: o.title || 'Pemberitahuan', message: message, tone: o.tone || 'warn', confirmText: o.confirmText || 'Mengerti', hideCancel: true });
    };

    // <form data-confirm="..."> -> dialog bertema sebelum dikirim
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
        if (form.dataset.skOk === '1') { form.dataset.skOk = ''; return; }
        e.preventDefault();
        var submitter = e.submitter;
        open({
            title: form.dataset.confirmTitle || 'Konfirmasi',
            message: form.dataset.confirm,
            confirmText: form.dataset.confirmOk || 'Ya, lanjut',
            tone: form.dataset.confirmTone || 'warn'
        }).then(function (yes) {
            if (!yes) return;
            form.dataset.skOk = '1';
            if (form.requestSubmit) { submitter && submitter.form === form ? form.requestSubmit(submitter) : form.requestSubmit(); } else { form.submit(); }
        });
    }, true);
})();
</script>
