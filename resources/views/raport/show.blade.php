@extends('layouts.app')

@section('title', 'Detail Raport')
@section('greet-title', 'Detail Raport')
@section('greet-sub', $siswa->nama . ' — ' . $siswa->kelas)

@section('content')
  @php $p = $siswa->predikat(); @endphp
  <div class="page-header">
    <div><h2>Detail Raport</h2><p>{{ $siswa->nama }} &middot; {{ $siswa->kelas }}</p></div>
    <a href="{{ route('raport.data') }}" class="btn btn-outline">&larr; Kembali</a>
  </div>

  <div class="panel pad-all" style="max-width:560px;">
    <table>
      <thead><tr><th>Mata Pelajaran</th><th>Nilai</th></tr></thead>
      <tbody>
        @forelse ($siswa->raports as $r)
          <tr><td>{{ $r->mapel }}</td><td class="student-name">{{ $r->nilai }}</td></tr>
        @empty
          <tr><td colspan="2"><div class="empty-state"><p>Belum ada nilai</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
    <div class="split-foot" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);">
      <span style="font-weight:700;font-size:13.4px;">Rata-rata: {{ $siswa->rataRata() }}</span>
      <span class="predikat {{ $p['class'] }}">{{ $p['label'] }}</span>
    </div>
  </div>
@endsection
