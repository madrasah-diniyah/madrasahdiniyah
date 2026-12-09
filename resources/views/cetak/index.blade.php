@extends('layouts.app')

@section('title', 'Cetak Raport')
@section('greet-title', 'Cetak Raport')
@section('greet-sub', 'Cetak raport santri dalam format PDF.')

@section('content')
  <div class="page-header"><div><h2>Cetak Raport</h2><p>Pilih kelas, siswa, dan jenis raport untuk mencetak.</p></div></div>

  <div class="two-col">
    <div class="panel pad-all">
      <form method="GET" action="{{ route('cetak.index') }}">
        <div class="form-grid">
          <div class="field"><label for="comboKelasInput">Pilih Kelas</label>
            <div class="combo" data-combo="kelas">
              <input type="hidden" name="kelas" value="{{ $kelas }}">
              <input type="text" class="combo-input" id="comboKelasInput" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="comboKelasList" autocomplete="off" placeholder="Pilih atau ketik kelas..." value="{{ $kelas }}">
              <span class="combo-chev"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></span>
              <div class="combo-list" id="comboKelasList" role="listbox">
                @foreach ($kelasList as $k)
                  <div class="combo-item {{ $kelas === $k ? 'selected' : '' }}" role="option" data-value="{{ $k }}" data-label="{{ $k }}">{{ $k }}</div>
                @endforeach
                <div class="combo-empty" hidden>Kelas tidak ditemukan</div>
              </div>
            </div>
          </div>
          <div class="field"><label>Pilih Rombel</label>
            <input type="hidden" name="rombel" id="cetakRombel" value="{{ $rombel }}">
            <div class="rombel-row">
              <button type="button" class="rombel-btn {{ $rombel === '' ? 'active' : '' }}" data-rombel="">Semua</button>
              @foreach ($rombelList as $r)
                <button type="button" class="rombel-btn {{ $rombel === $r ? 'active' : '' }}" data-rombel="{{ $r }}">{{ $r }}</button>
              @endforeach
            </div>
          </div>
          <div class="field full"><label for="comboSiswaInput">Pilih Siswa</label>
            @php
              $siswaTerpilih = $siswaDiKelas->firstWhere('id', $siswaId);
              $labelSiswa = $siswaTerpilih ? $siswaTerpilih->nama . ($siswaTerpilih->rombel ? ' — ' . $siswaTerpilih->rombel : '') : '';
            @endphp
            <div class="combo" data-combo="siswa">
              <input type="hidden" name="siswa_id" value="{{ $siswaId ?: '' }}">
              <input type="text" class="combo-input" id="comboSiswaInput" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="comboSiswaList" autocomplete="off" placeholder="{{ $siswaDiKelas->count() ? 'Pilih atau ketik nama siswa...' : 'Tidak ada siswa' }}" value="{{ $labelSiswa }}" {{ $siswaDiKelas->count() ? '' : 'disabled' }}>
              <span class="combo-chev"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></span>
              <div class="combo-list" id="comboSiswaList" role="listbox">
                @foreach ($siswaDiKelas as $s)
                  @php $lbl = $s->nama . ($s->rombel ? ' — ' . $s->rombel : ''); @endphp
                  <div class="combo-item {{ $siswaId == $s->id ? 'selected' : '' }}" role="option" data-value="{{ $s->id }}" data-label="{{ $lbl }}">{{ $lbl }}</div>
                @endforeach
                <div class="combo-empty" hidden>Siswa tidak ditemukan</div>
              </div>
            </div>
          </div>
          <div class="field full"><label>Jenis Raport</label>
            <select name="jenis" onchange="this.form.submit()">
              @foreach ($jenisList as $j)<option {{ $jenis === $j ? 'selected' : '' }}>{{ $j }}</option>@endforeach
            </select>
          </div>
        </div>
      </form>
      <div class="modal-foot" style="justify-content:flex-start;">
        <a class="btn btn-primary"
           href="{{ $siswaId ? route('cetak.pdf', ['siswa_id' => $siswaId, 'jenis' => $jenis]) : '#' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 8.5V4h11v4.5"/><rect x="3.5" y="8.5" width="17" height="7.5" rx="1.6"/><path d="M6.5 14.5v5h11v-5"/></svg>
          Unduh PDF
        </a>
        @php $jumlahAktif = $siswaDiKelas->where('status', 'Aktif')->count(); @endphp
        <a class="btn btn-outline {{ $jumlahAktif ? '' : 'is-disabled' }}" id="cetakSemuaBtn"
           href="{{ $jumlahAktif ? route('cetak.pdf.semua', ['kelas' => $kelas, 'rombel' => $rombel, 'jenis' => $jenis]) : '#' }}"
           title="Unduh raport seluruh siswa aktif {{ trim($kelas.' '.$rombel) }} dalam satu file PDF">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 7V4h9a2 2 0 0 1 2 2v10"/><rect x="5" y="7" width="12" height="13" rx="2"/><path d="M8.5 12h5M8.5 15.5h5"/></svg>
          Cetak Semua ({{ $jumlahAktif }} siswa)
        </a>
      </div>
    </div>
    <div class="panel pad-all">
      <p class="section-title" style="margin-bottom:14px;">Preview Raport</p>
      <div class="raport-preview">
        <h4>{{ $jenis }}</h4>
        <p class="sub-c">{{ $siswa->nama ?? '—' }} &middot; {{ $kelas }} &middot; TP {{ $raport['tahun'] ?? '' }}</p>
        <table>
          <thead><tr><th>Nama Kitab</th><th>Nilai</th></tr></thead>
          <tbody>
            @forelse (($raport['rows'] ?? []) as $r)
              <tr><td>{{ $r['kitab'] }}</td><td class="student-name">{{ $r['nilai'] ?? '-' }}</td></tr>
            @empty
              <tr><td colspan="2">Belum ada siswa yang dipilih</td></tr>
            @endforelse
          </tbody>
        </table>
        <div class="split-foot" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);">
          @if (($raport['rata'] ?? null) !== null)
            <span style="font-weight:700;font-size:13.4px;">Rata-rata: {{ $raport['rata'] }}</span>
            <span class="predikat {{ $raport['rataKelas'] }}">{{ $raport['rataLabel'] }}</span>
          @else
            <span style="font-weight:700;font-size:13.4px;">Rata-rata: -</span>
            <span style="color:var(--text-soft);font-weight:600;font-size:12.6px;">Nilai belum diisi</span>
          @endif
        </div>
      </div>
    </div>
  </div>
  <script>
    var semuaBtn = document.getElementById('cetakSemuaBtn');
    if (semuaBtn) {
      semuaBtn.addEventListener('click', function () {
        if (window.showToast) window.showToast('Menyiapkan PDF semua raport, mohon tunggu sebentar...');
      });
    }
    var cetakForm = document.querySelector('form[action="{{ route('cetak.index') }}"]');
    var siswaHidden = cetakForm.querySelector('input[name="siswa_id"]');

    // Ganti kelas / rombel -> pilihan siswa lama tidak ikut terkirim, controller memilih siswa pertama
    function resetSiswaLalu(submit) {
      if (siswaHidden) siswaHidden.disabled = true;
      submit();
    }

    document.querySelectorAll('.rombel-btn').forEach(function (b) {
      b.addEventListener('click', function () {
        document.getElementById('cetakRombel').value = b.dataset.rombel;
        resetSiswaLalu(function () { cetakForm.submit(); });
      });
    });

    // Combobox: bisa diklik untuk memilih, bisa diketik untuk mencari
    document.querySelectorAll('[data-combo]').forEach(function (root) {
      var type = root.dataset.combo;
      var input = root.querySelector('.combo-input');
      var hidden = root.querySelector('input[type="hidden"]');
      var items = Array.prototype.slice.call(root.querySelectorAll('.combo-item'));
      var emptyMsg = root.querySelector('.combo-empty');
      var currentLabel = input.value;
      var currentValue = hidden.value;
      var active = -1;

      function visibleItems() { return items.filter(function (i) { return !i.hidden; }); }

      function setActive(i) {
        var vis = visibleItems();
        active = vis.length ? Math.max(0, Math.min(i, vis.length - 1)) : -1;
        items.forEach(function (el) { el.classList.remove('active'); });
        if (active >= 0) {
          vis[active].classList.add('active');
          vis[active].scrollIntoView({ block: 'nearest' });
        }
      }

      function filter() {
        var q = input.value.trim().toLowerCase();
        items.forEach(function (i) { i.hidden = q !== '' && i.dataset.label.toLowerCase().indexOf(q) === -1; });
        emptyMsg.hidden = visibleItems().length > 0;
        setActive(0);
      }

      function open(showAll) {
        if (showAll) items.forEach(function (i) { i.hidden = false; });
        emptyMsg.hidden = true;
        root.classList.add('open');
        input.setAttribute('aria-expanded', 'true');
        var sel = root.querySelector('.combo-item.selected');
        if (showAll && sel) { setActive(visibleItems().indexOf(sel)); } else { setActive(0); }
      }

      function close(restore) {
        root.classList.remove('open');
        input.setAttribute('aria-expanded', 'false');
        if (restore) input.value = currentLabel;
      }

      function choose(item) {
        if (!item) return;
        if (item.dataset.value === currentValue) { close(true); return; }
        hidden.value = item.dataset.value;
        input.value = item.dataset.label;
        currentLabel = item.dataset.label;
        currentValue = item.dataset.value;
        close(false);
        if (type === 'kelas') {
          document.getElementById('cetakRombel').value = '';
        }
        // Ganti kelas -> siswa harus dipilih ulang; ganti siswa -> kirim siswa_id baru
        if (type === 'kelas') { resetSiswaLalu(function () { cetakForm.submit(); }); } else { cetakForm.submit(); }
      }

      input.addEventListener('focus', function () { input.select(); open(true); });
      input.addEventListener('click', function () { if (!root.classList.contains('open')) { input.select(); open(true); } });
      input.addEventListener('input', function () { root.classList.add('open'); input.setAttribute('aria-expanded', 'true'); filter(); });

      input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          if (!root.classList.contains('open')) { open(true); } else { setActive(active + 1); }
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          setActive(active - 1);
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (root.classList.contains('open')) choose(visibleItems()[active]);
        } else if (e.key === 'Escape' || e.key === 'Tab') {
          close(true);
        }
      });

      root.querySelector('.combo-chev').addEventListener('mousedown', function (e) {
        e.preventDefault();
        if (input.disabled) return;
        if (root.classList.contains('open')) { close(true); } else { input.focus(); }
      });

      root.querySelector('.combo-list').addEventListener('mousedown', function (e) {
        var el = e.target.closest('.combo-item');
        if (el) { e.preventDefault(); choose(el); }
      });

      document.addEventListener('mousedown', function (e) {
        if (!root.contains(e.target) && root.classList.contains('open')) close(true);
      });
    });
  </script>
@endsection
