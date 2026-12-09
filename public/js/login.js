document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (toggle && passwordInput) {
        toggle.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggle.classList.toggle('active', isHidden);
            toggle.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    if (!root.classList.contains('is-opening')) return;

    const overlay = document.getElementById('opening');
    const logo = document.getElementById('openingLogo');
    const glow = document.getElementById('openingGlow');
    const canvas = document.getElementById('openingCanvas');
    const skipBtn = document.getElementById('openingSkip');
    const page = document.querySelector('.login-page');

    if (!overlay || !logo || !glow || !canvas || !page || !logo.animate) {
        root.classList.remove('is-opening');
        return;
    }

    const T = { delay: 200, fall: 900, bounce: 500, hold: 350, reveal: 1050, end: 2000 };
    const tShatter = T.delay + T.fall + T.bounce + T.hold;
    const tReveal = tShatter + T.reveal;

    const DRAG = 2.2;
    const BUOY = 60;
    const lowEnd = (navigator.hardwareConcurrency || 4) <= 4 || (navigator.deviceMemory || 8) <= 4;

    let finished = false;
    let raf = 0;
    const timers = [];
    const anims = [];
    const later = (fn, ms) => timers.push(setTimeout(fn, ms));
    const rand = (a, b) => a + Math.random() * (b - a);

    page.setAttribute('inert', '');

    function finish() {
        if (finished) return;
        finished = true;
        cancelAnimationFrame(raf);
        timers.forEach(clearTimeout);
        anims.forEach(a => { try { a.cancel(); } catch (e) {} });

        root.classList.remove('is-opening', 'is-revealed', 'is-skipping');
        page.removeAttribute('inert');
        overlay.remove();
        skipBtn && skipBtn.remove();
        document.removeEventListener('keydown', onKey);

        const user = document.getElementById('username');
        if (user && window.matchMedia('(pointer: fine)').matches &&
            (!document.activeElement || document.activeElement === document.body)) {
            user.focus({ preventScroll: true });
        }
    }

    function reveal() {
        if (finished || root.classList.contains('is-revealed')) return;
        root.classList.add('is-revealed');
        page.removeAttribute('inert');
    }

    function skip() {
        if (finished) return;
        cancelAnimationFrame(raf);
        timers.forEach(clearTimeout);
        timers.length = 0;
        root.classList.add('is-skipping');
        reveal();
        later(finish, 320);
    }

    function onKey(e) { if (e.key === 'Escape') skip(); }
    skipBtn && skipBtn.addEventListener('click', skip);
    document.addEventListener('keydown', onKey);

    function logoReady() {
        return new Promise(resolve => {
            if (logo.complete) {
                if (!logo.naturalWidth) return resolve(false);
                return (logo.decode ? logo.decode().catch(() => {}) : Promise.resolve()).then(() => resolve(true));
            }
            logo.addEventListener('load', () => resolve(true), { once: true });
            logo.addEventListener('error', () => resolve(false), { once: true });
            setTimeout(() => resolve(false), 2500);
        });
    }

    function dropLogo() {
        const size = logo.offsetWidth;
        const fromY = -(overlay.clientHeight / 2 + size + 40);
        const total = T.fall + T.bounce;
        const o = T.fall / total;
        const k = n => o + (1 - o) * n;
        const f = (y, rot, sx, sy, offset, easing) => ({
            transform: `translateY(${y}px) rotate(${rot}deg) scale(${sx}, ${sy})`, offset, easing
        });

        anims.push(logo.animate([
            f(fromY, -6, .97, 1.05, 0, 'cubic-bezier(.5,0,.85,.55)'),
            f(0, 0, 1.06, .92, o, 'cubic-bezier(.2,.6,.4,1)'),
            f(-size * .2, 1, .99, 1.02, k(.28), 'cubic-bezier(.5,0,.8,.5)'),
            f(0, 0, 1.025, .975, k(.58), 'cubic-bezier(.2,.6,.4,1)'),
            f(-size * .05, 0, 1, 1, k(.8), 'cubic-bezier(.5,0,.8,.5)'),
            f(0, 0, 1, 1, 1)
        ], { duration: total, delay: T.delay, fill: 'both' }));

        anims.push(glow.animate([
            { opacity: 0, transform: 'scale(.55)' },
            { opacity: .85, transform: 'scale(.95)', offset: .4 },
            { opacity: .55, transform: 'scale(1)' }
        ], { duration: 700, delay: T.delay + T.fall, easing: 'ease-out', fill: 'both' }));
    }

    function buildParticles(size) {
        try {
            const off = document.createElement('canvas');
            off.width = off.height = size;
            const c = off.getContext('2d', { willReadFrequently: true });
            const sc = Math.min(size / logo.naturalWidth, size / logo.naturalHeight);
            const dw = logo.naturalWidth * sc, dh = logo.naturalHeight * sc;
            c.drawImage(logo, (size - dw) / 2, (size - dh) / 2, dw, dh);
            const data = c.getImageData(0, 0, size, size).data;

            const N = lowEnd ? 26 : (size < 130 ? 30 : 36);
            const step = size / N;
            const cell = new Array(N * N);
            const bg = new Uint8Array(N * N);

            for (let gy = 0; gy < N; gy++) {
                for (let gx = 0; gx < N; gx++) {
                    const px = Math.min(size - 1, Math.floor((gx + .5) * step));
                    const py = Math.min(size - 1, Math.floor((gy + .5) * step));
                    const i = (py * size + px) * 4;
                    const r = data[i], g = data[i + 1], b = data[i + 2], a = data[i + 3];
                    const idx = gy * N + gx;
                    cell[idx] = { r, g, b, a, gx, gy };
                    bg[idx] = (a < 50 || (a > 200 && r > 238 && g > 238 && b > 238)) ? 1 : 0;
                }
            }

            const out = new Uint8Array(N * N);
            const q = [];
            const push = i => { if (bg[i] && !out[i]) { out[i] = 1; q.push(i); } };
            for (let k = 0; k < N; k++) { push(k); push((N - 1) * N + k); push(k * N); push(k * N + N - 1); }
            while (q.length) {
                const i = q.pop(), x = i % N, y = (i / N) | 0;
                if (x > 0) push(i - 1);
                if (x < N - 1) push(i + 1);
                if (y > 0) push(i - N);
                if (y < N - 1) push(i + N);
            }

            const S = size / 160;
            const list = [];
            cell.forEach((p, i) => {
                if (out[i] || p.a < 50 || (p.r > 240 && p.g > 240 && p.b > 240)) return;
                const x = (p.gx + .5) * step - size / 2;
                const y = (p.gy + .5) * step - size / 2;
                const dist = Math.hypot(x, y) / (size / 2);
                const ang = dist < .15 ? rand(0, Math.PI * 2) : Math.atan2(y, x) + rand(-.55, .55);
                const speed = rand(150, 470) * S * (.75 + .4 * dist);
                const swirl = rand(-40, 40) * S;
                list.push({
                    x, y,
                    color: `rgb(${p.r},${p.g},${p.b})`,
                    r0: step * .7,
                    r1: rand(.5, 1.3),
                    vx: Math.cos(ang) * speed - Math.sin(ang) * swirl,
                    vy: Math.sin(ang) * speed + Math.cos(ang) * swirl,
                    // menyapu diagonal dari kiri-atas ke kanan-bawah agar terasa "terurai"
                    delay: ((x + y) / (size * 2) + .5) * .22 + rand(0, .08),
                    life: rand(.75, .95),
                    halo: Math.random() < .22
                });
            });

            const max = lowEnd ? 380 : 800;
            while (list.length > max) list.splice((Math.random() * list.length) | 0, 1);
            return list;
        } catch (e) {
            return null;
        }
    }

    function shatter() {
        if (finished) return;
        const size = logo.offsetWidth;
        const cx = overlay.clientWidth / 2;
        const cy = overlay.clientHeight / 2;
        const list = buildParticles(size);

        anims.push(glow.animate([
            { opacity: .55, transform: 'scale(1)' },
            { opacity: 1, transform: 'scale(1.15)', offset: .2 },
            { opacity: 0, transform: 'scale(1.9)' }
        ], { duration: 1100, easing: 'ease-out', fill: 'forwards' }));

        const sh = 'drop-shadow(0 10px 22px rgba(7,92,60,.22))';

        if (!list || !list.length) {

            anims.push(logo.animate([
                { opacity: 1, filter: `${sh} blur(0px) brightness(1)`, transform: 'scale(1)' },
                { opacity: 0, filter: `${sh} blur(10px) brightness(1.3)`, transform: 'scale(1.12)' }
            ], { duration: 900, easing: 'ease-out', fill: 'forwards' }));
            return;
        }

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const W = overlay.clientWidth, H = overlay.clientHeight;
        canvas.width = W * dpr;
        canvas.height = H * dpr;
        const ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        // logo asli memudar cepat saat partikel mengambil alih
        anims.push(logo.animate([
            { opacity: 1, filter: `${sh} blur(0px) brightness(1)` },
            { opacity: 0, filter: `${sh} blur(4px) brightness(1.25)` }
        ], { duration: 320, delay: 60, easing: 'ease-out', fill: 'forwards' }));

        const start = performance.now();
        const TAU = Math.PI * 2;

        const loop = now => {
            if (finished) return;
            const t = (now - start) / 1000;
            ctx.clearRect(0, 0, W, H);
            let alive = false;

            for (let i = 0; i < list.length; i++) {
                const p = list[i];
                const lt = t - p.delay;
                let x, y, r, a;

                if (lt < 0) {
                    x = p.x; y = p.y; r = p.r0; a = 1; alive = true;
                } else if (lt >= p.life) {
                    continue;
                } else {
                    alive = true;
                    const u = lt / p.life;
                    const f = (1 - Math.exp(-DRAG * lt)) / DRAG;
                    x = p.x + p.vx * f;
                    y = p.y + p.vy * f - .5 * BUOY * lt * lt;
                    r = p.r0 + (p.r1 - p.r0) * (1 - (1 - u) * (1 - u));
                    a = u < .3 ? 1 : 1 - Math.pow((u - .3) / .7, 1.4);
                }

                ctx.fillStyle = p.color;
                if (p.halo) {
                    ctx.globalAlpha = a * .2;
                    ctx.beginPath();
                    ctx.arc(cx + x, cy + y, r * 2.8, 0, TAU);
                    ctx.fill();
                }
                ctx.globalAlpha = a;
                ctx.beginPath();
                ctx.arc(cx + x, cy + y, r, 0, TAU);
                ctx.fill();
            }

            if (alive) raf = requestAnimationFrame(loop);
            else ctx.clearRect(0, 0, W, H);
        };
        raf = requestAnimationFrame(loop);
    }

    /* ---------- jalankan urutan ---------- */
    logoReady().then(ok => {
        if (finished) return;
        if (!ok) { finish(); return; }

        dropLogo();
        later(shatter, tShatter);
        later(reveal, tReveal);
        later(finish, tReveal + T.end);
    });
});
