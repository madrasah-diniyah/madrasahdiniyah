@extends('layouts.app')

@section('title', 'Data Raport')
@section('greet-title', 'Raport')
@section('greet-sub', 'Data nilai raport santri yang sudah tersimpan.')

@section('content')
  <div class="page-header"><div><h2>Raport</h2><p>Data nilai raport santri yang sudah tersimpan.</p></div></div>

  <div class="tabs">
    <a href="{{ route('raport.input') }}" class="tab-btn">Input Nilai</a>
    <a href="{{ route('raport.data') }}" class="tab-btn active">Data Raport</a>
  </div>

  @php
    $kelasList = \App\Http\Controllers\RaportController::KELAS_LIST;
    $jumlahKelas = $siswas->groupBy('kelas')->map(fn ($g) => $g->count());
    $icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.2C4 4.5 4.6 4 5.3 4H11a2 2 0 0 1 2 2v14a1.6 1.6 0 0 0-1.6-1.6H4Z"/><path d="M20 5.2c0-.7-.6-1.2-1.3-1.2H13a2 2 0 0 0-2 2v14a1.6 1.6 0 0 1 1.6-1.6H20Z"/></svg>';
    $check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
  @endphp

  <div class="panel pad-all filter-panel">
    <div class="filter-head">
      <h3>Filter Data Raport</h3>
      <span class="filter-summary" id="filterSummary" aria-live="polite">{{ $siswas->count() ? 'Menampilkan '.$siswas->count().' dari '.$siswas->count().' siswa' : '' }}</span>
    </div>

    @if ($batasKelas !== null && count($batasKelas) === 0)
      <div class="empty-state" style="padding:18px 0;">
        <p>Akun Anda belum ditetapkan sebagai wali kelas.</p>
        <span class="empty-sub">Minta Admin memilih Anda di Data Siswa &rarr; Wali Kelas.</span>
      </div>
    @else
    <div class="kelas-grid is-compact kelas-filter" role="radiogroup" aria-label="Filter kelas">
      @if ($batasKelas === null)
        <button type="button" class="kelas-card active kelas-all" data-kelas="" role="radio" aria-checked="true">
          <span class="kelas-icon">{!! $icon !!}</span>
          <span class="kelas-info">
            <span class="kelas-name">Semua Kelas</span>
            <span class="kelas-count">{{ $siswas->count() }} siswa</span>
          </span>
          <span class="kelas-check">{!! $check !!}</span>
        </button>
        @foreach ($kelasList as $k)
          <button type="button" class="kelas-card" data-kelas="{{ $k }}" role="radio" aria-checked="false">
            <span class="kelas-icon">{!! $icon !!}</span>
            <span class="kelas-info">
              <span class="kelas-name">{{ $k }}</span>
              <span class="kelas-count">{{ $jumlahKelas[$k] ?? 0 }} siswa</span>
            </span>
            <span class="kelas-check">{!! $check !!}</span>
          </button>
        @endforeach
      @else
        {{-- Wali kelas: hanya kelas yang ia ampu, langsung terpilih --}}
        @foreach ($batasKelas as $i => $b)
          @php
            $jml = $siswas->filter(fn ($x) => $x->kelas === $b['tingkat'] && (! $b['rombel'] || $x->rombel === $b['rombel']))->count();
            $namaKelas = trim($b['tingkat'] . ' ' . ($b['rombel'] ?? ''));
          @endphp
          <button type="button" class="kelas-card {{ $i === 0 ? 'active' : '' }}" data-kelas="{{ $b['tingkat'] }}" data-rombel="{{ $b['rombel'] }}" role="radio" aria-checked="{{ $i === 0 ? 'true' : 'false' }}">
            <span class="kelas-icon">{!! $icon !!}</span>
            <span class="kelas-info">
              <span class="kelas-name">{{ $namaKelas }}</span>
              <span class="kelas-count">{{ $jml }} siswa</span>
            </span>
            <span class="kelas-check">{!! $check !!}</span>
          </button>
        @endforeach
      @endif
    </div>
    @endif

    <div class="rombel-picker" id="rombelPicker" hidden>
      <span class="rombel-label" id="rombelLabel">Rombel</span>
      <div class="rombel-row" role="radiogroup" aria-label="Filter rombel">
        <button type="button" class="rombel-btn active" data-rombel="">Semua <small>0</small></button>
        @foreach (\App\Models\Siswa::ROMBEL_LIST as $r)
          <button type="button" class="rombel-btn" data-rombel="{{ $r }}">{{ $r }} <small>0</small></button>
        @endforeach
        <button type="button" class="rombel-btn" data-rombel="-" hidden>Belum diatur <small>0</small></button>
      </div>
    </div>

    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
      <input type="search" id="raportSearch" placeholder="Cari nama siswa..." autocomplete="off" aria-label="Cari nama siswa">
    </div>
  </div>

  @if ($siswas->count())
  <div id="hapusBar" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
    <button type="button" id="hapusTerpilihBtn" class="btn btn-outline" style="display:none;color:#dc2626;border-color:#fecaca;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
      Hapus Terpilih (<span id="hapusTerpilihCount">0</span>)
    </button>
    <button type="button" id="hapusKelasBtn" class="btn btn-outline" style="display:none;color:#dc2626;border-color:#fecaca;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
      <span id="hapusKelasLabel">Hapus Raport Kelas</span>
    </button>
  </div>

  <form id="hapusTerpilihForm" method="POST" action="{{ route('raport.bulk-destroy') }}" style="display:none;">
    @csrf
    @method('DELETE')
  </form>
  <form id="hapusKelasForm" method="POST" action="{{ route('raport.destroy-kelas') }}" style="display:none;">
    @csrf
    @method('DELETE')
    <input type="hidden" name="kelas" id="hapusKelasInput">
    <input type="hidden" name="rombel" id="hapusRombelInput">
  </form>
  @endif

  <div class="panel">
    <table>
      <thead><tr><th style="width:40px;"><input type="checkbox" id="pilihSemuaRaport" aria-label="Pilih semua"></th><th>Nama Siswa</th><th>Kelas</th><th>Rata-rata</th><th>Predikat</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        @forelse ($siswas as $s)
          @php $p = $s->predikat(); @endphp
          <tr class="raport-row" data-kelas="{{ $s->kelas }}" data-rombel="{{ $s->rombel }}" data-nama="{{ mb_strtolower($s->nama) }}">
            <td><input type="checkbox" class="raport-check" value="{{ $s->id }}" aria-label="Pilih {{ $s->nama }}"></td>
            <td class="student-name">{{ $s->nama }}</td>
            <td>{{ $s->kelas }}{{ $s->rombel ? ' '.$s->rombel : '' }}</td>
            <td>{{ $s->rataRata() }}</td>
            <td><span class="predikat {{ $p['class'] }}">{{ $p['label'] }}</span></td>
            <td>
              <div class="row-actions">
                <a href="{{ route('raport.show', $s) }}" title="Lihat">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                </a>
                <form method="POST" action="{{ route('raport.destroy', $s) }}" class="form-hapus-raport" data-nama="{{ $s->nama }}">
                  @csrf @method('DELETE')
                  <button type="submit" class="danger" title="Hapus data raport">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty-state"><p>Belum ada data raport</p></div></td></tr>
        @endforelse
        <tr id="filterEmpty" hidden>
          <td colspan="6">
            <div class="empty-state">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
              <p>Siswa tidak ditemukan</p>
              <span class="empty-sub">Tidak ada data siswa yang sesuai dengan filter atau pencarian Anda.</span>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <script>
  (function () {
    const chips = Array.from(document.querySelectorAll('.kelas-filter .kelas-card'));
    const rows = Array.from(document.querySelectorAll('.raport-row'));
    const search = document.getElementById('raportSearch');
    const empty = document.getElementById('filterEmpty');
    const summary = document.getElementById('filterSummary');
    const batas = @json($batasKelas);          // null = Admin (semua kelas); array = kelas wali kelas
    const terkunci = batas !== null;
    let kelas = '';
    let rombel = '';
    if (terkunci && batas.length) {            // wali kelas: kelasnya langsung terpilih
      kelas = batas[0].tingkat;
      rombel = batas[0].rombel || '';
    }
    const rombelPicker = document.getElementById('rombelPicker');
    const rombelLabel = document.getElementById('rombelLabel');
    const rombelBtns = Array.from(document.querySelectorAll('#rombelPicker .rombel-btn'));

    // Tampilkan pilihan rombel setelah sebuah kelas dipilih, lengkap dengan jumlahnya
    function refreshRombel() {
      // wali kelas yang sudah terkunci ke satu rombel tidak perlu pilihan rombel
      rombelPicker.hidden = !kelas || (terkunci && rombel !== '');
      if (rombelPicker.hidden) return;
      rombelLabel.textContent = 'Rombel ' + kelas;
      const inKelas = rows.filter(r => r.dataset.kelas === kelas);
      rombelBtns.forEach(b => {
        const v = b.dataset.rombel;
        const n = v === '' ? inKelas.length : inKelas.filter(r => (r.dataset.rombel || '-') === v).length;
        b.querySelector('small').textContent = n;
        if (v === '-') b.hidden = n === 0;
        b.classList.toggle('active', v === rombel);
      });
    }

    let apply = function () {
      const q = search.value.trim().toLowerCase();
      let shown = 0;
      rows.forEach(r => {
        const rr = r.dataset.rombel || '-';
        const ok = (!kelas || r.dataset.kelas === kelas) && (!rombel || rr === rombel) && (!q || r.dataset.nama.includes(q));
        r.hidden = !ok;
        if (ok) shown++;
      });
      if (empty) empty.hidden = !(rows.length && shown === 0);
      summary.textContent = rows.length ? 'Menampilkan ' + shown + ' dari ' + rows.length + ' siswa' : '';
    };

    chips.forEach(chip => chip.addEventListener('click', () => {
      kelas = chip.dataset.kelas;
      rombel = chip.dataset.rombel || '';
      refreshRombel();
      chips.forEach(c => {
        const on = c === chip;
        c.classList.toggle('active', on);
        c.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      apply();
    }));

    rombelBtns.forEach(b => b.addEventListener('click', () => {
      rombel = b.dataset.rombel;
      refreshRombel();
      apply();
    }));

    search.addEventListener('input', () => apply());

    // ---------- Hapus data raport ----------
    const pilihSemua = document.getElementById('pilihSemuaRaport');
    const hapusTerpilihBtn = document.getElementById('hapusTerpilihBtn');
    const hapusTerpilihCount = document.getElementById('hapusTerpilihCount');
    const hapusTerpilihForm = document.getElementById('hapusTerpilihForm');
    const hapusKelasBtn = document.getElementById('hapusKelasBtn');
    const hapusKelasLabel = document.getElementById('hapusKelasLabel');
    const hapusKelasForm = document.getElementById('hapusKelasForm');

    const cek = r => r.querySelector('.raport-check');
    const terpilih = () => rows.filter(r => !r.hidden && cek(r) && cek(r).checked);
    const rowsKelas = () => rows.filter(r => r.dataset.kelas === kelas && (!rombel || (r.dataset.rombel || '-') === rombel));

    function refreshHapus() {
      // baris yang tersembunyi oleh filter tidak boleh ikut terhapus
      rows.forEach(r => { if (r.hidden && cek(r)) cek(r).checked = false; });

      const n = terpilih().length;
      if (hapusTerpilihBtn) {
        hapusTerpilihBtn.style.display = n ? 'inline-flex' : 'none';
        hapusTerpilihCount.textContent = n;
      }
      if (pilihSemua) {
        const tampil = rows.filter(r => !r.hidden);
        pilihSemua.checked = tampil.length > 0 && n === tampil.length;
        pilihSemua.indeterminate = n > 0 && n < tampil.length;
      }
      if (hapusKelasBtn) {
        hapusKelasBtn.style.display = kelas ? 'inline-flex' : 'none';
        if (kelas) hapusKelasLabel.textContent = 'Hapus Raport ' + kelas + (rombel && rombel !== '-' ? ' ' + rombel : '') + ' (' + rowsKelas().length + ' siswa)';
      }
    }

    // pasang di atas apply() agar bar ikut berubah saat filter/pencarian berganti
    const applyAsli = apply;
    apply = function () { applyAsli(); refreshHapus(); };

    if (pilihSemua) {
      pilihSemua.addEventListener('change', () => {
        rows.forEach(r => { if (!r.hidden && cek(r)) cek(r).checked = pilihSemua.checked; });
        refreshHapus();
      });
    }
    rows.forEach(r => cek(r) && cek(r).addEventListener('change', refreshHapus));

    document.querySelectorAll('.form-hapus-raport').forEach(f => f.addEventListener('submit', e => {
      if (!confirm('Hapus data raport ' + f.dataset.nama + '?\nSemua nilainya akan dihapus. Data siswa tetap ada.')) e.preventDefault();
    }));

    if (hapusTerpilihBtn) hapusTerpilihBtn.addEventListener('click', () => {
      const dipilih = terpilih();
      if (!dipilih.length) return;
      if (!confirm('Hapus data raport ' + dipilih.length + ' siswa terpilih?\nSemua nilainya akan dihapus dan tidak bisa dikembalikan. Data siswa tetap ada.')) return;
      hapusTerpilihForm.querySelectorAll('input[name="ids[]"]').forEach(i => i.remove());
      dipilih.forEach(r => {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = 'ids[]'; i.value = cek(r).value;
        hapusTerpilihForm.appendChild(i);
      });
      hapusTerpilihForm.submit();
    });

    if (hapusKelasBtn) hapusKelasBtn.addEventListener('click', () => {
      if (!kelas) return;
      const nama = kelas + (rombel && rombel !== '-' ? ' ' + rombel : '');
      const n = rowsKelas().length;
      if (!confirm('Hapus SEMUA data raport ' + nama + ' (' + n + ' siswa)?\nSemua nilainya akan dihapus dan tidak bisa dikembalikan. Data siswa tetap ada.')) return;
      document.getElementById('hapusKelasInput').value = kelas;
      document.getElementById('hapusRombelInput').value = rombel;
      hapusKelasForm.submit();
    });

    refreshRombel();
    apply();
  })();
  </script>
@endsection
