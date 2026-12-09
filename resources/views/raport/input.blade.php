@extends('layouts.app')

@section('title', 'Raport')
@section('greet-title', 'Raport')
@section('greet-sub', 'Kelola nilai dan data raport santri.')

@section('content')
  <div class="page-header">
    <div><h2>Raport</h2><p>Masukkan nilai raport untuk setiap mata pelajaran.</p></div>
  </div>

  <div class="tabs tabs-split">
    <div class="tabs-group">
      <a href="{{ route('raport.input') }}" class="tab-btn active">Input Nilai</a>
      <a href="{{ route('raport.data') }}" class="tab-btn">Data Raport</a>
    </div>
    <button class="btn btn-outline" type="button" data-open-modal="modalImportNilai">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4"/><path d="m7 9 5-5 5 5"/><path d="M5 17v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2"/></svg>Import Excel
    </button>
  </div>

  @if (session('import_errors'))
    <div style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:14px 18px;border-radius:12px;margin-bottom:18px;">
      <strong>{{ count(session('import_errors')) }} catatan saat import nilai:</strong>
      <ul style="margin:8px 0 0 18px;padding:0;">
        @foreach (session('import_errors') as $err)
          <li style="margin-bottom:4px;">{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

    <div class="panel pad-all" style="margin-bottom:14px;">
    <div class="field full">
      <label>Cari Nama Siswa</label>
      <form id="cariSiswaRaport" onsubmit="return false;">
        @include('partials.siswa-autocomplete', ['pilihLabel' => 'Cari Semua', 'siswaId' => $selectedId])
      </form>
      <small style="color:var(--text-soft);">Ketik sebagian nama (misal &ldquo;na&rdquo;). Kelas tiap siswa ditampilkan agar tidak salah pilih.</small>
    </div>
  </div>
  <script>
    document.getElementById('cariSiswaRaport').addEventListener('siswa:selected', function (e) {
      window.location.href = "{{ route('raport.input') }}?siswa_id=" + encodeURIComponent(e.detail.id);
    });
  </script>
  <div class="panel pad-all">

    {{-- 1. Pilih Kelas (kartu) --}}
    <div class="field full kelas-picker">
      <label id="kelasLabel">{{ ! empty($kelasLocked) ? 'Kelas Anda' : 'Pilih Kelas' }}</label>
      <div class="kelas-grid" role="radiogroup" aria-labelledby="kelasLabel">
        @foreach ($kelasList as $k)
          <button type="button"
                  class="kelas-card {{ $selectedKelas === $k ? 'active' : '' }}"
                  data-kelas="{{ $k }}" role="radio"
                  aria-checked="{{ $selectedKelas === $k ? 'true' : 'false' }}">
            <span class="kelas-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.2C4 4.5 4.6 4 5.3 4H11a2 2 0 0 1 2 2v14a1.6 1.6 0 0 0-1.6-1.6H4Z"/><path d="M20 5.2c0-.7-.6-1.2-1.3-1.2H13a2 2 0 0 0-2 2v14a1.6 1.6 0 0 1 1.6-1.6H20Z"/></svg>
            </span>
            <span class="kelas-info">
              <span class="kelas-name">{{ $k }}</span>
              <span class="kelas-count">{{ $jumlahKelas[$k] ?? 0 }} siswa</span>
            </span>
            <span class="kelas-check">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </span>
          </button>
        @endforeach
      </div>
    </div>

    {{-- Kelas terpilih --}}
    <div class="kelas-banner {{ $selectedKelas ? '' : '' }}" id="kelasBanner" {{ $selectedKelas ? '' : 'hidden' }}>
      <span class="kelas-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.2C4 4.5 4.6 4 5.3 4H11a2 2 0 0 1 2 2v14a1.6 1.6 0 0 0-1.6-1.6H4Z"/><path d="M20 5.2c0-.7-.6-1.2-1.3-1.2H13a2 2 0 0 0-2 2v14a1.6 1.6 0 0 1 1.6-1.6H20Z"/></svg>
      </span>
      <div>
        <div class="kelas-banner-name" id="kelasBannerName">{{ $selectedKelas ? 'Kelas '.$selectedKelas : '' }}</div>
        <div class="kelas-banner-sub" id="kelasBannerSub">{{ $selectedKelas ? ($jumlahKelas[$selectedKelas] ?? 0).' siswa · '.count($kitabList).' kitab' : '' }}</div>
      </div>
    </div>

    {{-- Rombel (A / B) --}}
    <div class="rombel-picker" id="rombelPicker" {{ $selectedKelas ? '' : 'hidden' }}>
      <span class="rombel-label">Pilih Rombel</span>
      <div class="rombel-row" role="radiogroup" aria-label="Rombel">
        <button type="button" class="rombel-btn {{ $selectedRombel === '' ? 'active' : '' }}" data-rombel="">Semua <small>{{ $jumlahRombelKelas['all'] }}</small></button>
        @foreach (\App\Models\Siswa::rombelTersedia() as $r)
          <button type="button" class="rombel-btn {{ $selectedRombel === $r ? 'active' : '' }}" data-rombel="{{ $r }}">{{ $r }} <small>{{ $jumlahRombelKelas[$r] ?? 0 }}</small></button>
        @endforeach
      </div>
    </div>

    {{-- 2. Pilih Siswa (aktif setelah kelas dipilih) --}}
    <div class="form-grid" style="margin-bottom:16px;">
      <div class="field full siswa-field" id="siswaField">
        <label for="siswaSelect">Pilih Siswa</label>
        <select id="siswaSelect" autocomplete="off" {{ $selectedKelas && count($siswaKelas) ? '' : 'disabled' }}>
          @if (! $selectedKelas)
            <option value="">Silakan pilih kelas terlebih dahulu</option>
          @elseif (count($siswaKelas) === 0)
            <option value="">Belum ada siswa aktif di kelas ini</option>
          @else
            <option value="" disabled {{ $selectedId ? '' : 'selected' }}>Pilih siswa...</option>
            @foreach ($siswaKelas as $s)
              <option value="{{ $s['id'] }}" {{ $selectedId === $s['id'] ? 'selected' : '' }}>{{ $s['nama'] }} — {{ $selectedKelas }}{{ ! empty($s['rombel']) ? ' '.$s['rombel'] : '' }}</option>
            @endforeach
          @endif
        </select>
      </div>
    </div>

    {{-- 3. Input nilai (tampilan tetap seperti semula) --}}
    <form method="POST" action="{{ route('raport.input.store') }}" id="nilaiForm" class="{{ $selectedId ? '' : 'nilai-locked' }}">
      @csrf
      <input type="hidden" name="siswa_id" id="siswaIdInput" value="{{ $selectedId }}">
      <table>
        <thead><tr><th>Nama Kitab</th><th style="width:160px;">Nilai (0-100)</th></tr></thead>
        <tbody id="kitabBody">
          @forelse ($kitabList as $i => $kitab)
            <tr>
              <td class="student-name">{{ $kitab }}</td>
              <td>
                <input type="number" min="0" max="100" name="nilai[{{ $i }}]" class="nilai-input"
                       data-kitab="{{ $kitab }}" autocomplete="off" {{ $selectedId ? '' : 'disabled' }}
                       value="{{ $nilaiExisting[$kitab] ?? '' }}"
                       style="width:100px;border:1px solid var(--border);border-radius:8px;padding:7px 10px;font-size:13px;">
              </td>
            </tr>
          @empty
            <tr class="kitab-empty"><td colspan="2">{{ $selectedKelas ? 'Daftar kitab untuk '.$selectedKelas.' belum diatur.' : 'Pilih kelas untuk menampilkan daftar kitab' }}</td></tr>
          @endforelse
        </tbody>
      </table>
      <div class="modal-foot" style="justify-content:flex-start;margin-top:20px;">
        <button type="submit" class="btn btn-primary" id="simpanBtn" {{ $selectedId ? '' : 'disabled' }}>Simpan Nilai</button>
      </div>
    </form>
  </div>

  {{-- Import nilai dari Excel --}}
  <div class="modal-backdrop" id="modalImportNilai">
    <div class="modal">
      <div class="modal-head"><h3>Import Nilai dari Excel</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('raport.import') }}" enctype="multipart/form-data" id="importNilaiForm">
        @csrf
        <div class="form-grid">
          <div class="field full">
            <label for="importKelas">Kelas</label>
            <select name="kelas" id="importKelas">
              @unless (! empty($kelasLocked))
                <option value="">Semua kelas (dikenali otomatis dari file)</option>
              @endunless
              @foreach ($kelasList as $k)
                <option value="{{ $k }}" {{ ! empty($kelasLocked) || $selectedKelas === $k ? 'selected' : '' }}>{{ $k }}</option>
              @endforeach
            </select>
          </div>
          <div class="field full">
            <p style="margin:0 0 12px;color:#555;font-size:13.6px;line-height:1.6;">
              Unduh template, isi nilainya, lalu unggah kembali. NIS, nama, dan rombel sudah terisi.
              Memilih <strong>Semua kelas</strong> menghasilkan satu file dengan satu sheet per kelas.
              Kolom nilai yang dikosongkan tidak mengubah nilai yang sudah tersimpan.
            </p>
            <a href="#" id="importTemplateLink" class="btn btn-outline" style="display:inline-flex;margin-bottom:6px;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 17v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2"/></svg>
              Unduh Template
            </a>
          </div>
          <div class="field full">
            <label>File Excel</label>
            <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary" id="importSubmit">Import</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Konfirmasi pindah kelas saat ada nilai yang belum disimpan --}}
  <div class="modal-backdrop" id="kelasConfirm">
    <div class="modal" style="max-width:420px;" role="dialog" aria-modal="true" aria-labelledby="kelasConfirmTitle">
      <div class="modal-head"><h3 id="kelasConfirmTitle">Pindah kelas?</h3></div>
      <p style="margin:0;color:var(--text-mid);font-size:13.6px;line-height:1.6;">Ada perubahan nilai yang belum disimpan. Apakah Anda yakin ingin berpindah kelas?</p>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
        <button type="button" class="btn btn-primary" id="kelasConfirmOk">Pindah Kelas</button>
      </div>
    </div>
  </div>

  <script>
  (function () {
    const SISWA = @json($siswaByKelas);
    const KITAB = @json($kitabByKelas);
    const NILAI_URL = @json(route('raport.input.nilai', ['siswa' => '__ID__']));
    const TEMPLATE_URL = @json(route('raport.import.template'));

    const cards = Array.from(document.querySelectorAll('.kelas-card'));
    const siswaField = document.getElementById('siswaField');
    const select = document.getElementById('siswaSelect');
    const form = document.getElementById('nilaiForm');
    const hiddenId = document.getElementById('siswaIdInput');
    const saveBtn = document.getElementById('simpanBtn');
    const modal = document.getElementById('kelasConfirm');
    const okBtn = document.getElementById('kelasConfirmOk');
    const kitabBody = document.getElementById('kitabBody');
    const banner = document.getElementById('kelasBanner');
    const bannerName = document.getElementById('kelasBannerName');
    const bannerSub = document.getElementById('kelasBannerSub');
    const rombelPicker = document.getElementById('rombelPicker');
    const rombelBtns = Array.from(document.querySelectorAll('#rombelPicker .rombel-btn'));
    const inputs = () => Array.from(form.querySelectorAll('.nilai-input'));

    let kelas = @json($selectedKelas);
    let rombel = @json($selectedRombel);
    let pending = null;
    let token = 0;          // membatalkan hasil fetch lama jika user cepat berganti pilihan
    let loaded = {};        // nilai asli yang tampil di form (untuk deteksi perubahan)

    const snapshot = () => { loaded = {}; inputs().forEach(i => { loaded[i.dataset.kitab] = i.value; }); };
    const isDirty = () => inputs().some(i => i.value !== (loaded[i.dataset.kitab] ?? ''));
    const lock = on => {
        inputs().forEach(i => { i.disabled = on; });
        saveBtn.disabled = on;
        form.classList.toggle('nilai-locked', on);
    };
    const clearValues = () => { inputs().forEach(i => { i.value = ''; }); loaded = {}; };

    function opt(value, text, o) {
        const el = document.createElement('option');
        el.value = value; el.textContent = text;
        if (o && o.disabled) el.disabled = true;
        if (o && o.selected) el.selected = true;
        select.appendChild(el);
    }

    function renderSiswa(k) {
        const list = ((k && SISWA[k]) || []).filter(s => !rombel || s.rombel === rombel);
        select.innerHTML = '';
        if (!k) {
            opt('', 'Silakan pilih kelas terlebih dahulu');
            select.disabled = true;
        } else if (!list.length) {
            opt('', 'Belum ada siswa aktif di kelas ini');
            select.disabled = true;
        } else {
            opt('', 'Pilih siswa...', { disabled: true, selected: true });
            list.forEach(s => opt(s.id, s.nama + ' — ' + k + (s.rombel ? ' ' + s.rombel : '')));
            select.disabled = false;
        }
    }


    // Bangun ulang daftar kitab sesuai kelas yang dipilih
    function renderKitab(k) {
        const list = (k && KITAB[k]) || [];
        kitabBody.innerHTML = '';
        if (!list.length) {
            const tr = document.createElement('tr');
            tr.className = 'kitab-empty';
            const td = document.createElement('td');
            td.colSpan = 2;
            td.textContent = 'Pilih kelas untuk menampilkan daftar kitab';
            tr.appendChild(td);
            kitabBody.appendChild(tr);
            return;
        }
        list.forEach((kitab, i) => {
            const tr = document.createElement('tr');
            const name = document.createElement('td');
            name.className = 'student-name';
            name.textContent = kitab;
            const cell = document.createElement('td');
            const input = document.createElement('input');
            input.type = 'number';
            input.min = 0;
            input.max = 100;
            input.name = 'nilai[' + i + ']';
            input.className = 'nilai-input';
            input.dataset.kitab = kitab;
            input.autocomplete = 'off';
            input.style.cssText = 'width:100px;border:1px solid var(--border);border-radius:8px;padding:7px 10px;font-size:13px;';
            cell.appendChild(input);
            tr.appendChild(name);
            tr.appendChild(cell);
            kitabBody.appendChild(tr);
        });
    }

    function updateBanner(k) {
        const n = (SISWA[k] || []).length;
        const total = (KITAB[k] || []).length;
        bannerName.textContent = 'Kelas ' + k;
        bannerSub.textContent = n + ' siswa · ' + total + ' kitab';
        banner.hidden = false;
        banner.classList.remove('is-in');
        void banner.offsetWidth;
        banner.classList.add('is-in');
    }

    function updateRombelCounts(k) {
        const list = (k && SISWA[k]) || [];
        rombelBtns.forEach(b => {
            const r = b.dataset.rombel;
            const n = r ? list.filter(s => s.rombel === r).length : list.length;
            const sm = b.querySelector('small');
            if (sm) sm.textContent = n;
        });
    }

    function setRombelActive() {
        rombelBtns.forEach(b => b.classList.toggle('active', b.dataset.rombel === rombel));
    }

    // Import Excel: kelas bisa dipilih di dalam modal; kosong = semua kelas (dikenali otomatis dari file)
    function syncImport(k) {
        const sel = document.getElementById('importKelas');
        const link = document.getElementById('importTemplateLink');
        if (sel && k && Array.from(sel.options).some(o => o.value === k)) sel.value = k;
        updateTemplateLink();
    }

    function updateTemplateLink() {
        const sel = document.getElementById('importKelas');
        const link = document.getElementById('importTemplateLink');
        link.href = TEMPLATE_URL + '?kelas=' + encodeURIComponent(sel.value || 'Semua');
    }

    document.getElementById('importKelas').addEventListener('change', updateTemplateLink);

    function selectKelas(k) {
        kelas = k;
        token++;
        cards.forEach(c => {
            const on = c.dataset.kelas === k;
            c.classList.toggle('active', on);
            c.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        hiddenId.value = '';
        renderKitab(k);
        clearValues();
        lock(true);
        rombel = '';
        setRombelActive();
        updateRombelCounts(k);
        rombelPicker.hidden = false;
        renderSiswa(k);
        updateBanner(k);
        syncImport(k);
        siswaField.classList.remove('is-in');
        void siswaField.offsetWidth;            // ulang animasi
        siswaField.classList.add('is-in');
    }

    cards.forEach(card => card.addEventListener('click', () => {
        const k = card.dataset.kelas;
        if (k === kelas) return;
        if (isDirty()) {
            pending = k;
            modal.classList.add('show');
            okBtn.focus();
        } else {
            selectKelas(k);
        }
    }));

    // Ganti rombel: daftar siswa disaring ulang, pilihan siswa & form dikosongkan
    rombelBtns.forEach(b => b.addEventListener('click', () => {
        const r = b.dataset.rombel;
        if (!kelas || r === rombel) return;
        rombel = r;
        token++;
        hiddenId.value = '';
        clearValues();
        lock(true);
        setRombelActive();
        renderSiswa(kelas);
        siswaField.classList.remove('is-in');
        void siswaField.offsetWidth;
        siswaField.classList.add('is-in');
    }));

    okBtn.addEventListener('click', () => {
        modal.classList.remove('show');
        if (pending) selectKelas(pending);
        pending = null;
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && modal.classList.contains('show')) { modal.classList.remove('show'); pending = null; }
    });

    select.addEventListener('change', async () => {
        const id = select.value;
        const my = ++token;
        hiddenId.value = '';
        clearValues();
        lock(true);
        if (!id) return;
        try {
            const res = await fetch(NILAI_URL.replace('__ID__', encodeURIComponent(id)), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (my !== token) return;           // sudah berganti pilihan
            const nilai = data.nilai || {};
            inputs().forEach(i => {
                const v = nilai[i.dataset.kitab];
                i.value = (v === undefined || v === null) ? '' : v;
            });
            snapshot();
            hiddenId.value = id;
            lock(false);
        } catch (err) {
            if (my !== token) return;
            select.value = '';
            if (window.showToast) window.showToast('Gagal memuat nilai siswa. Coba lagi.');
        }
    });

    form.addEventListener('submit', e => { if (!hiddenId.value) e.preventDefault(); });

    syncImport(kelas);
    snapshot();
  })();
  </script>
@endsection
