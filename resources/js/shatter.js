// Judul "pecah kaca": judul tampil utuh. Klik memecahkan bagian di sekitar klik saja (bentuknya tidak
// bulat, huruf lain tetap utuh), serpihan terlempar lalu terbang kembali dan menyatu lagi.
// Bisa diklik berkali-kali, juga saat serpihan sebelumnya belum kembali.
// Implementasi sendiri (vanilla JS + canvas), bukan komponen React Bits Pro.
export function mountShatter(el, opts = {}) {
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) return { destroy() {} };

    const PAD = 150;
    const rand = (a, b) => a + Math.random() * (b - a);
    const DEBRIS = [...(opts.debris || ['#8b5cf6', '#a78bfa', '#ffffff', '#c4b5fd']), '#e5e7eb', '#9ca3af'];
    const dpr = Math.min(1.5, window.devicePixelRatio || 1);
    const OUT = 480, HOLD = 760, BACK = 560, RET = 110, SETTLE = 800, FADE = 1900;      // ms (pelan & halus)
    const easeOut = (k) => 1 - Math.pow(1 - k, 4);
    // Hermite kubik: gerak satu-lintasan yang mulus (kecepatan tidak pernah nol di tengah jalan -> tidak "berhenti")
    const herm = (p0, p1, m0, m1, u) => { const u2 = u * u, u3 = u2 * u; return (2 * u3 - 3 * u2 + 1) * p0 + (u3 - 2 * u2 + u) * m0 + (-2 * u3 + 3 * u2) * p1 + (u3 - u2) * m1; };
    const PK = 1, HD = 1.16, DC = 620;   // DC = jarak kamera (px) untuk perspektif 3D
    function pathF(t, back0) {
        const D2 = back0 - OUT, v = (HD - PK);
        if (t < OUT) return herm(0, PK, 2.6, v * OUT / D2, t / OUT);
        if (t < back0) return herm(PK, HD, v, v * 0.9, (t - OUT) / D2);
        if (t < back0 + BACK) return herm(HD, 0, v * 0.9 * BACK / D2, -HD * 1.5, (t - back0) / BACK);
        return 0;
    }
    const easeIO = (k) => (k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2);

    let host = null, cv = null, ctx = null, W = 0, H = 0;
    let bursts = [], raf = 0, destroyed = false;
    let textCache = null, textKey = '', dirty = null;

    function ensureHost() {
        const r = el.getBoundingClientRect();
        W = Math.round(r.width); H = Math.round(r.height);
        const parent = el.parentElement;
        if (getComputedStyle(parent).position === 'static') parent.style.position = 'relative';
        if (!host) {
            host = document.createElement('div');
            host.setAttribute('aria-hidden', 'true');
            host.style.cssText = 'position:absolute;pointer-events:none;z-index:3;';
            cv = document.createElement('canvas');
            cv.setAttribute('style', 'position:absolute;left:0;top:0;pointer-events:none;will-change:transform;');
            ctx = cv.getContext('2d', { desynchronized: true });
            host.appendChild(cv);
            parent.insertBefore(host, el.nextSibling);
        }
        host.style.left = (el.offsetLeft - PAD) + 'px';
        host.style.top = (el.offsetTop - PAD) + 'px';
        host.style.width = (W + PAD * 2) + 'px';
        host.style.height = (H + PAD * 2) + 'px';
        const cw = Math.ceil((W + PAD * 2) * dpr), ch = Math.ceil((H + PAD * 2) * dpr);
        if (cv.width !== cw || cv.height !== ch) { cv.width = cw; cv.height = ch; }
        cv.style.width = (W + PAD * 2) + 'px'; cv.style.height = (H + PAD * 2) + 'px';
    }

    // ---------- raster teks (di-cache) ----------
    function rasterText() {
        const c = document.createElement('canvas');
        c.width = Math.ceil(W * dpr); c.height = Math.ceil(H * dpr);
        const g = c.getContext('2d', { willReadFrequently: true });
        g.scale(dpr, dpr);
        const base = el.getBoundingClientRect();
        const tw = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        const rg = document.createRange();
        let n;
        while ((n = tw.nextNode())) {
            const cs = getComputedStyle(n.parentElement);
            const clear = cs.webkitTextFillColor === 'rgba(0, 0, 0, 0)' || cs.color === 'rgba(0, 0, 0, 0)';
            g.font = `${cs.fontStyle} ${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`;
            g.fillStyle = clear ? '#c4b5fd' : (cs.webkitTextFillColor || cs.color);
            g.textBaseline = 'alphabetic';
            const txt = n.textContent;
            for (let i = 0; i < txt.length; i++) {
                if (/\s/.test(txt[i])) continue;
                rg.setStart(n, i); rg.setEnd(n, i + 1);
                const rc = rg.getClientRects()[0];
                if (!rc) continue;
                g.fillText(txt[i], rc.left - base.left, rc.top - base.top + g.measureText(txt[i]).fontBoundingBoxAscent);
            }
        }
        return c;
    }
    function getText() {
        const key = W + 'x' + H + '@' + dpr + el.textContent;
        if (!textCache || key !== textKey) { textCache = rasterText(); textKey = key; }
        return textCache;
    }
    const warm = () => { ensureHost(); getText(); };

    // ---------- lubang di huruf asli (gabungan segitiga serpihan) ----------
    let maskTok = 0;
    function applyMask() {
        const tok = ++maskTok;
        const tris = [];
        for (const b of bursts) if (b.holeOpen) for (const s of b.shards) if (s.kind === 0) tris.push(s.tri);
        if (!tris.length) { el.style.webkitMaskImage = el.style.maskImage = ''; return Promise.resolve(); }
        const B = 60;
        const d = `M${-B} ${-B}H${W + B}V${H + B}H${-B}Z` + tris.map((t) => `M${t[0][0].toFixed(0)} ${t[0][1].toFixed(0)}L${t[1][0].toFixed(0)} ${t[1][1].toFixed(0)}L${t[2][0].toFixed(0)} ${t[2][1].toFixed(0)}Z`).join('');
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${W + B * 2}" height="${H + B * 2}" viewBox="${-B} ${-B} ${W + B * 2} ${H + B * 2}"><path fill="#000" fill-rule="evenodd" d="${d}"/></svg>`;
        const url = `url("data:image/svg+xml;utf8,${encodeURIComponent(svg)}")`;
        // gambar masker di-decode di luar thread utama dulu supaya tidak menahan frame
        const im = new Image();
        im.src = url;
        return (im.decode ? im.decode() : Promise.resolve()).catch(() => {}).then(() => {
            if (tok !== maskTok || destroyed) return;
            const st = el.style;
            st.webkitMaskImage = st.maskImage = url;
            st.webkitMaskRepeat = st.maskRepeat = 'no-repeat';
            st.webkitMaskPosition = st.maskPosition = `${-B}px ${-B}px`;
            st.webkitMaskSize = st.maskSize = `${W + B * 2}px ${H + B * 2}px`;
        });
    }

    const inTri = (p, t) => {
        const s = (a, b, c) => (a[0] - c[0]) * (b[1] - c[1]) - (b[0] - c[0]) * (a[1] - c[1]);
        const d1 = s(p, t[0], t[1]), d2 = s(p, t[1], t[2]), d3 = s(p, t[2], t[0]);
        return !((d1 < 0 || d2 < 0 || d3 < 0) && (d1 > 0 || d2 > 0 || d3 > 0));
    };

    // ---------- pecah di sekitar klik ----------
    function shatterAt(px, py) {
        const fs = parseFloat(getComputedStyle(el).fontSize) || 48;
        const R = Math.max(46, Math.min(130, fs * 1.05));
        const textCv = getText();

        // jari-jari acak per arah -> bentuk pecahan tidak bulat
        const ph = [rand(0, 6.28), rand(0, 6.28), rand(0, 6.28), rand(0, 6.28)];
        const radius = (a) => R * (0.86 + 0.12 * Math.cos(2 * a + ph[0]) + 0.1 * Math.cos(3 * a + ph[1]) + 0.07 * Math.cos(5 * a + ph[2]) + 0.05 * Math.cos(7 * a + ph[3]));

        const rx0 = Math.max(0, Math.floor(px - R * 1.5)), ry0 = Math.max(0, Math.floor(py - R * 1.5));
        const rw = Math.min(W, Math.ceil(px + R * 1.5)) - rx0, rh = Math.min(H, Math.ceil(py + R * 1.5)) - ry0;
        const region = (rw > 0 && rh > 0) ? textCv.getContext('2d').getImageData(Math.floor(rx0 * dpr), Math.floor(ry0 * dpr), Math.ceil(rw * dpr), Math.ceil(rh * dpr)) : null;
        const hit = (X, Y) => {
            if (!region) return false;
            const ix = Math.floor((X - rx0) * dpr), iy = Math.floor((Y - ry0) * dpr);
            return ix >= 0 && iy >= 0 && ix < region.width && iy < region.height && region.data[(iy * region.width + ix) * 4 + 3] > 60;
        };

        // jaring segitiga kecil acak
        const cell = Math.max(11, Math.min(22, fs * 0.22));
        const x0 = px - R * 1.4, y0 = py - R * 1.4, n = Math.ceil((R * 2.8) / cell);
        const pts = [];
        for (let j = 0; j <= n; j++) { pts[j] = []; for (let i = 0; i <= n; i++) pts[j][i] = [x0 + i * cell + rand(-0.38, 0.38) * cell, y0 + j * cell + rand(-0.38, 0.38) * cell]; }
        const tris = [];
        for (let j = 0; j < n; j++) for (let i = 0; i < n; i++) {
            const A = pts[j][i], B = pts[j][i + 1], C = pts[j + 1][i + 1], D = pts[j + 1][i];
            if (Math.random() < 0.5) tris.push([A, B, C], [A, C, D]); else tris.push([A, B, D], [B, C, D]);
        }
        const taken = [];
        for (const b of bursts) if (b.holeOpen) for (const s of b.shards) if (s.kind === 0) taken.push(s.tri);

        const shards = [];
        for (const tri of tris) {
            const mx = (tri[0][0] + tri[1][0] + tri[2][0]) / 3, my = (tri[0][1] + tri[1][1] + tri[2][1]) / 3;
            if (Math.hypot(mx - px, my - py) > radius(Math.atan2(my - py, mx - px))) continue;     // di luar bentuk pecahan
            if (mx < 0 || my < 0 || mx > W || my > H) continue;
            if (taken.some((t) => inTri([mx, my], t))) continue;                                    // sudah terbang
            if (!(hit(mx, my) || tri.some((p) => hit((p[0] + mx) / 2, (p[1] + my) / 2)))) continue; // tidak menutup huruf
            const xs = tri.map((p) => p[0]), ys = tri.map((p) => p[1]);
            const bx = Math.floor(Math.min(...xs)) - 1, by = Math.floor(Math.min(...ys)) - 1;
            const bw = Math.ceil(Math.max(...xs)) + 1 - bx, bh = Math.ceil(Math.max(...ys)) + 1 - by;
            const sp = document.createElement('canvas');
            sp.width = Math.ceil(bw * dpr); sp.height = Math.ceil(bh * dpr);
            const g = sp.getContext('2d');
            g.beginPath();
            tri.forEach((p, i) => { const X = (p[0] - bx) * dpr, Y = (p[1] - by) * dpr; i ? g.lineTo(X, Y) : g.moveTo(X, Y); });
            g.closePath(); g.clip();
            g.drawImage(textCv, -bx * dpr, -by * dpr);
            const cx = (tri[0][0] + tri[1][0] + tri[2][0]) / 3, cy = (tri[0][1] + tri[1][1] + tri[2][1]) / 3;
            let dx = cx - px, dy = cy - py; const dd = Math.hypot(dx, dy) || 1; dx /= dd; dy /= dd;
            const ang = Math.atan2(dy, dx) + rand(-0.55, 0.55), dist = R * rand(0.7, 1.7);
            const tx = cx + Math.cos(ang) * dist, ty = cy + Math.sin(ang) * dist + rand(-8, 14), drift = rand(8, 26);
            shards.push({
                kind: 0, tri, sp, w: bw, h: bh, bx, by, ox: cx, oy: cy, tx, ty, rel: tri.map((p) => [p[0] - cx, p[1] - cy]), src: tri.map((p) => [p[0] - bx, p[1] - by]),
                zt: rand(0, 0.2) * DC, ax: rand(-1.5, 1.5), ay: rand(-1.5, 1.5), az: rand(-3, 3), px, py,
                hx: tx + Math.cos(ang) * drift, hy: ty + Math.sin(ang) * drift + drift * 0.3,
                dz: rand(0.25, 0.95), fp: rand(0, 6.28), spin: rand(-7, 7), a: Math.random() < 0.25 ? rand(0.8, 0.95) : 1, ret: rand(0, RET), sh: rand(0.9, 0.99), gap: rand(0.05, 0.15), jit: rand(-0.1, 0.1),
            });
        }
        if (!shards.length) return;
        // serpihan kecil berwarna (tidak kembali)
        for (let i = 0; i < 26; i++) {
            const a = rand(0, Math.PI * 2), rr = rand(0, R * 0.6), sz = rand(4, 10), gr = rand(0.2, 0.9);
            const ox = px + Math.cos(a) * rr, oy = py + Math.sin(a) * rr, dist = R * rand(0.8, 2);
            shards.push({ kind: 1, ox, oy, tx: ox + Math.cos(a) * dist, ty: oy + Math.sin(a) * dist + rand(0, 30), sz, spin: rand(-9, 9),
                color: i % 3 === 0 ? '#8b5cf6' : (i % 3 === 1 ? '#f1ece0' : '#cfc9bd'), gr, dur: rand(900, 1500), tri: [rand(0, 1), rand(0.6, 1), rand(0.2, 0.7)] });
        }
        // retakan yang muncul di huruf setelah serpihan kembali (mengikuti garis pecah, hanya di atas huruf)
        const T = shards.filter((q) => q.kind === 0).map((q) => q.tri);
        let X0 = 1e9, Y0 = 1e9, X1 = -1e9, Y1 = -1e9;
        T.forEach((t) => t.forEach((p) => { X0 = Math.min(X0, p[0]); Y0 = Math.min(Y0, p[1]); X1 = Math.max(X1, p[0]); Y1 = Math.max(Y1, p[1]); }));
        X0 = Math.floor(X0) - 2; Y0 = Math.floor(Y0) - 2;
        const cw = Math.ceil(X1) + 2 - X0, ch = Math.ceil(Y1) + 2 - Y0;
        const mk = (draw) => {
            const c = document.createElement('canvas');
            c.width = Math.ceil(cw * dpr); c.height = Math.ceil(ch * dpr);
            const g = c.getContext('2d');
            g.scale(dpr, dpr); g.lineCap = 'round'; g.lineJoin = 'round';
            draw(g);
            g.globalCompositeOperation = 'destination-in';
            g.setTransform(1, 0, 0, 1, 0, 0);
            g.drawImage(textCv, -X0 * dpr, -Y0 * dpr);
            return c;
        };
        // graf titik-titik jaring -> retakan utama = jalur bergerigi yang menembus beberapa serpihan
        const adj = new Map();
        for (const t of T) for (let e = 0; e < 3; e++) {
            const p = t[e], q = t[(e + 1) % 3];
            if (!adj.has(p)) adj.set(p, new Set()); if (!adj.has(q)) adj.set(q, new Set());
            adj.get(p).add(q); adj.get(q).add(p);
        }
        const verts = [...adj.keys()];
        const mains = [];
        const nMain = Math.max(5, Math.round(T.length / 22));
        for (let k = 0; k < nMain; k++) {
            let cur = verts[(Math.random() * verts.length) | 0], prev = null, dir = null;
            const line = [cur], len = 4 + ((Math.random() * 7) | 0);
            for (let i = 0; i < len; i++) {
                const nb = [...adj.get(cur)].filter((v) => v !== prev);
                if (!nb.length) break;
                let best = null, bs = -9;
                for (const v of nb) {
                    const dx = v[0] - cur[0], dy = v[1] - cur[1], d = Math.hypot(dx, dy) || 1;
                    const sc = (dir ? (dx * dir[0] + dy * dir[1]) / d : 0) + Math.random() * 0.9;
                    if (sc > bs) { bs = sc; best = v; }
                }
                dir = [best[0] - cur[0], best[1] - cur[1]]; prev = cur; cur = best; line.push(cur);
            }
            mains.push(line);
        }
        const hair = mk((g) => {
            g.beginPath();
            for (const t of T) for (let e = 0; e < 3; e++) {
                if (Math.random() > 0.5) continue;
                const p = t[e], q = t[(e + 1) % 3];
                g.moveTo(p[0] - X0, p[1] - Y0); g.lineTo((p[0] + q[0]) / 2 - X0 + rand(-1, 1), (p[1] + q[1]) / 2 - Y0 + rand(-1, 1)); g.lineTo(q[0] - X0, q[1] - Y0);
            }
            g.strokeStyle = 'rgba(0,0,0,.55)'; g.lineWidth = 0.8; g.stroke();
        });
        const crack = mk((g) => {
            for (const line of mains) {
                g.beginPath();
                line.forEach((p, i) => { const X = p[0] - X0 + rand(-1, 1), Y = p[1] - Y0 + rand(-1, 1); i ? g.lineTo(X, Y) : g.moveTo(X, Y); });
                g.strokeStyle = '#000'; g.lineWidth = rand(1.6, 3); g.stroke();
            }
        });
        const maxEnd = OUT + HOLD + RET + BACK + SETTLE;
        const burst = { shards, t0: 0, pending: true, holeOpen: true, crack, cx: X0, cy: Y0, cw, ch, maxEnd, hair, lock: maxEnd - SETTLE - 120, crackEnd: maxEnd + FADE };
        bursts.push(burst);
        applyMask().then(() => {
            if (destroyed) return;
            burst.pending = false; burst.t0 = performance.now();
            window.__shatterBusy = true;
            if (!raf) raf = requestAnimationFrame(frame);
        });
    }

    function frame(now) {
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        if (dirty) ctx.clearRect(dirty[0], dirty[1], dirty[2] - dirty[0], dirty[3] - dirty[1]);
        dirty = null;
        let removed = false;
        const mark = (x, y, w) => { const X = (x + PAD) * dpr, Y = (y + PAD) * dpr, m = (w + 4) * dpr; if (!dirty) dirty = [X - m, Y - m, X + m, Y + m]; else { dirty[0] = Math.min(dirty[0], X - m); dirty[1] = Math.min(dirty[1], Y - m); dirty[2] = Math.max(dirty[2], X + m); dirty[3] = Math.max(dirty[3], Y + m); } };
        bursts = bursts.filter((b) => {
            if (b.pending) return true;
            const t = Math.max(0, now - b.t0);
            let alive = t < 300 || t < b.crackEnd;
            if (b.holeOpen && t > b.maxEnd) { b.holeOpen = false; removed = true; }
            for (const s of b.shards) {
                let x, y, rot = 0, al = 1;
                if (s.kind === 1) {
                    const k = t / s.dur;
                    if (k >= 1) continue;
                    alive = true;
                    const e = easeOut(k);
                    x = s.ox + (s.tx - s.ox) * e; y = s.oy + (s.ty - s.oy) * e; rot = s.spin * e;
                    ctx.globalAlpha = 1 - k * k; ctx.fillStyle = s.color;
                    ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.translate(x + PAD, y + PAD); ctx.rotate(rot);
                    mark(x, y, s.sz * 1.5); const gz = 1 + s.gr * e; ctx.scale(gz, gz); ctx.beginPath(); ctx.moveTo(-s.sz * s.tri[0], -s.sz / 2); ctx.lineTo(s.sz * s.tri[1], 0); ctx.lineTo(-s.sz * s.tri[2], s.sz / 2); ctx.closePath(); ctx.fill();
                    continue;
                }
                const back0 = OUT + HOLD + s.ret, arrive = back0 + BACK;
                if (t >= arrive + SETTLE) continue;
                alive = true;
                let Fv = 0, gs = 1, jr = 0, alp;
                if (t < arrive) {
                    Fv = pathF(t, back0);
                    alp = t < back0 ? s.a : s.a + (s.sh - s.a) * ((t - back0) / BACK);
                } else {                                    // baru mendarat: celah gelap lalu merapat
                    const e = easeOut((t - arrive) / SETTLE);
                    gs = 1 - s.gap * (1 - e); jr = s.jit * (1 - e);
                    alp = s.sh + (1 - s.sh) * e;
                }
                // pose 3D: putar di tiga sumbu, geser ke arah kamera, lalu proyeksi perspektif
                const rx = s.ax * Fv, ry = s.ay * Fv, rz = s.az * Fv + jr;
                const cX = Math.cos(rx), sX = Math.sin(rx), cY = Math.cos(ry), sY = Math.sin(ry), cZ = Math.cos(rz), sZ = Math.sin(rz);
                const bxp = s.ox + (s.tx - s.ox) * Fv, byp = s.oy + (s.ty - s.oy) * Fv, bz = s.zt * Math.min(Fv, 1.1);
                const D = [];
                let mnx = 1e9, mny = 1e9, mxx = -1e9, mxy = -1e9;
                for (let i = 0; i < 3; i++) {
                    const vx = s.rel[i][0] * gs, vy = s.rel[i][1] * gs;
                    const y1 = vy * cX, z1 = vy * sX;
                    const x2 = vx * cY + z1 * sY, z2 = -vx * sY + z1 * cY;
                    const x3 = x2 * cZ - y1 * sZ, y3 = x2 * sZ + y1 * cZ;
                    const k = DC / Math.max(60, DC - (z2 + bz));
                    const X = s.px + (bxp + x3 - s.px) * k, Y = s.py + (byp + y3 - s.py) * k;
                    D.push([X + PAD, Y + PAD]);
                    mnx = Math.min(mnx, X); mxx = Math.max(mxx, X); mny = Math.min(mny, Y); mxy = Math.max(mxy, Y);
                }
                const S0 = s.src[0], S1 = s.src[1], S2 = s.src[2];
                const det = (S1[0] - S0[0]) * (S2[1] - S0[1]) - (S2[0] - S0[0]) * (S1[1] - S0[1]);
                if (Math.abs(det) < 1e-6) continue;
                const ea = ((D[1][0] - D[0][0]) * (S2[1] - S0[1]) - (D[2][0] - D[0][0]) * (S1[1] - S0[1])) / det;
                const ec = ((D[2][0] - D[0][0]) * (S1[0] - S0[0]) - (D[1][0] - D[0][0]) * (S2[0] - S0[0])) / det;
                const eb = ((D[1][1] - D[0][1]) * (S2[1] - S0[1]) - (D[2][1] - D[0][1]) * (S1[1] - S0[1])) / det;
                const ed = ((D[2][1] - D[0][1]) * (S1[0] - S0[0]) - (D[1][1] - D[0][1]) * (S2[0] - S0[0])) / det;
                const ee = D[0][0] - ea * S0[0] - ec * S0[1], ef = D[0][1] - eb * S0[0] - ed * S0[1];
                const nz = cX * cY;                                   // menghadap kamera atau membelakangi
                let img = s.sp;
                if (nz < -0.3) {                                       // sisi belakang berwarna ungu
                    if (!s.spB) {
                        s.spB = document.createElement('canvas'); s.spB.width = s.sp.width; s.spB.height = s.sp.height;
                        const g = s.spB.getContext('2d'); g.scale(dpr, dpr); g.fillStyle = '#7b5cff'; g.beginPath();
                        s.src.forEach((p, i) => (i ? g.lineTo(p[0], p[1]) : g.moveTo(p[0], p[1]))); g.closePath(); g.fill();
                    }
                    img = s.spB;
                }
                mark((mnx + mxx) / 2, (mny + mxy) / 2, Math.max(mxx - mnx, mxy - mny) * 0.75 + 4);
                ctx.globalAlpha = Math.min(1, alp * (0.82 + 0.18 * Math.abs(nz)));
                ctx.setTransform(dpr * ea, dpr * eb, dpr * ec, dpr * ed, dpr * ee, dpr * ef);
                ctx.drawImage(img, 0, 0, s.w, s.h);
            }
            if (t > b.lock && t < b.crackEnd) {
                const rise = Math.min(1, (t - b.lock) / 260), fade = t > b.maxEnd ? Math.max(0, 1 - (t - b.maxEnd) / FADE) : 1;
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                ctx.globalAlpha = rise * fade * fade * fade;
                ctx.drawImage(b.hair, b.cx + PAD, b.cy + PAD, b.cw, b.ch);
                ctx.globalAlpha = rise * fade;
                ctx.drawImage(b.crack, b.cx + PAD, b.cy + PAD, b.cw, b.ch);
                mark(b.cx + b.cw / 2, b.cy + b.ch / 2, Math.max(b.cw, b.ch));
                ctx.globalAlpha = 1;
            }
            if (!alive) removed = true;
            return alive;
        });
        ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.globalAlpha = 1;
        if (removed) applyMask();
        raf = bursts.length ? requestAnimationFrame(frame) : 0;
        if (!bursts.length) window.__shatterBusy = false;
    }

    // ---------- input ----------
    const onClick = (e) => {
        ensureHost();
        const r = el.getBoundingClientRect();
        const x = e.clientX - r.left, y = e.clientY - r.top;
        // klik di bagian yang sudah pecah/terbang: abaikan, biar serpihannya kembali dulu
        for (const b of bursts) if (b.holeOpen) for (const sh of b.shards) if (sh.kind === 0 && inTri([x, y], sh.tri)) return;
        shatterAt(x, y);
    };

    el.style.cursor = 'pointer';
    el.addEventListener('pointerenter', warm);
    el.addEventListener('click', onClick);

    const ro = new ResizeObserver(() => { if (!bursts.length && host) ensureHost(); });
    ro.observe(el);
    (document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(() => { if (!destroyed) { textCache = null; ensureHost(); } });

    return {
        destroy() {
            destroyed = true; cancelAnimationFrame(raf); ro.disconnect();
            el.removeEventListener('pointerenter', warm); el.removeEventListener('click', onClick);
            bursts = []; window.__shatterBusy = false; applyMask(); el.style.cursor = ''; if (host) host.remove();
        },
    };
}
