@extends('layouts.app')

@section('title', 'Keaktifan')
@section('greet-title', 'Keaktifan')
@section('greet-sub', 'Pantau keaktifan dan kehadiran santri.')

@section('content')
  <div class="page-header">
    <div><h2>Keaktifan</h2><p>Riwayat absensi yang sudah tersimpan.</p></div>
  </div>

  <div class="tabs">
    <a href="{{ route('keaktifan.index') }}" class="tab-btn">Absensi Harian</a>
    <a href="{{ route('keaktifan.data') }}" class="tab-btn active">Data Absensi</a>
  </div>

  <div class="card-grid-3">
    <div class="mini-stat"><p class="n">{{ $sakit }}</p><p class="l">Sakit</p></div>
    <div class="mini-stat"><p class="n">{{ $izin }}</p><p class="l">Izin</p></div>
    <div class="mini-stat"><p class="n">{{ $alpa }}</p><p class="l">Tanpa Keterangan</p></div>
  </div>

  {{-- Filter: kelas, rombel, bulan --}}
  <form method="GET" action="{{ route('keaktifan.data') }}" class="panel pad-all" id="dataFilterForm" style="margin-bottom:18px;">
    <div class="form-grid">
      @if (count($kelasList) > 1)
        <div class="field">
          <label>Kelas</label>
          <select name="kelas" onchange="this.form.submit()">
            @foreach ($kelasList as $k)
              <option value="{{ $k }}" {{ $selectedKelas === $k ? 'selected' : '' }}>{{ $k }}</option>
            @endforeach
          </select>
        </div>
      @else
        <div class="field">
          <label>Kelas</label>
          <input value="{{ $selectedKelas }}" disabled>
          <input type="hidden" name="kelas" value="{{ $selectedKelas }}">
        </div>
      @endif

      <div class="field">
        <label>Rombel</label>
        <select name="rombel" onchange="this.form.submit()">
          <option value="" {{ $selectedRombel === '' ? 'selected' : '' }}>Semua Rombel</option>
          @foreach (\App\Models\Siswa::rombelTersedia() as $r)
            <option value="{{ $r }}" {{ $selectedRombel === $r ? 'selected' : '' }}>{{ $r }}</option>
          @endforeach
        </select>
      </div>

      <div class="field">
        <label>Bulan</label>
        <input type="month" name="bulan" value="{{ $bulan }}" onchange="this.form.submit()">
      </div>
    </div>
  </form>

  <div class="panel">
    <table>
      <thead><tr><th>Nama Siswa</th><th>Rombel</th><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        @forelse ($riwayat as $k)
          <tr>
            <td class="student-name">{{ $k->siswa->nama ?? '—' }}</td>
            <td>{{ $k->siswa->rombel ?? '-' }}</td>
            <td>{{ $k->tanggal->translatedFormat('d F Y') }}</td>
            <td>
              @if ($k->jenis === 'Sakit')
                <span class="badge badge-yellow">Sakit</span>
              @elseif ($k->jenis === 'Izin')
                <span class="badge badge-green">Izin</span>
              @else
                <span class="badge badge-red">Alfa</span>
              @endif
            </td>
            <td style="color:var(--text-mid);">{{ $k->keterangan ?: '-' }}</td>
            <td>
              <div class="row-actions">
                <form method="POST" action="{{ route('keaktifan.destroy', $k) }}" data-confirm-delete="Hapus catatan {{ $k->siswa->nama ?? '' }} tanggal {{ $k->tanggal->translatedFormat('d F Y') }}?">
                  @csrf @method('DELETE')
                  <button type="submit" class="danger" title="Hapus">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M6.5 7 7.3 19a2 2 0 0 0 2 1.8h5.4a2 2 0 0 0 2-1.8L17.5 7"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty-state"><p>Belum ada catatan Sakit/Izin/Alfa pada bulan ini.</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection
