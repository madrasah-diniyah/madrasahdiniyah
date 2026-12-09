// ---------------------------------------------------------------------
// Sidebar (drawer di tablet/HP), tabel responsif, modal
// ---------------------------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const scrim = document.getElementById('scrim');
    const menuToggle = document.getElementById('menuToggle');
    const DESKTOP = window.matchMedia('(min-width: 1025px)');

    function setNav(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        if (scrim) scrim.classList.toggle('show', open);
        document.body.classList.toggle('nav-open', open);
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            menuToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        }
    }

    if (menuToggle) menuToggle.addEventListener('click', () => setNav(!sidebar.classList.contains('open')));
    if (scrim) scrim.addEventListener('click', () => setNav(false));
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (sidebar && sidebar.classList.contains('open')) setNav(false);
        document.querySelectorAll('.modal-backdrop.show').forEach((m) => m.classList.remove('show'));
    });
    // tutup drawer setelah memilih menu & saat layar membesar ke desktop
    if (sidebar) sidebar.querySelectorAll('a[href]').forEach((a) => a.addEventListener('click', () => setNav(false)));
    const onDesktop = (e) => { if (e.matches) setNav(false); };
    if (DESKTOP.addEventListener) DESKTOP.addEventListener('change', onDesktop);
    else if (DESKTOP.addListener) DESKTOP.addListener(onDesktop);

    // Tabel responsif: bungkus agar bisa digeser, dan di HP ubah menjadi kartu
    initResponsiveTables();

    // Generic modal open/close via data attributes
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-open-modal');
            document.getElementById(id)?.classList.add('show');
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-backdrop')?.classList.remove('show');
        });
    });
    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) backdrop.classList.remove('show');
        });
    });

    // Toast (reads from a data element populated by Blade session flash)
    const toastData = document.getElementById('toastData');
    if (toastData && toastData.dataset.message) {
        showToast(toastData.dataset.message);
    }

    // Delete confirmation forms
    document.querySelectorAll('[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm-delete') || 'Yakin ingin menghapus data ini?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // Bulk delete siswa: checkbox pilih-semua + hapus terpilih
    const selectAllSiswa = document.getElementById('selectAllSiswa');
    const bulkDeleteBar = document.getElementById('bulkDeleteBar');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    const bulkDeleteCount = document.getElementById('bulkDeleteCount');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    // Baris yang disembunyikan oleh pencarian tidak ikut terhitung / terpilih
    const getAllChecks = () => Array.from(document.querySelectorAll('.row-check'));
    const getRowChecks = () => getAllChecks().filter((cb) => cb.closest('tr')?.style.display !== 'none');
    const getChecked = () => getRowChecks().filter((cb) => cb.checked);

    function updateBulkDeleteBar() {
        if (!bulkDeleteBar) return;
        const checked = getChecked();
        if (checked.length > 0) {
            bulkDeleteBar.style.display = 'flex';
            if (bulkDeleteCount) bulkDeleteCount.textContent = checked.length;
        } else {
            bulkDeleteBar.style.display = 'none';
        }
        if (selectAllSiswa) {
            const all = getRowChecks();
            selectAllSiswa.checked = all.length > 0 && checked.length === all.length;
            selectAllSiswa.indeterminate = checked.length > 0 && checked.length < all.length;
        }
    }

    getAllChecks().forEach((cb) => cb.addEventListener('change', updateBulkDeleteBar));

    if (selectAllSiswa) {
        selectAllSiswa.addEventListener('change', () => {
            getRowChecks().forEach((cb) => { cb.checked = selectAllSiswa.checked; });
            updateBulkDeleteBar();
        });
    }

    if (bulkDeleteBtn && bulkDeleteForm) {
        bulkDeleteBtn.addEventListener('click', () => {
            const checked = getChecked();
            if (checked.length === 0) return;

            const totalRows = getRowChecks().length;
            const kelasFilter = bulkDeleteBtn.getAttribute('data-kelas-filter');
            let msg = `Yakin ingin menghapus ${checked.length} siswa?`;
            if (checked.length === totalRows && kelasFilter && kelasFilter !== 'Semua') {
                msg = `Yakin ingin menghapus seluruh ${checked.length} siswa dari kelas ${kelasFilter}?`;
            } else if (checked.length === totalRows) {
                msg = `Yakin ingin menghapus seluruh ${checked.length} siswa yang ditampilkan?`;
            }

            if (!confirm(msg)) return;

            bulkDeleteForm.querySelectorAll('input[name="ids[]"]').forEach((el) => el.remove());
            checked.forEach((cb) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                bulkDeleteForm.appendChild(input);
            });
            bulkDeleteForm.submit();
        });
    }

    updateBulkDeleteBar();
});

function showToast(message) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.3 12.3 2.6 2.6 4.8-5.4"/></svg><span>${message}</span>`;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3000);
}


// ---------------------------------------------------------------------
// Tabel responsif
//  - semua tabel dibungkus .table-wrap (bisa digeser bila terlalu lebar)
//  - tabel >= 3 kolom (atau berisi tombol absensi) diberi kelas .rt: pada
//    layar <= 720px tampil sebagai kartu, tiap sel memakai label dari <th>
//  - label diperbarui otomatis jika baris ditambah lewat JavaScript
// ---------------------------------------------------------------------
function initResponsiveTables() {
    function labelRows(table) {
        const labels = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());
        table.querySelectorAll('tbody > tr').forEach((tr) => {
            const cells = Array.from(tr.children).filter((c) => c.tagName === 'TD');
            if (cells.length === 1 && (cells[0].colSpan || 1) > 1) {
                tr.classList.add('rt-empty');
                return;
            }
            let i = 0;
            cells.forEach((td) => {
                const span = td.colSpan || 1;
                const label = span > 1 ? '' : (labels[i] || '');
                i += span;
                td.setAttribute('data-label', label);
                td.classList.toggle('rt-nolabel', label === '');
                const hasActions = !!td.querySelector('.row-actions');
                td.classList.toggle('rt-actions', hasActions);
                if (hasActions) td.classList.add('rt-nolabel');
                const check = td.querySelector('input[type="checkbox"]');
                td.classList.toggle('rt-check', !!check && label === '' && td.children.length === 1);
                td.classList.toggle('rt-block', !hasActions && !!td.querySelector('form, .rombel-row, select, textarea'));
            });
        });
    }

    document.querySelectorAll('table').forEach((table) => {
        if (table.dataset.rt || table.closest('.print-area, [data-no-responsive]')) return;
        table.dataset.rt = '1';

        const inModal = !!table.closest('.modal');
        const cols = table.querySelectorAll('thead th').length;
        const stack = !inModal && (cols >= 3 || !!table.querySelector('.rombel-row'));

        if (cols >= 5) table.classList.add('rt-wide');

        if (!table.parentElement.classList.contains('table-wrap')) {
            const wrap = document.createElement('div');
            wrap.className = 'table-wrap';
            table.parentNode.insertBefore(wrap, table);
            wrap.appendChild(table);
        }

        if (!stack) return;
        table.classList.add('rt');
        labelRows(table);

        const panel = table.closest('.panel');
        if (panel) {
            const only = Array.from(panel.children).every((c) =>
                c === table.parentElement || c.classList.contains('section-title'));
            if (only) panel.classList.add('panel-flat');
        }

        const tbody = table.tBodies[0];
        if (tbody && 'MutationObserver' in window) {
            new MutationObserver(() => labelRows(table)).observe(tbody, { childList: true });
        }
    });
}
