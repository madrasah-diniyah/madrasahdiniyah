/* Autocomplete nama siswa. Markup: resources/views/partials/siswa-autocomplete.blade.php */
(function() {
    function init(root) {
        var url = root.dataset.url;
        var input = root.querySelector('[data-ac-input]');
        var hid = root.querySelector('[data-ac-id]');
        var list = root.querySelector('[data-ac-list]');
        var pick = root.querySelector('[data-ac-pick]');
        var info = root.querySelector('[data-ac-info]');
        var kelasSel = root.dataset.kelas ? document.querySelector(root.dataset.kelas) : null;
        var timer = null,
            ctrl = null,
            items = [],
            active = -1;

        function close() { list.classList.remove('open');
            active = -1; }

        function esc(t) { var d = document.createElement('div');
            d.textContent = t; return d.innerHTML; }

        function render(data, emptyMsg) {
            items = data;
            active = -1;
            if (!data.length) { list.innerHTML = '<div class="ac-empty">' + esc(emptyMsg || 'Siswa tidak ditemukan') + '</div>'; } else {
                list.innerHTML = data.map(function(s, i) {
                    return '<div class="ac-item" data-i="' + i + '"><span>' + esc(s.nama) + '</span><small>' + esc(s.kelas) + '</small></div>';
                }).join('');
            }
            list.classList.add('open');
        }

        function load(q, listAll) {
            if (ctrl) ctrl.abort();
            ctrl = window.AbortController ? new AbortController() : null;
            var p = new URLSearchParams();
            p.set('q', q);
            if (kelasSel && kelasSel.value) p.set('kelas_id', kelasSel.value);
            fetch(url + '?' + p.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: ctrl ? ctrl.signal : undefined
                }).then(function(r) { return r.json(); })
                .then(function(d) { render(d, listAll ? 'Belum ada siswa pada kelas ini' : 'Siswa tidak ditemukan'); })
                .catch(function(e) { if (e.name !== 'AbortError') render([], 'Gagal memuat data siswa'); });
        }

        function choose(s) {
            hid.value = s.id;
            input.value = s.nama;
            if (info) info.textContent = 'Dipilih: ' + s.nama + ' — ' + s.kelas;
            close();
            root.dispatchEvent(new CustomEvent('siswa:selected', { detail: s, bubbles: true }));
        }

        input.addEventListener('input', function() {
            hid.value = '';
            if (info) info.textContent = '';
            clearTimeout(timer);
            var q = input.value.trim();
            if (!q) { close(); return; }
            timer = setTimeout(function() { load(q, false); }, 150);
        });

        input.addEventListener('keydown', function(e) {
            var els = list.querySelectorAll('.ac-item');
            if (e.key === 'ArrowDown' && els.length) { e.preventDefault();
                active = Math.min(active + 1, els.length - 1); } else if (e.key === 'ArrowUp' && els.length) { e.preventDefault();
                active = Math.max(active - 1, 0); } else if (e.key === 'Enter' && active >= 0 && items[active]) { e.preventDefault();
                choose(items[active]); return; } else if (e.key === 'Escape') { close(); return; } else return;
            els.forEach(function(el, i) { el.classList.toggle('active', i === active); });
        });

        list.addEventListener('mousedown', function(e) {
            var el = e.target.closest('.ac-item');
            if (el) { e.preventDefault();
                choose(items[+el.dataset.i]); }
        });

        if (pick) pick.addEventListener('click', function() {
            if (kelasSel && !kelasSel.value) { render([], 'Pilih kelas terlebih dahulu'); return; }
            load('', true);
        });

        document.addEventListener('click', function(e) { if (!root.contains(e.target)) close(); });
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-siswa-ac]').forEach(init);
    });
})();