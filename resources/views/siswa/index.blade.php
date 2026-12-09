@extends('layouts.app')

@section('title', 'Data Siswa')
@section('greet-title', 'Data Siswa')
@section('greet-sub', 'Kelola seluruh data santri madrasah.')

@section('content')
  <div class="page-header">
    <div><h2>Data Siswa</h2><p>Kelola data santri Madrasah Diniyah Miftahul Ulum.</p></div>
        <div class="header-actions">
      @if (auth()->user()->isAdmin())
        <a class="btn btn-outline" href="{{ route('siswa.import-angkatan') }}">Import Angkatan</a>
        <button class="btn btn-outline" type="button" data-open-modal="modalWali">Wali Kelas</button>
        <button class="btn btn-primary" type="button" data-open-modal="modalAddKelas">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>Tambah Kelas
        </button>
      @endif
      <a class="btn btn-outline" href="{{ route('siswa.export', array_filter(['kelas' => $kelasFilter !== 'Semua' ? $kelasFilter : null, 'rombel' => $rombelFilter])) }}">Export Excel</a>
      <button class="btn btn-outline" type="button" data-open-modal="modalImport">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4"/><path d="m7 9 5-5 5 5"/><path d="M5 17v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2"/></svg>Import Excel
      </button>
      <button class="btn btn-primary" type="button" data-open-modal="modalAdd">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>Tambah Siswa
      </button>
    </div>
  </div>

  @if (session('import_errors'))
    <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:14px 18px;border-radius:12px;margin-bottom:18px;">
      <strong>{{ count(session('import_errors')) }} baris gagal diimport:</strong>
      <ul style="margin:8px 0 0 18px;padding:0;">
        @foreach (session('import_errors') as $err)
          <li style="margin-bottom:4px;">{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @php
    $kelasIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 14.6c2.7.3 4.5 2.2 4.5 5.4"/></svg>';
    $kelasCheck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
  @endphp

  <form method="GET" action="{{ route('siswa.index') }}" id="siswaFilterForm">
    <input type="hidden" name="kelas" id="kelasFilterInput" value="{{ $kelasFilter }}">
    <input type="hidden" name="rombel" id="rombelFilterInput" value="{{ $rombelFilter }}">

    @unless ($kelasLocked)
      <div class="panel pad-all filter-panel" style="margin-bottom:16px;">
        <div class="kelas-grid is-compact kelas-filter" role="radiogroup" aria-label="Filter kelas">
          <button type="button" class="kelas-card kelas-all {{ $kelasFilter === 'Semua' ? 'active' : '' }}" data-kelas="Semua" role="radio" aria-checked="{{ $kelasFilter === 'Semua' ? 'true' : 'false' }}">
            <span class="kelas-icon">{!! $kelasIcon !!}</span>
            <span class="kelas-info">
              <span class="kelas-name">Semua Kelas</span>
              <span class="kelas-count">{{ $totalSiswaSemua }} siswa</span>
            </span>
            <span class="kelas-check">{!! $kelasCheck !!}</span>
          </button>
          @foreach ($kelasList as $k)
            <button type="button" class="kelas-card {{ $kelasFilter === $k ? 'active' : '' }}" data-kelas="{{ $k }}" role="radio" aria-checked="{{ $kelasFilter === $k ? 'true' : 'false' }}">
              <span class="kelas-icon">{!! $kelasIcon !!}</span>
              <span class="kelas-info">
                <span class="kelas-name">{{ $k }}</span>
                <span class="kelas-count">{{ $jumlahKelas[$k] ?? 0 }} siswa</span>
              </span>
              <span class="kelas-check">{!! $kelasCheck !!}</span>
            </button>
          @endforeach
        </div>
      </div>
    @else
      <div style="margin-bottom:16px;color:var(--text-mid);font-size:13.5px;">
        Menampilkan kelas: <strong>{{ $kelasFilter }}</strong> &middot; {{ $totalSiswaSemua }} siswa
      </div>
    @endunless

    {{-- Rombel (A / B) muncul setelah sebuah kelas dipilih --}}
    @if ($kelasFilter !== 'Semua')
      @php
        $rb = $jumlahRombel[$kelasFilter] ?? [];
        $rbTotal = array_sum($rb);
        $rbBelum = $rb['-'] ?? 0;
      @endphp
      <div class="rombel-picker" id="rombelPicker">
        <span class="rombel-label">Rombel {{ $kelasFilter }}</span>
        <div class="rombel-row" role="radiogroup" aria-label="Filter rombel">
          <button type="button" class="rombel-btn {{ $rombelFilter === '' ? 'active' : '' }}" data-rombel="">Semua <small>{{ $rbTotal }}</small></button>
          @foreach ($rombelList as $r)
            <button type="button" class="rombel-btn {{ $rombelFilter === $r ? 'active' : '' }}" data-rombel="{{ $r }}">{{ $kelasFilter }} {{ $r }} <small>{{ $rb[$r] ?? 0 }}</small></button>
          @endforeach
        </div>
      </div>
    @endif

    <div class="toolbar">
      <div class="search-box">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="m20.5 20.5-4.3-4.3"/></svg>
        <input type="text" id="siswaSearch" name="search" value="{{ $search }}" placeholder="Cari nama siswa..." autocomplete="off" aria-label="Cari nama siswa">
      </div>
    </div>
  </form>

  <div id="bulkDeleteBar" style="display:none;align-items:center;gap:10px;margin-bottom:14px;">
    <button type="button" id="bulkDeleteBtn" class="btn btn-outline" data-kelas-filter="{{ $kelasFilter }}" style="color:#dc2626;border-color:#fecaca;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
      Hapus Terpilih (<span id="bulkDeleteCount">0</span>)
    </button>
  </div>

  <form id="bulkDeleteForm" method="POST" action="{{ route('siswa.bulk-destroy') }}" style="display:none;">
    @csrf
    @method('DELETE')
  </form>

  <div class="panel">
    <table>
      <thead><tr><th style="width:40px;"><input type="checkbox" id="selectAllSiswa"></th><th>Nama Siswa</th><th>NIS</th><th>NISN</th><th>Kelas</th><th>Wali Kelas</th><th>Status</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        @forelse ($siswas as $s)
          <tr class="siswa-row" data-nama="{{ mb_strtolower($s->nama) }}">
            <td><input type="checkbox" class="row-check" value="{{ $s->id }}"></td>
            <td class="student-name">{{ $s->nama }}</td>
            <td>{{ $s->nis ?? '-' }}</td>
            <td>{{ $s->nisn ?? '-' }}</td>
            <td>{{ $s->kelas }}{{ $s->rombel ? ' '.$s->rombel : '' }}</td>
            <td>{{ $s->wali_kelas }}</td>
            <td>
              @if ($s->status === 'Aktif')
                <span class="badge badge-green"><span class="badge-dot-i"></span>Aktif</span>
              @else
                <span class="badge badge-gray"><span class="badge-dot-i"></span>Tidak Aktif</span>
              @endif
            </td>
            <td>
              <div class="row-actions">
                <button type="button" title="Edit" data-open-modal="modalEdit{{ $s->id }}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3z"/></svg>
                </button>
                <form method="POST" action="{{ route('siswa.destroy', $s) }}" data-confirm-delete="Hapus data {{ $s->nama }}?">
                  @csrf @method('DELETE')
                  <button type="submit" class="danger" title="Hapus">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="8"><div class="empty-state"><p>Tidak ada data siswa ditemukan</p></div></td></tr>
        @endforelse
        <tr id="siswaFilterEmpty" style="display:none;">
          <td colspan="8">
            <div class="empty-state">
              <p>Siswa tidak ditemukan</p>
              <span class="empty-sub">Tidak ada siswa yang namanya cocok dengan pencarian Anda.</span>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <script>
    (function () {
      const form = document.getElementById('siswaFilterForm');
      const kelasInput = document.getElementById('kelasFilterInput');
      if (!form || !kelasInput) return;

      document.querySelectorAll('.kelas-filter .kelas-card').forEach((card) => {
        card.addEventListener('click', () => {
          kelasInput.value = card.dataset.kelas;
          document.getElementById('rombelFilterInput').value = '';
          form.submit();
        });
      });

      document.querySelectorAll('.rombel-picker .rombel-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          document.getElementById('rombelFilterInput').value = btn.dataset.rombel;
          form.submit();
        });
      });
    })();
  </script>

  <script>
    // Pencarian langsung: tabel tersaring setiap kali satu huruf diketik (tanpa Enter, tanpa menunggu nama lengkap)
    (function () {
      var input = document.getElementById('siswaSearch');
      var rows = Array.prototype.slice.call(document.querySelectorAll('.siswa-row'));
      var empty = document.getElementById('siswaFilterEmpty');
      if (!input) return;

      // Enter tidak perlu memuat ulang halaman
      if (input.form) input.form.addEventListener('submit', function (e) { e.preventDefault(); });

      function apply() {
        var tokens = input.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        var shown = 0;
        rows.forEach(function (r) {
          var nama = r.dataset.nama || '';
          var ok = tokens.every(function (t) { return nama.indexOf(t) !== -1; });
          r.style.display = ok ? '' : 'none';
          if (ok) {
            shown++;
          } else {
            // baris yang tersembunyi tidak boleh tetap tercentang (agar tidak ikut terhapus)
            var cb = r.querySelector('.row-check');
            if (cb && cb.checked) { cb.checked = false; cb.dispatchEvent(new Event('change')); }
          }
        });
        if (empty) empty.style.display = (rows.length && !shown) ? '' : 'none';
      }

      input.addEventListener('input', apply);
      apply();
    })();
  </script>
