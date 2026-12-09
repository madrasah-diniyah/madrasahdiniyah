@extends('layouts.app')

@section('title', 'Pengaturan')
@section('greet-title', 'Pengaturan')
@section('greet-sub', 'Kelola informasi madrasah dan akun Anda.')

@section('content')
  <div class="page-header"><div><h2>Pengaturan</h2><p>Kelola informasi umum madrasah dan akun admin.</p></div></div>

  <div class="two-col">
    <div class="panel pad-all">
      <p class="section-title">Informasi Madrasah</p>
      @unless ($isAdmin)
        <p style="font-size:12.5px;color:#92400E;background:#FEF3C7;border:1px solid #FDE68A;padding:10px 14px;border-radius:10px;margin-bottom:14px;">
          Hanya Admin yang dapat mengubah informasi madrasah ini. Anda bisa melihatnya, tapi tidak bisa menyimpan perubahan.
        </p>
      @endunless
      <form method="POST" action="{{ route('pengaturan.update') }}">
        @csrf
        <div class="form-grid">
          <div class="field full"><label>Nama Madrasah</label><input name="nama_madrasah" value="{{ $pengaturan->nama_madrasah }}" required {{ $isAdmin ? '' : 'disabled' }}></div>
          <div class="field"><label>Alamat</label><input name="alamat" value="{{ $pengaturan->alamat }}" {{ $isAdmin ? '' : 'disabled' }}></div>
          <div class="field"><label>Tahun Pelajaran Aktif</label><input name="tahun_pelajaran" value="{{ $pengaturan->tahun_pelajaran }}" required {{ $isAdmin ? '' : 'disabled' }}></div>
          <div class="field full"><label>Email Admin</label><input name="email" type="email" value="{{ $pengaturan->email }}" {{ $isAdmin ? '' : 'disabled' }}></div>
        </div>
        @if ($isAdmin)
          <div class="modal-foot" style="justify-content:flex-start;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </div>
        @endif
      </form>
    </div>
    <div class="panel pad-all">
      <p class="section-title">Akun Admin</p>
      <div class="form-grid">
        <div class="field full"><label>Nama Wali Kelas</label><input value="{{ auth()->user()->name }}" disabled></div>
        <div class="field full"><label>Kelas Diampu</label><input value="{{ auth()->user()->isWaliKelas() ? (auth()->user()->kelasDitugaskan?->nama ?? '-') : '-' }}" disabled></div>
        <div class="field full"><label>Kata Sandi Baru</label><input type="password" placeholder="••••••••" disabled></div>
      </div>
      <p style="font-size:12px;color:var(--text-soft);font-weight:500;margin-top:12px;">
        Fitur manajemen akun (autentikasi) belum diaktifkan pada versi ini &mdash; tambahkan
        <code>laravel/breeze</code> atau <code>laravel/fortify</code> untuk login &amp; manajemen akun sungguhan.
      </p>
    </div>
  </div>
@endsection
