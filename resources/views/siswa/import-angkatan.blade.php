@extends('layouts.app')

@section('title', 'Import Siswa per Angkatan')
@section('greet-title', 'Import Siswa per Angkatan')
@section('greet-sub', 'Unggah Excel angkatan, periksa preview, lalu simpan.')

@section('content')
  <div class="page-header">
    <div><h2>Import Siswa per Angkatan</h2><p>Tingkat Diniyah dan kelas A (putra) / B (putri) ditentukan otomatis dari angkatan dan nama sheet.</p></div>
    <a class="btn btn-outline" href="{{ route('siswa.index') }}">Kembali ke Data Siswa</a>
  </div>

  @if (session('hasil_import'))
    @php $h = session('hasil_import'); @endphp
    <div class="panel pad-all" style="margin-bottom:14px;">
      <p class="section-title" style="margin-bottom:10px;">Hasil Import</p>
      <p style="margin:0 0 8px;font-weight:700;">{{ $h['total'] }} siswa berhasil ditambahkan.</p>
      <ul style="margin:0 0 8px 18px;">
        @foreach ($h['per_kelas'] as $nama => $n)<li>{{ $nama }}: {{ $n }} siswa</li>@endforeach
      </ul>
      @if (! empty($h['dilewati']))
        <p style="margin:8px 0 4px;color:#b54708;font-weight:600;">{{ count($h['dilewati']) }} baris dilewati:</p>
        <ul style="margin:0 0 0 18px;font-size:13px;">@foreach ($h['dilewati'] as $d)<li>{{ $d }}</li>@endforeach</ul>
      @endif
    </div>
  @endif

  @if ($errors->any())
    <div class="panel pad-all" style="border-color:#e0a4a4;margin-bottom:14px;">@foreach ($errors->all() as $e)<div style="color:#b42318;font-size:13.4px;">{{ $e }}</div>@endforeach</div>
  @endif

  <div class="panel pad-all" style="margin-bottom:14px;">
    <form method="POST" action="{{ route('siswa.import-angkatan.preview') }}" enctype="multipart/form-data">
      @csrf
      <div class="form-grid">
        <div class="field full"><label>File Excel (.xlsx)</label><input type="file" name="file" id="fileAngkatan" accept=".xlsx,.xls" required></div>
        <div class="field"><label>Angkatan</label>
          <select name="angkatan" id="angkatanSel">
            <option value="">Otomatis dari nama file</option>
            <option value="semua" {{ old('angkatan') === 'semua' ? 'selected' : '' }}>Semua kelas (sheet bernama kelas, mis. VII Diniyah A)</option>
            @foreach ($angkatanList as $a => $t)<option value="{{ $a }}" {{ old('angkatan') === (string) $a ? 'selected' : '' }}>{{ $a }} &rarr; {{ $t }}</option>@endforeach
          </select>
        </div>
        <div class="field"><label>Kelas yang diimport</label>
          <select name="kelompok">
            <option value="">Semua sheet (A putra &amp; B putri)</option>
            <option value="A" {{ old('kelompok') === 'A' ? 'selected' : '' }}>Hanya kelas A (putra)</option>
            <option value="B" {{ old('kelompok') === 'B' ? 'selected' : '' }}>Hanya kelas B (putri)</option>
          </select>
        </div>
      </div>
      <div class="modal-foot" style="justify-content:flex-start;">
        <button type="submit" class="btn btn-primary">Baca &amp; Tampilkan Preview</button>
        <a class="btn btn-outline" href="{{ route('siswa.import-angkatan.template') }}">Unduh Template Excel</a>
      </div>
    </form>
  </div>

  @if ($preview)
    @php $j = $preview['jumlah']; @endphp
    <div class="panel pad-all" style="margin-bottom:14px;">
      <p class="section-title" style="margin-bottom:10px;">
    Preview &mdash; {{ $preview['nama_file'] }}
    ({{ $preview['angkatan'] === 'semua' ? 'Semua kelas' : 'Angkatan ' . $preview['angkatan'] . ' → ' . $preview['tingkat'] }})
    </p>
      <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:14px;margin-bottom:10px;">
        <span><b>{{ $j['total'] }}</b> baris terbaca</span>
        <span style="color:#067647;"><b>{{ $j['baru'] }}</b> akan diimport</span>
        <span style="color:#b54708;"><b>{{ $j['mirip'] }}</b> perlu diperiksa</span>
        <span style="color:#b54708;"><b>{{ $j['duplikat'] }}</b> duplikat</span>
        <span style="color:#b42318;"><b>{{ $j['gagal'] }}</b> gagal dibaca</span>
      </div>
      <ul style="margin:0 0 0 18px;font-size:13px;color:var(--text-mid);">
        @foreach ($preview['sheets'] as $s)<li>Sheet &ldquo;{{ $s['judul'] }}&rdquo;: {{ $s['info'] }}{{ $s['jumlah'] ? ' ('.$s['jumlah'].' baris)' : '' }}</li>@endforeach
      </ul>
    </div>

    <form method="POST" action="{{ route('siswa.import-angkatan.commit') }}" id="commitForm">
      @csrf
      <input type="hidden" name="token" value="{{ $preview['token'] }}">
      <div class="panel" style="overflow-x:auto;">
        <table>
          <thead><tr><th style="width:38px;"><input type="checkbox" id="pilihSemua" checked></th><th>Baris</th><th>Nama</th><th>Kelas</th><th>Jenis Kelamin</th><th>Status</th></tr></thead>
          <tbody>
            @foreach ($preview['rows'] as $i => $r)
              @php
                $boleh = in_array($r['status'], ['baru', 'mirip'], true);
                $warna = ['baru' => '#067647', 'mirip' => '#b54708', 'duplikat_db' => '#b54708', 'duplikat_file' => '#b54708', 'gagal' => '#b42318'][$r['status']];
                $label = ['baru' => 'Baru', 'mirip' => 'Periksa', 'duplikat_db' => 'Duplikat (database)', 'duplikat_file' => 'Duplikat (file)', 'gagal' => 'Gagal'][$r['status']];
              @endphp
              <tr>
                <td>@if ($boleh)<input type="checkbox" name="pilih[]" value="{{ $i }}" class="cb" {{ $r['status'] === 'baru' ? 'checked' : '' }}>@endif</td>
                <td>{{ $r['baris'] }}</td>
                <td class="student-name">{{ $r['nama'] }}</td>
                <td>{{ $r['kelas'] }}</td>
                <td>{{ $r['jenis_kelamin'] }}</td>
                <td><span style="color:{{ $warna }};font-weight:600;">{{ $label }}</span>@if ($r['pesan'])<div style="font-size:12px;color:var(--text-mid);">{{ $r['pesan'] }}</div>@endif</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="modal-foot" style="justify-content:flex-start;margin-top:14px;">
        <button type="submit" class="btn btn-primary" id="commitBtn">Simpan Data ke Database</button>
        <a class="btn btn-outline" href="{{ route('siswa.import-angkatan') }}">Batal</a>
      </div>
    </form>
    <script>
      document.getElementById('pilihSemua').addEventListener('change', function () {
        document.querySelectorAll('.cb').forEach(function (c) { c.checked = this.checked; }, this);
      });
      document.getElementById('commitForm').addEventListener('submit', function (e) {
        var n = document.querySelectorAll('.cb:checked').length;
        if (n === 0) { e.preventDefault(); alert('Tidak ada baris yang dipilih.'); return; }
        if (!confirm('Simpan ' + n + ' siswa ke database?')) e.preventDefault();
      });
    </script>
  @endif
@endsection

@section('modals')
    <script>
        document.getElementById('fileAngkatan').addEventListener('change', function () {
            var nm = (this.files[0] || {}).name || '', sel = document.getElementById('angkatanSel'), m;

            if (/^IMPORT_/i.test(nm)) sel.value = 'semua';
            else if ((m = nm.match(/(\d{2})\s*-\s*(\d{2})/))) sel.value = '20' + m[1] + '-20' + m[2];
            else if ((m = nm.match(/(20\d{2})/))) sel.value = m[1];

            if (sel.selectedIndex < 0) sel.value = '';
        });
    </script>
@endsection