@endsection

@section('modals')

  @if (auth()->user()->isAdmin())
  <div class="modal-backdrop" id="modalAddKelas">
    <div class="modal">
      <div class="modal-head"><h3>Tambah Kelas</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('kelas.store') }}">
        @csrf
        <div class="form-grid">
          <div class="field full"><label>Tingkat</label><input name="tingkat" maxlength="20" required placeholder="Contoh: X Diniyah (atau cukup: X)"></div>
          <div class="field full rombel-field"><label>Kelompok</label>
            <div class="rombel-row">
              @foreach ($rombelList as $r)
                <label class="rombel-chip"><input type="radio" name="rombel" value="{{ $r }}" required><span class="rombel-text">{{ $r }} ({{ \App\Models\Kelas::jenisDariRombel($r) }})</span></label>
              @endforeach
            </div>
          </div>
          <div class="field full"><label>Wali Kelas (dipilih dari akun)</label>
            <select name="wali_user_id">
              <option value="">Belum ditentukan</option>
              @foreach ($userList as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-backdrop" id="modalWali">
    <div class="modal" style="max-width:560px;width:100%;">
      <div class="modal-head"><h3>Wali Kelas</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('kelas.wali') }}" id="formWali">
        @csrf
        <div class="form-grid">
          <div class="field full">
            <p style="margin:0 0 10px;font-size:13px;color:var(--text-mid);">Pilih akun wali untuk tiap kelas. Saat wali diganti, semua siswa di kelas itu otomatis ikut.</p>
            <table style="width:100%;">
              <tbody>
                @foreach ($semuaKelas as $k)
                  <tr>
                    <td style="width:34%;font-weight:600;padding:5px 8px 5px 0;">{{ $k->nama }}</td>
                    <td style="padding:5px 0;">
                      <select name="wali[{{ $k->id }}]" style="width:100%;">
                        <option value="">Belum ditentukan</option>
                        @foreach ($userList as $u)<option value="{{ $u->id }}" {{ (int) $k->wali_user_id === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
                      </select>
                    </td>
                    <td style="width:36px;text-align:right;padding:5px 0 5px 6px;">
                      <button type="submit" form="delKelas{{ $k->id }}" class="danger" title="Hapus kelas {{ $k->nama }}" style="background:none;border:0;color:#dc2626;cursor:pointer;font-size:18px;line-height:1;">&times;</button>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Wali Kelas</button>
        </div>
      </form>
      @foreach ($semuaKelas as $k)
        <form id="delKelas{{ $k->id }}" method="POST" action="{{ route('kelas.destroy', $k) }}" data-confirm-delete="Hapus kelas {{ $k->nama }}? (hanya bisa jika tidak ada siswanya)" style="display:none;">
          @csrf @method('DELETE')
        </form>
      @endforeach
    </div>
  </div>
  @endif
  <div class="modal-backdrop" id="modalAdd">
    <div class="modal">
      <div class="modal-head"><h3>Tambah Siswa</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('siswa.store') }}" data-rombel-form>
        @csrf
        <div class="form-grid">
          <div class="field full"><label>Nama Siswa</label><input name="nama" placeholder="Contoh: Ahmad Zaki" required></div>
          <div class="field"><label>NIS</label><input name="nis" placeholder="Contoh: 2024001" required></div>
          <div class="field"><label>NISN</label><input name="nisn" placeholder="Opsional"></div>
          <div class="field"><label>Kelas</label>
            <select name="kelas">@foreach ($kelasList as $k)<option>{{ $k }}</option>@endforeach</select>
          </div>
          <div class="field full"><p style="margin:0;font-size:12.8px;color:var(--text-mid);">Wali kelas mengikuti kelas yang dipilih (diatur lewat tombol Wali Kelas).</p></div>
          <div class="field full rombel-field"><label>Rombel</label>
            <div class="rombel-row">
              @foreach ($rombelList as $r)
                <label class="rombel-chip"><input type="radio" name="rombel" value="{{ $r }}" required><span class="rombel-text" data-r="{{ $r }}">{{ $r }}</span></label>
              @endforeach
            </div>
          </div>
          <div class="field full"><label>Status</label>
            <select name="status"><option>Aktif</option><option>Tidak Aktif</option></select>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-backdrop" id="modalImport">
    <div class="modal">
      <div class="modal-head"><h3>Import Data Siswa</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
      <form method="POST" action="{{ route('siswa.import') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
          <div class="field full">
            <p style="margin:0 0 14px;color:#555;font-size:14px;line-height:1.5;">
              Unggah file Excel (.xlsx/.xls/.csv) berisi kolom NIS, NISN, Nama, Kelas, Rombel (A/B, boleh kosong), Wali Kelas, dan Status.
              Siswa dengan NIS yang sudah terdaftar akan diperbarui datanya; NIS yang belum ada akan dibuat sebagai siswa baru.
              @if ($kelasLocked)
                Anda hanya bisa mengimpor data untuk kelas <strong>{{ $kelasFilter }}</strong>.
              @endif
            </p>
            <a href="{{ route('siswa.import.template') }}" class="btn btn-outline" style="display:inline-flex;margin-bottom:16px;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 17v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2"/></svg>
              Download Template Excel
            </a>
          </div>
          <div class="field full">
            <label>File Excel</label>
            <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
          <button type="submit" class="btn btn-primary">Import</button>
        </div>
      </form>
    </div>
  </div>

  @foreach ($siswas as $s)
    <div class="modal-backdrop" id="modalEdit{{ $s->id }}">
      <div class="modal">
        <div class="modal-head"><h3>Edit Siswa</h3><button type="button" class="modal-close" data-close-modal>&times;</button></div>
        <form method="POST" action="{{ route('siswa.update', $s) }}" data-rombel-form>
          @csrf @method('PUT')
          <div class="form-grid">
            <div class="field full"><label>Nama Siswa</label><input name="nama" value="{{ $s->nama }}" required></div>
            <div class="field"><label>NIS</label><input name="nis" value="{{ $s->nis }}" placeholder="Belum diisi"></div>
            <div class="field"><label>NISN</label><input name="nisn" value="{{ $s->nisn }}" placeholder="Belum diisi"></div>
            <div class="field"><label>Kelas</label>
              <select name="kelas">@foreach ($kelasList as $k)<option {{ $s->kelas === $k ? 'selected' : '' }}>{{ $k }}</option>@endforeach</select>
            </div>
            <div class="field full rombel-field"><label>Rombel</label>
              <div class="rombel-row">
                @foreach ($rombelList as $r)
                  <label class="rombel-chip"><input type="radio" name="rombel" value="{{ $r }}" required {{ $s->rombel === $r ? 'checked' : '' }}><span class="rombel-text" data-r="{{ $r }}">{{ $r }}</span></label>
                @endforeach
              </div>
            </div>
            <div class="field full"><label>Status</label>
              <select name="status">
                <option {{ $s->status === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                <option {{ $s->status === 'Tidak Aktif' ? 'selected' : '' }}>Tidak Aktif</option>
              </select>
            </div>
          </div>
          <div class="modal-foot">
            <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  @endforeach
  <script>
    (function () {
      document.querySelectorAll('form[data-rombel-form]').forEach(function (form) {
        var sel = form.querySelector('select[name="kelas"]');
        var texts = form.querySelectorAll('.rombel-text');
        var field = form.querySelector('.rombel-field');
        if (!sel) return;
        function sync(animate) {
          texts.forEach(function (t) { t.textContent = sel.value + ' ' + t.dataset.r; });
          if (animate && field) { field.classList.remove('is-in'); void field.offsetWidth; field.classList.add('is-in'); }
        }
        sel.addEventListener('change', function () { sync(true); });
        sync(false);
      });
    })();
  </script>
@endsection
