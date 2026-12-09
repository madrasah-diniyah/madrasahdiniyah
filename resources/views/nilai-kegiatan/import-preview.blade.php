@extends('layouts.app')

@section('title', 'Preview Import Nilai Kegiatan')
@section('greet-title', 'Nilai Kegiatan')
@section('greet-sub', 'Periksa data dari Excel sebelum disimpan.')

@section('content')
  <div class="page-header">
    <div>
      <h2>Preview Import</h2>
      <p>File: {{ $nama_file }}</p>
    </div>
    <a class="btn btn-outline" href="{{ route('nilai-kegiatan.index') }}">Batal</a>
  </div>

  <div class="panel pad-all" style="margin-bottom:14px;display:flex;gap:22px;flex-wrap:wrap;align-items:center;">
    <div><strong style="font-size:20px;">{{ $jumlah['total'] }}</strong><div style="font-size:12.6px;color:var(--text-mid);">Baris terbaca</div></div>
    <div><strong style="font-size:20px;color:var(--green-emerald-hover);">{{ $jumlah['baru'] }}</strong><div style="font-size:12.6px;color:var(--text-mid);">Nilai baru</div></div>
    <div><strong style="font-size:20px;color:#9A7517;">{{ $jumlah['timpa'] }}</strong><div style="font-size:12.6px;color:var(--text-mid);">Mengganti nilai lama</div></div>
    <div><strong style="font-size:20px;color:#C23F3F;">{{ $jumlah['gagal'] }}</strong><div style="font-size:12.6px;color:var(--text-mid);">Tidak bisa diproses</div></div>
    @if (($kosong ?? 0) > 0)
      <div><strong style="font-size:20px;color:var(--text-soft);">{{ $kosong }}</strong><div style="font-size:12.6px;color:var(--text-mid);">Sel nilai kosong (dilewati)</div></div>
    @endif
  </div>

  <form method="POST" action="{{ route('nilai-kegiatan.import.commit') }}" id="formCommit">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="pilih" id="pilihInput" value="">

    <div class="panel" style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th style="width:40px;"><input type="checkbox" id="pilihSemua" checked></th>
            <th>Baris</th><th>Nama Siswa</th><th>Kelas</th><th>Kegiatan</th><th>Nilai</th><th>Predikat</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($rows as $i => $r)
            @php $bisa = in_array($r['status'], ['baru', 'timpa'], true); @endphp
            <tr>
              <td>@if ($bisa)<input type="checkbox" class="pilih-baris" value="{{ $i }}" checked>@endif</td>
              <td>{{ $r['baris'] }}</td>
              <td class="student-name">{{ $r['nama'] }}</td>
              <td>{{ $r['kelas'] }}</td>
              <td>{{ $r['jenis'] }}</td>
              <td>
                {{ $r['nilai'] }}
                @if ($r['status'] === 'timpa')<span style="color:var(--text-mid);font-size:12px;">(sebelumnya {{ $r['nilai_lama'] }})</span>@endif
              </td>
              <td>{{ $r['predikat'] ?: '-' }}</td>
              <td>
                @if ($r['status'] === 'baru')
                  <span class="badge badge-green"><span class="badge-dot-i"></span>Baru</span>
                @elseif ($r['status'] === 'timpa')
                  <span class="badge badge-yellow"><span class="badge-dot-i"></span>Ganti nilai lama</span>
                @else
                  <span class="badge badge-red"><span class="badge-dot-i"></span>Tidak bisa</span>
                @endif
                @if ($r['catatan'])<div style="font-size:12px;color:var(--text-mid);margin-top:4px;">{{ $r['catatan'] }}</div>@endif
              </td>
            </tr>
          @empty
            <tr><td colspan="8"><div class="empty-state"><p>Tidak ada nilai yang terbaca. Pastikan kolom Nilai terisi angka, dan gunakan template dari tombol Unduh Template.</p></div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="modal-foot" style="justify-content:flex-start;margin-top:14px;">
      <button type="submit" class="btn btn-primary" id="btnSimpan" {{ ($jumlah['baru'] + $jumlah['timpa']) ? '' : 'disabled' }}>
        Simpan <span id="jumlahDipilih">{{ $jumlah['baru'] + $jumlah['timpa'] }}</span> Nilai
      </button>
      <a class="btn btn-outline" href="{{ route('nilai-kegiatan.index') }}">Batal</a>
    </div>
  </form>

  <script>
    (function () {
      var semua = document.getElementById('pilihSemua');
      var cek = Array.prototype.slice.call(document.querySelectorAll('.pilih-baris'));
      var info = document.getElementById('jumlahDipilih');
      var tombol = document.getElementById('btnSimpan');

      function hitung() {
        var n = cek.filter(function (c) { return c.checked; }).length;
        info.textContent = n;
        tombol.disabled = n === 0;
        semua.checked = n === cek.length && n > 0;
      }
      semua.addEventListener('change', function () {
        cek.forEach(function (c) { c.checked = semua.checked; });
        hitung();
      });
      cek.forEach(function (c) { c.addEventListener('change', hitung); });

      // Pilihan dikirim sebagai satu daftar (menghindari batas jumlah field PHP untuk file besar)
      document.getElementById('formCommit').addEventListener('submit', function () {
        document.getElementById('pilihInput').value = cek.filter(function (c) { return c.checked; })
          .map(function (c) { return c.value; }).join(',');
      });
      hitung();
    })();
  </script>
@endsection
