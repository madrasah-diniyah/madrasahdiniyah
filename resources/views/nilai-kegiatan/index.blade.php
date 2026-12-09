@extends('layouts.app')

@section('title', 'Nilai Kegiatan')
@section('greet-title', 'Nilai Kegiatan')
@section('greet-sub', 'Input nilai kegiatan seluruh santri.')

@section('content')
  @php $qs = array_filter($filter ?? [], fn ($v) => $v !== null && $v !== ''); @endphp

  <style>
    .combo { position: relative; }
    .combo-list { display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 40; background: #fff; border: 1px solid #d5dbe1; border-radius: 10px; box-shadow: 0 8px 22px rgba(0,0,0,.12); max-height: 230px; overflow-y: auto; padding: 4px; }
    .combo-item { display: flex; justify-content: space-between; gap: 10px; padding: 7px 10px; border-radius: 7px; font-size: 13.5px; cursor: pointer; }
    .combo-item:hover, .combo-item.on { background: #e8f5ee; }
    .combo-item small { color: #7a8691; white-space: nowrap; }
    .combo-empty { padding: 9px 10px; font-size: 13px; color: #7a8691; }
  </style>

  <div class="page-header">
    <div>
      <h2>Data Kegiatan Siswa</h2>
      @if ($bisaKelola)
        <button class="btn btn-outline" type="button" id="btnKelolaJenis" aria-expanded="{{ $errors->has('nama') ? 'true' : 'false' }}" style="margin-top:8px;">Kelola Kegiatan Siswa</button>
      @endif
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <button class="btn btn-outline" type="button" data-open-modal="modalImportNilai">Import Excel</button>
    </div>
  </div>

  @if ($bisaKelola)
  <div class="panel pad-all" id="panelJenis" style="margin-bottom:14px;{{ $errors->has('nama') ? '' : 'display:none;' }}">
    <p class="section-title" style="margin-bottom:12px;">Daftar Kegiatan</p>

    <form method="POST" action="{{ route('jenis-kegiatan.store') }}" style="display:flex;gap:8px;margin-bottom:14px;">
      @csrf
      <input type="text" name="nama" placeholder="Nama kegiatan baru" maxlength="255" required style="flex:1;">
      <button type="submit" class="btn btn-primary">Tambah</button>
    </form>

    <div style="overflow-x:auto;">
      <table style="width:100%;">
        <thead><tr><th>Nama Kegiatan</th><th style="width:60px;text-align:right;">Hapus</th></tr></thead>
        <tbody>
          @foreach ($jenisList as $j)
            <tr>
              <td>
                <form method="POST" action="{{ route('jenis-kegiatan.update', $j) }}" style="display:flex;gap:6px;">
                  @csrf @method('PUT')
                  <input type="text" name="nama" value="{{ $j->nama }}" maxlength="255" required style="flex:1;">
                  <button type="submit" class="btn btn-outline">Simpan</button>
                </form>
              </td>
              <td>
                <div class="row-actions">
                  <form method="POST" action="{{ route('jenis-kegiatan.destroy', $j) }}" data-confirm-delete="Hapus kegiatan {{ $j->nama }}? Semua nilai kegiatan ini pada seluruh siswa ikut terhapus dan tidak bisa dikembalikan.">
                    @csrf @method('DELETE')
                    <button type="submit" class="danger" title="Hapus">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p style="font-size:12.6px;color:var(--text-mid);margin:10px 0 0;">Kegiatan baru otomatis muncul di form input semua santri dan di PDF raport.</p>
  </div>
  <script>
    (function () {
      var btn = document.getElementById('btnKelolaJenis'), panel = document.getElementById('panelJenis');
      if (!btn || !panel) return;
      btn.addEventListener('click', function () {
        var buka = panel.style.display === 'none';
        panel.style.display = buka ? '' : 'none';
        btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
        btn.textContent = buka ? 'Tutup Kelola Kegiatan' : 'Kelola Kegiatan Siswa';
      });
    })();
  </script>
  @endif

  @if ($errors->any())
    <div class="panel pad-all" style="border-color:#e0a4a4;margin-bottom:14px;">@foreach ($errors->all() as $e)<div style="color:#b42318;font-size:13.4px;">{{ $e }}</div>@endforeach</div>
  @endif

  <div class="panel pad-all" id="panelForm" style="margin-bottom:14px;">
    <p class="section-title" style="margin-bottom:12px;">Input Nilai</p>
    <form method="POST" action="{{ route('nilai-kegiatan.store') }}" id="formNilai" autocomplete="off">
      @csrf
      <input type="hidden" name="siswa_id" id="siswaId" value="{{ old('siswa_id') }}">
      <div class="form-grid">
        <div class="field combo" id="comboKelas">
          <label>Kelas</label>
          <input type="text" id="kelasText" placeholder="Pilih atau ketik kelas, contoh: V Diniyah A">
          <div class="combo-list"></div>
        </div>
        <div class="field combo" id="comboSiswa">
          <label>Nama Siswa</label>
          <input type="text" id="siswaText" placeholder="Pilih atau ketik nama siswa">
          <div class="combo-list"></div>
        </div>
      </div>

      <div style="overflow-x:auto;margin-top:10px;">
        <table id="tabelInput" style="width:100%;">
          <thead><tr><th style="width:55%;">Jenis Kegiatan</th><th style="width:25%;">Nilai (0-100)</th><th>Predikat</th></tr></thead>
          <tbody>
            @foreach ($jenisList as $j)
              <tr data-jenis="{{ $j->id }}">
                <td>{{ $j->nama }}</td>
                <td><input type="number" class="in-nilai" name="nilai[{{ $j->id }}]" min="0" max="100" required value="{{ old('nilai.'.$j->id) }}" placeholder="0 - 100" style="width:100%;"></td>
                <td class="out-pred" style="font-weight:600;">-</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p style="font-size:12.6px;color:var(--text-mid);margin:8px 0 0;">Predikat dan keterangan terisi otomatis sesuai nilai dan langsung tampil di PDF raport.</p>
      <div class="modal-foot" style="justify-content:flex-start;">
        <button type="submit" class="btn btn-primary">Simpan Semua Nilai</button>
      </div>
    </form>
  </div>

  <form method="GET" action="{{ route('nilai-kegiatan.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
    <select name="kelas_id" onchange="this.form.submit()" style="max-width:220px;">
      <option value="">Semua kelas</option>
      @foreach ($kelasList as $k)<option value="{{ $k->id }}" {{ (string) ($filter['kelas_id'] ?? '') === (string) $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>@endforeach
    </select>
    <input type="text" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama siswa..." style="max-width:260px;">
    <button class="btn btn-outline" type="submit">Cari</button>
    @if (!empty($qs))<a class="btn btn-outline" href="{{ route('nilai-kegiatan.index') }}">Reset</a>@endif
  </form>

  <div class="panel" style="overflow-x:auto;">
    <table>
      <thead><tr><th>No</th><th>Nama Siswa</th><th>Kelas</th><th>Rata-rata</th><th>Predikat</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        @forelse ($data as $i => $s)
          @php
            $rata = (int) round($s->nilaiKegiatans->avg('nilai'));
            $pred = \App\Models\NilaiKegiatan::predikatDariNilai($rata);
          @endphp
          <tr>
            <td>{{ $data->firstItem() + $i }}</td>
            <td class="student-name">{{ $s->nama }}</td>
            <td>{{ $s->kelasRef->nama ?? trim($s->kelas . ' ' . $s->rombel) }}</td>
            <td>{{ $rata }} <span style="color:var(--text-mid);font-size:12px;">({{ $s->nilaiKegiatans->count() }}/{{ count($jenisList) }} kegiatan)</span></td>
            <td>{{ $pred }}</td>
            <td>
              <div class="row-actions">
                <button type="button" title="Edit" data-open-modal="modalDetail{{ $s->id }}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3z"/></svg>
                </button>
                <form method="POST" action="{{ route('nilai-kegiatan.destroy-siswa', $s) }}" data-confirm-delete="Hapus semua nilai kegiatan {{ $s->nama }}?">
                  @csrf @method('DELETE')
                  <button type="submit" class="danger" title="Hapus">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty-state"><p>Belum ada nilai kegiatan</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if ($data->hasPages())
    <div class="pagination-bar">
      <span>Halaman {{ $data->currentPage() }} dari {{ $data->lastPage() }} &middot; {{ $data->total() }} siswa</span>
      <div>
        @if ($data->previousPageUrl())<a class="btn btn-outline" href="{{ $data->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
        @if ($data->nextPageUrl())<a class="btn btn-outline" href="{{ $data->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
      </div>
    </div>
  @endif
@endsection

@section('modals')
  <div class="modal-backdrop" id="modalImportNilai">
    <div class="modal">
      <div class="modal-head"><h3>Import Nilai Kegiatan (Excel)</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('nilai-kegiatan.import') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
          <div class="field full"><label>Kelas (untuk template)</label>
            <select id="importKelas">
              @if (count($tingkatList) > 1)<option value="Semua" selected>Semua Kelas</option>@endif
              @foreach ($tingkatList as $t)<option value="{{ $t }}" {{ count($tingkatList) === 1 ? 'selected' : '' }}>{{ $t }}</option>@endforeach
            </select>
          </div>
          <div class="field full"><label>File Excel (.xlsx)</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required></div>
          <div class="field full"><p style="font-size:12.8px;color:var(--text-mid);margin:0;">Unduh template: siswa (rombel A dan B) dan semua jenis kegiatan sudah terisi, tinggal isi kolom Nilai. Pilih Semua Kelas untuk satu file berisi seluruh kelas. Anda akan melihat preview sebelum data disimpan.</p></div>
        </div>
        <div class="modal-foot">
          <a class="btn btn-outline" id="linkTemplate" href="{{ route('nilai-kegiatan.template', ['kelas' => count($tingkatList) > 1 ? 'Semua' : $tingkatList[0]]) }}" data-base="{{ route('nilai-kegiatan.template') }}">Unduh Template</a>
          <button type="submit" class="btn btn-primary">Baca &amp; Preview</button>
        </div>
      </form>
    </div>
  </div>

  @foreach ($data as $s)
    @php $perJenis = $s->nilaiKegiatans->keyBy('jenis_kegiatan_id'); @endphp
    <div class="modal-backdrop" id="modalDetail{{ $s->id }}">
      <div class="modal" style="max-width:520px;width:100%;">
        <div class="modal-head"><h3>Edit Nilai &mdash; {{ $s->nama }} ({{ $s->kelasRef->nama ?? trim($s->kelas . ' ' . $s->rombel) }})</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
        <form method="POST" action="{{ route('nilai-kegiatan.store') }}">
          @csrf
          <input type="hidden" name="siswa_id" value="{{ $s->id }}">
          <div class="form-grid">
            <div class="field full">
              <table style="width:100%;">
                <thead><tr><th>Jenis Kegiatan</th><th style="width:90px;">Nilai</th><th style="width:70px;">Predikat</th></tr></thead>
                <tbody>
                  @foreach ($jenisList as $j)
                    @php $n = $perJenis->get($j->id); @endphp
                    <tr>
                      <td>{{ $j->nama }}</td>
                      <td><input type="number" name="nilai[{{ $j->id }}]" min="0" max="100" required value="{{ $n ? $n->nilai : '' }}" style="width:100%;"></td>
                      <td>{{ $n ? $n->predikat : '-' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-foot">
            <button type="button" class="btn btn-outline" data-close-modal>Tutup</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  @endforeach

  <script>
    (function () {
      var KELAS = @json($kelasList->map(fn ($k) => ['id' => $k->id, 'label' => $k->nama])->values());
      var SISWA = @json($siswaOpsi);
      var urlTpl = "{{ route('nilai-kegiatan.siswa', ['siswa' => '__ID__']) }}";
      var kelasId = '';
      var rows = Array.prototype.slice.call(document.querySelectorAll('#tabelInput tbody tr'));
      var hidSiswa = document.getElementById('siswaId');

      function cocok(label, q) {
        label = label.toLowerCase();
        return q.toLowerCase().split(/\s+/).filter(Boolean).every(function (t) { return label.indexOf(t) !== -1; });
      }

      // Kotak pilih + cari. Klik untuk memilih dari daftar, atau ketik untuk menyaring; Enter memilih hasil pertama.
      function combo(root, getItems, onPick, onClear) {
        var input = root.querySelector('input[type=text]'), list = root.querySelector('.combo-list');
        var shown = [], idx = -1;
        function render() {
          var q = input.value.trim();
          shown = getItems().filter(function (it) { return !q || cocok(it.label + ' ' + (it.sub || ''), q); }).slice(0, 100);
          list.innerHTML = '';
          if (!shown.length) { var e = document.createElement('div'); e.className = 'combo-empty'; e.textContent = 'Tidak ditemukan'; list.appendChild(e); return; }
          shown.forEach(function (it, i) {
            var d = document.createElement('div'); d.className = 'combo-item' + (i === idx ? ' on' : '');
            var a = document.createElement('span'); a.textContent = it.label; d.appendChild(a);
            if (it.sub) { var b = document.createElement('small'); b.textContent = it.sub; d.appendChild(b); }
            d.addEventListener('mousedown', function (ev) { ev.preventDefault(); pick(it); });
            list.appendChild(d);
          });
        }
        function open() { idx = -1; render(); list.style.display = 'block'; }
        function close() { list.style.display = 'none'; }
        function pick(it) { input.value = it.label; close(); onPick(it); }
        input.addEventListener('focus', open);
        input.addEventListener('click', open);
        input.addEventListener('input', function () { onClear(); open(); });
        input.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowDown') { e.preventDefault(); idx = Math.min(idx + 1, shown.length - 1); render(); }
          else if (e.key === 'ArrowUp') { e.preventDefault(); idx = Math.max(idx - 1, 0); render(); }
          else if (e.key === 'Enter') { if (list.style.display === 'block' && shown.length) { e.preventDefault(); pick(shown[idx >= 0 ? idx : 0]); } }
          else if (e.key === 'Escape') { close(); }
        });
        document.addEventListener('mousedown', function (e) { if (!root.contains(e.target)) close(); });
        return { setText: function (t) { input.value = t; }, pick: pick };
      }

      function predikat(v) { return v >= 85 ? 'A' : (v >= 70 ? 'B' : 'C'); }
      function hitung(tr) {
        var v = parseInt(tr.querySelector('.in-nilai').value, 10);
        tr.querySelector('.out-pred').textContent = isNaN(v) ? '-' : predikat(v);
      }
      rows.forEach(function (tr) { tr.querySelector('.in-nilai').addEventListener('input', function () { hitung(tr); }); hitung(tr); });

      function isiNilaiLama(id) {
        fetch(urlTpl.replace('__ID__', encodeURIComponent(id)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : { data: {} }; })
          .then(function (res) {
            var d = res.data || {};
            rows.forEach(function (tr) {
              var x = d[tr.dataset.jenis];
              tr.querySelector('.in-nilai').value = x ? x.nilai : '';
              hitung(tr);
            });
          }).catch(function () {});
      }

      var cSiswa, cKelas;
      cKelas = combo(document.getElementById('comboKelas'),
        function () { return KELAS; },
        function (it) { kelasId = String(it.id); },
        function () { kelasId = ''; });
      cSiswa = combo(document.getElementById('comboSiswa'),
        function () {
          return SISWA.filter(function (s) { return !kelasId || String(s.kelas_id) === kelasId; })
            .map(function (s) { return { id: s.id, label: s.nama, sub: s.kelas, kelas_id: s.kelas_id, kelas: s.kelas }; });
        },
        function (it) {
          hidSiswa.value = it.id;
          kelasId = String(it.kelas_id || '');
          cKelas.setText(it.kelas || '');
          isiNilaiLama(it.id);
        },
        function () { hidSiswa.value = ''; });

      @if (old('siswa_id'))
      (function () {
        var s = SISWA.filter(function (x) { return String(x.id) === "{{ old('siswa_id') }}"; })[0];
        if (s) { document.getElementById('siswaText').value = s.nama; document.getElementById('kelasText').value = s.kelas; kelasId = String(s.kelas_id || ''); }
      })();
      @endif

      document.getElementById('formNilai').addEventListener('submit', function (e) {
        if (!hidSiswa.value) { e.preventDefault(); alert('Pilih siswa dari daftar (klik nama, atau ketik lalu tekan Enter).'); }
      });

      var impSel = document.getElementById('importKelas'), impLink = document.getElementById('linkTemplate');
      if (impSel && impLink) {
        impSel.addEventListener('change', function () { impLink.href = impLink.dataset.base + '?kelas=' + encodeURIComponent(impSel.value); });
      }
    })();
  </script>
@endsection
