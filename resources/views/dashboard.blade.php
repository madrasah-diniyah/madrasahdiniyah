@extends('layouts.app')

@section('title', 'Beranda')
@section('greet-title', "Assalamu'alaikum, " . auth()->user()->name)
@section('greet-sub', 'Selamat datang kembali di sistem informasi Madrasah Diniyah.')

@section('content')
  <div class="hero">
    <div class="hero-text">
      <h2>Selamat bertugas, Ustadz </h2>
      <p>Kelola data santri, nilai raport, dan kegiatan Madrasah Diniyah Miftahul Ulum dalam satu sistem yang rapi dan mudah digunakan.</p>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 14.6c2.7.3 4.5 2.2 4.5 5.4"/></svg></div>
      <div><p class="stat-label">Total Siswa</p><p class="stat-value">{{ $totalSiswa }}</p><p class="stat-foot">Siswa Aktif</p></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.2C4 4.5 4.6 4 5.3 4H11a2 2 0 0 1 2 2v14a1.6 1.6 0 0 0-1.6-1.6H4Z"/><path d="M20 5.2c0-.7-.6-1.2-1.3-1.2H13a2 2 0 0 0-2 2v14a1.6 1.6 0 0 1 1.6-1.6H20Z"/></svg></div>
      <div><p class="stat-label">Jumlah Kelas</p><p class="stat-value">{{ $jumlahKelas }}</p><p class="stat-foot">Kelas Diniyah</p></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="12" width="3.6" height="8" rx="0.8"/><rect x="10.2" y="7" width="3.6" height="13" rx="0.8"/><rect x="16.4" y="3.5" width="3.6" height="16.5" rx="0.8"/></svg></div>
      <div><p class="stat-label">Raport Selesai</p><p class="stat-value">{{ $raportPct }}%</p><p class="stat-foot">Sudah Diisi</p></div>
    </div>
  </div>

  <p class="section-title">Akses Cepat</p>
  <div class="quick-grid">
    <a class="quick-card" href="{{ route('siswa.index') }}"><div class="quick-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/></svg></div><span>Data Siswa</span></a>
    <a class="quick-card" href="{{ route('raport.input') }}"><div class="quick-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3z"/></svg></div><span>Input Nilai</span></a>
    <a class="quick-card" href="{{ route('raport.data') }}"><div class="quick-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.2C4 4.5 4.6 4 5.3 4H11a2 2 0 0 1 2 2v14a1.6 1.6 0 0 0-1.6-1.6H4Z"/></svg></div><span>Raport Siswa</span></a>
    <a class="quick-card" href="{{ route('cetak.index') }}"><div class="quick-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 8.5V4h11v4.5"/><rect x="3.5" y="8.5" width="17" height="7.5" rx="1.6"/><path d="M6.5 14.5v5h11v-5"/></svg></div><span>Cetak Raport</span></a>
  </div>

  @php $isAdmin = auth()->user()->isAdmin(); @endphp
  <div class="two-col" style="grid-template-columns:1fr;">
    <div class="panel">
      <p class="section-title">Siswa Terbaru <a href="{{ route('siswa.index') }}" class="link-all">Lihat Semua</a></p>
      <table>
        <thead><tr><th>Nama Siswa</th><th>Kelas</th><th>Wali Kelas</th><th>Status</th></tr></thead>
        <tbody>
          @forelse ($siswaTerbaru as $s)
            <tr>
              <td class="student-name">{{ $s->nama }}</td>
              <td>{{ $s->kelas }}</td>
              <td>{{ $s->wali_kelas }}</td>
              <td>
                @if ($s->status === 'Aktif')
                  <span class="badge badge-green"><span class="badge-dot-i"></span>Aktif</span>
                @else
                  <span class="badge badge-gray"><span class="badge-dot-i"></span>Tidak Aktif</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4"><div class="empty-state"><p>Belum ada data siswa</p></div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
