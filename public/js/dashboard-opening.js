/* =====================================================================
   DASHBOARD OPENING ANIMATION
   Logo masuk dari kanan -> terbang melengkung (rotasi ringan) -> tengah atas
   -> mengecil -> mendarat tepat di logo sidebar (di mobile: di tombol menu).
   Elemen dashboard muncul bertahap mengikuti perjalanan logo.
   Tanpa library; hanya jalan jika <html> punya class .is-dash-opening.
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    if (!root.classList.contains('is-dash-opening')) return;

    const real = document.querySelector('.brand-mark img');
    const toggle = document.getElementById('menuToggle');
    const skipBtn = document.getElementById('dashSkip');
    const mobile = window.matchMedia('(max-width: 900px)').matches;
    const targetEl = mobile ? toggle : real;

    if (!real || !targetEl || !targetEl.animate) {
        root.classList.remove('is-dash-opening');
        skipBtn && skipBtn.remove();
        return;
    }

    /* ---------- jadwal kemunculan (detik, dihitung dari awal) ---------- */
    const PLAN = [
        // [selector, jeda awal, selisih antar elemen]
        ['.brand-text', 1.55, 0], // nama madrasah mengikuti logo
        ['.menu > .nav-item', 1.65, .055], // menu satu per satu
        ['.menu-toggle', 1.8, 0],
        ['.topbar .greeting', 1.85, 0], // header
        ['.topbar-right', 1.93, 0],
        ['main > .hero', 2.0, 0],
        ['.account-card', 2.1, 0],
        ['.logout-btn', 2.16, 0],
        ['.stat-card', 2.12, .08], // kartu statistik
        ['main > .section-title', 2.35, 0], // Akses Cepat
        ['.quick-card', 2.4, .06],
        ['.two-col > .panel', 2.7, .09], // tabel
        ['footer.page-note', 3.0, 0] // footer paling akhir
    ];
    const FLY_START = 0.1; // detik
    const FLY_DUR = 1.8; // detik
    const END = 4.0; // detik: bersihkan semua class/style

    let finished = false;
    let fly = null;
    const timers = [];
    const anims = [];
    const marked = [];
    const later = (fn, ms) => timers.push(setTimeout(fn, ms));

    PLAN.forEach(([sel, base, step]) => {
        document.querySelectorAll(sel).forEach((el, i) => {
            el.style.setProperty('--d', (base + i * step).toFixed(3) + 's');
            marked.push(el);
        });
    });

    /* ---------- mendarat: tukar logo terbang dengan logo asli ---------- */
    function land() {
        if (root.classList.contains('dash-landed')) return;
        root.classList.add('dash-landed');
        if (fly) {
            fly.remove();
            fly = null;
        }
        if (finished) return;
        const t = mobile ? toggle : real;
        anims.push(t.animate([
            { transform: 'scale(1)' },
            { transform: 'scale(1.16)', offset: .45 },
            { transform: 'scale(1)' }
        ], { duration: 380, easing: 'ease-out' }));
    }

    function finish() {
        if (finished) return;
        finished = true;
        timers.forEach(clearTimeout);
        anims.forEach(a => { try { a.cancel(); } catch (e) {} });
        if (fly) {
            fly.remove();
            fly = null;
        }
        marked.forEach(el => el.style.removeProperty('--d'));
        root.classList.remove('is-dash-opening', 'is-dash-run', 'is-dash-skipping', 'dash-landed');
        skipBtn && skipBtn.remove();
        document.removeEventListener('keydown', onKey);
    }

    function skip() {
        if (finished) return;
        timers.forEach(clearTimeout);
        timers.length = 0;
        anims.forEach(a => { try { a.cancel(); } catch (e) {} });
        root.classList.add('is-dash-skipping', 'is-dash-run');
        land();
        later(finish, 320);
    }

    function onKey(e) { if (e.key === 'Escape') skip(); }
    skipBtn && skipBtn.addEventListener('click', skip);
    document.addEventListener('keydown', onKey);

    /* ---------- tunggu logo siap ---------- */
    function logoReady() {
        return new Promise(resolve => {
            if (real.complete) {
                if (!real.naturalWidth) return resolve(false);
                return (real.decode ? real.decode().catch(() => {}) : Promise.resolve()).then(() => resolve(true));
            }
            real.addEventListener('load', () => resolve(true), { once: true });
            real.addEventListener('error', () => resolve(false), { once: true });
            setTimeout(() => resolve(false), 2500);
        });
    }

    /* ---------- jalur terbang: spline Catmull-Rom melalui beberapa titik ---------- */
    function spline(pts, u) {
        const n = pts.length - 1;
        const i = Math.min(n - 1, Math.floor(u));
        const t = u - i;
        const p0 = pts[Math.max(0, i - 1)],
            p1 = pts[i],
            p2 = pts[i + 1],
            p3 = pts[Math.min(n, i + 2)];
        return p1.map((_, k) => .5 * (
            2 * p1[k] +
            (-p0[k] + p2[k]) * t +
            (2 * p0[k] - 5 * p1[k] + 4 * p2[k] - p3[k]) * t * t +
            (-p0[k] + 3 * p1[k] - 3 * p2[k] + p3[k]) * t * t * t
        ));
    }

    function startFlight() {
        const vw = window.innerWidth,
            vh = window.innerHeight;
        const S0 = mobile ? 120 : 150; // ukuran awal logo
        const r = targetEl.getBoundingClientRect();
        const tx = r.left + r.width / 2,
            ty = r.top + r.height / 2;
        const tSize = mobile ? 26 : r.width;
        const ratio = tSize / S0;
        const mid = mobile ? vw * .5 : 264 + (vw - 264) / 2; // tengah area konten
        const s3 = ratio + (.92 - ratio) * .35;

        // [x, y, rotasi(deg), skala]
        const pts = [
            [vw + S0 * .8, vh * (mobile ? .30 : .36), 20, 1], // masuk dari luar sisi kanan
            [vw * (mobile ? .72 : .80), vh * (mobile ? .15 : .17), -10, 1.05], // naik melengkung
            [mid, vh * (mobile ? .22 : .27), 8, .92], // melayang di tengah atas
            [tx + (mid - tx) * .35, ty + vh * .12, -5, s3], // mengecil, menuju kiri atas
            [tx, ty, 0, ratio] // mendarat
        ];

        fly = document.createElement('img');
        fly.className = 'dash-fly';
        fly.alt = '';
        fly.src = real.currentSrc || real.src;
        fly.style.setProperty('--s', S0 + 'px');
        document.body.appendChild(fly);

        const N = 90,
            n = pts.length - 1,
            frames = [];
        for (let i = 0; i <= N; i++) {
            const tau = i / N;
            // melambat di awal, di tengah (melayang), dan di akhir (mendarat halus)
            const p = tau - .7 * Math.sin(4 * Math.PI * tau) / (4 * Math.PI);
            const [x, y, rot, sc] = spline(pts, p * n);
            const f = {
                offset: tau,
                transform: `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px) rotate(${rot.toFixed(2)}deg) scale(${Math.max(sc, .05).toFixed(4)})`
            };
            if (mobile && tau > .88) f.opacity = Math.max(0, 1 - (tau - .88) / .12); // melebur ke tombol menu
            frames.push(f);
        }
        anims.push(fly.animate(frames, {
            duration: FLY_DUR * 1000,
            delay: FLY_START * 1000,
            easing: 'linear',
            fill: 'both'
        }));
    }

    /* ---------- jalankan urutan ---------- */
    logoReady().then(ok => {
        if (finished) return;
        root.classList.add('is-dash-run'); // sidebar fade-in + elemen muncul bertahap
        if (!ok) { // logo gagal dimuat: tampil normal tanpa logo terbang
            root.classList.add('dash-landed');
        } else {
            startFlight();
            later(land, (FLY_START + FLY_DUR) * 1000);
        }
        later(finish, END * 1000);
    });
});