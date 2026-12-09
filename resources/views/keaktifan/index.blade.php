@extends('layouts.app')

@section('title', 'Keaktifan')
@section('greet-title', 'Keaktifan')
@section('greet-sub', 'Pantau keaktifan dan kehadiran santri.')

@section('content')
  <div class="page-header">
    <div><h2>Keaktifan</h2><p>Absensi harian per kelas dan rombel.</p></div>
  </div>

  <div class="tabs">
    <a href="{{ route('keaktifan.index') }}" class="tab-btn active">Absensi Harian</a>
    <a href="{{ route('keaktifan.data') }}" class="tab-btn">Data Absensi</a>
  </div>

  <div class="card-grid-3">
    <div class="mini-stat"><p class="n">{{ $sakit }}</p><p class="l">Sakit bulan ini</p></div>
    <div class="mini-stat"><p class="n">{{ $izin }}</p><p class="l">Izin bulan ini</p></div>
    <div class="mini-stat"><p class="n">{{ $alpa }}</p><p class="l">Tanpa Keterangan</p></div>
  </div>

  {{-- Form filter: kelas, rombel, tanggal. Setiap perubahan memuat ulang halaman ini via GET. --}}
  <form method="GET" action="{{ route('keaktifan.index') }}" id="filterForm">
    <input type="hidden" name="kelas" id="filterKelas" value="{{ $selectedKelas }}">
    <input type="hidden" name="rombel" id="filterRombel" value="{{ $selectedRombel }}">

    <div class="panel pad-all">
      {{-- 1. Pilih Kelas --}}
      <div class="field full kelas-picker">
        <label id="kelasLabel">{{ count($kelasList) === 1 ? 'Kelas Anda' : 'Pilih Kelas' }}</label>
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

      {{-- 2. Pilih Rombel (wajib pilih A atau B, tidak digabung) --}}
      <div class="rombel-picker" id="rombelPicker" {{ $selectedKelas ? '' : 'hidden' }}>
        <span class="rombel-label">Pilih Rombel</span>
        <div class="rombel-row" id="rombelRow" role="radiogroup" aria-label="Rombel">
          @foreach (\App\Models\Siswa::rombelTersedia() as $r)
            <button type="button" class="rombel-btn {{ $selectedRombel === $r ? 'active' : '' }}" data-rombel="{{ $r }}">
              {{ $r }} <small>{{ $jumlahRombel[$r] ?? 0 }}</small>
            </button>
          @endforeach
        </div>
      </div>

      {{-- 3. Pilih Tanggal --}}
      <div class="field" style="max-width:220px;margin-top:16px;">
        <label>Tanggal</label>
        <input type="date" name="tanggal" id="filterTanggal" value="{{ $tanggal }}" {{ ($selectedKelas && $selectedRombel) ? '' : 'disabled' }}>
      </div>
    </div>
  </form>

  {{-- 4. Daftar siswa + absensi --}}
  <div class="panel pad-all" style="margin-top:18px;">
    @if (! $selectedKelas || ! $selectedRombel)
      <div class="empty-state"><p>Pilih kelas dan rombel terlebih dahulu untuk menampilkan daftar siswa.</p></div>
    @elseif ($siswaList->isEmpty())
      <div class="empty-state"><p>Belum ada siswa aktif di {{ $selectedKelas }} {{ $selectedRombel }}.</p></div>
    @else
      <form method="POST" action="{{ route('keaktifan.absen') }}" id="absenForm">
        @csrf
        <input type="hidden" name="kelas" value="{{ $selectedKelas }}">
        <input type="hidden" name="rombel" value="{{ $selectedRombel }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">

        <table>
          <thead><tr><th>Nama Siswa</th><th style="text-align:right;">Status Kehadiran</th></tr></thead>
          <tbody>
            @foreach ($siswaList as $s)
              <tr>
                <td class="student-name">{{ $s->nama }}</td>
                <td>
                  <div class="rombel-row absen-row" data-siswa="{{ $s->id }}" style="justify-content:flex-end;">
                    @foreach (['Hadir', 'Sakit', 'Izin', 'Tanpa Keterangan'] as $jenis)
                      <button type="button"
                              class="rombel-btn absen-btn {{ $s->status_hari_ini === $jenis ? 'active' : '' }}"
                              data-jenis="{{ $jenis }}">{{ $jenis === 'Tanpa Keterangan' ? 'Alfa' : $jenis }}</button>
                    @endforeach
                    <input type="hidden" name="absen[{{ $s->id }}]" class="absen-input" value="{{ $s->status_hari_ini }}">
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>

        <div class="modal-foot" style="justify-content:flex-start;margin-top:20px;">
          <button type="submit" class="btn btn-primary">Simpan Absensi</button>
        </div>
      </form>
    @endif
  </div>
@endsection

@section('modals')
  <script>
    (function () {
      const filterForm = document.getElementById('filterForm');
      const filterKelas = document.getElementById('filterKelas');
      const filterRombel = document.getElementById('filterRombel');
      const filterTanggal = document.getElementById('filterTanggal');
      const kelasCards = Array.from(document.querySelectorAll('.kelas-card'));
      const rombelBtns = Array.from(document.querySelectorAll('#rombelPicker .rombel-btn'));

      kelasCards.forEach((card) => card.addEventListener('click', () => {
        const k = card.dataset.kelas;
        if (k === filterKelas.value) return;
        filterKelas.value = k;
        filterRombel.value = '';
        filterForm.submit();
      }));

      rombelBtns.forEach((btn) => btn.addEventListener('click', () => {
        const r = btn.dataset.rombel;
        if (r === filterRombel.value) return;
        filterRombel.value = r;
        filterForm.submit();
      }));

      if (filterTanggal) {
        filterTanggal.addEventListener('change', () => filterForm.submit());
      }

      // Tombol status kehadiran per siswa (Hadir/Sakit/Izin/Alfa).
      document.querySelectorAll('.absen-row').forEach((row) => {
        const input = row.querySelector('.absen-input');
        const btns = Array.from(row.querySelectorAll('.absen-btn'));
        btns.forEach((btn) => btn.addEventListener('click', () => {
          btns.forEach((b) => b.classList.toggle('active', b === btn));
          input.value = btn.dataset.jenis;
        }));
      });
    })();
  </script>
@endsection
