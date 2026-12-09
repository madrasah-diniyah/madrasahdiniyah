<div class="page" style="{{ ! empty($pageBreak) ? 'page-break-after: always;' : '' }}">

@if (!empty($kop))
<img class="kop" src="{{ $kop }}" alt="Kop Madrasah">
@endif

<div class="judul">{{ $judul }}<br>TAHUN PELAJARAN {{ $tahun }}</div>

{{-- Nama / No. Induk (kiri) dan Kelas / Wali Kelas (kanan).
     Lebar kolom dalam PERSEN (setara 60pt : 10pt : 195pt | 60pt : 10pt : 200pt dari lebar 535pt).
     Dompdf 3.x mengabaikan lebar pt pada table-layout:fixed sehingga semua kolom jadi sama lebar
     (label, titik dua, dan isi berjauhan); lebar persen dihormati. --}}
<table class="info">
  <tr class="wr">
    <td style="width:11.2%;"></td><td style="width:1.9%;"></td><td style="width:36.4%;"></td>
    <td style="width:11.2%;"></td><td style="width:1.9%;"></td><td style="width:37.4%;"></td>
  </tr>
  <tr>
    <td>Nama</td><td>:</td><td>{{ $siswa->nama }}</td>
    <td>Kelas</td><td>:</td><td>{{ $kelasNama }}</td>
  </tr>
  <tr>
    <td>No. Induk</td><td>:</td><td>{{ $nis }}</td>
    <td>Wali Kelas</td><td>:</td><td>{{ $wali }}</td>
  </tr>
</table>
<div class="gap"></div>

{{-- Nilai kitab --}}
<table class="grid">
  <tr class="wr">
    <td style="width:26pt;"></td><td style="width:150pt;"></td><td style="width:34pt;"></td>
    <td style="width:44pt;"></td><td style="width:58pt;"></td><td style="width:223pt;"></td>
  </tr>
  <tr>
    <th rowspan="2">NO</th>
    <th rowspan="2">NAMA KITAB</th>
    <th rowspan="2">KKM</th>
    <th colspan="2">NILAI</th>
    <th rowspan="2">DESKRIPSI</th>
  </tr>
  <tr>
    <th>ANGKA</th>
    <th>PREDIKAT</th>
  </tr>
  @foreach ($barisKitab as $b)
  <tr>
    <td class="ctr" style="width:26pt;">{{ $b['no'] }}</td>
    <td class="kiri" style="width:150pt;">{{ $b['kitab'] }}</td>
    <td class="ctr" style="width:34pt;">{{ $b['kkm'] }}</td>
    <td class="ctr" style="width:44pt;">{{ $b['nilai'] }}</td>
    <td class="ctr" style="width:58pt;">{{ $b['predikat'] }}</td>
    <td class="desk" style="width:223pt;">{{ $b['deskripsi'] }}</td>
  </tr>
  @endforeach
  <tr>
    <td colspan="3" class="ctr b">NILAI RATA-RATA</td>
    <td class="ctr b">{{ $rata }}</td>
    <td colspan="2" class="ctr b">{{ $rataLabel }}</td>
  </tr>
</table>
<div class="gap"></div>

{{-- Nilai kegiatan --}}
<table class="grid">
  <tr class="wr">
    <td style="width:104pt;"></td><td style="width:176pt;"></td><td style="width:52pt;"></td>
    <td style="width:72pt;"></td><td style="width:131pt;"></td>
  </tr>
  <tr>
    <th>KEGIATAN</th>
    <th>JENIS</th>
    <th>NILAI</th>
    <th>PREDIKAT</th>
    <th>KETERANGAN</th>
  </tr>
  @foreach ($barisKegiatan as $g)
  <tr>
    @if ($loop->first)
    <td rowspan="{{ $jumlahKegiatan }}" class="ctr" style="line-height:15pt;">Pengembangan<br>Pengetahuan dan<br>Keilmuan</td>
    @endif
    <td class="kiri">{{ $g['no'] }}. {{ $g['nama'] }}</td>
    <td class="ctr">{{ $g['nilai'] }}</td>
    <td class="ctr">{{ $g['predikat'] }}</td>
    <td class="kiri">{{ $g['ket'] }}</td>
  </tr>
  @endforeach
</table>
<div class="gap"></div>

{{-- Bagian bawah: dijaga utuh dan diberi jarak atas supaya tidak menempel di tepi halaman --}}
<div style="page-break-inside: avoid; padding-top: 30pt;">

{{-- Keseharian (kiri) dan Keaktifan (kanan) --}}
<table>
  <tr class="wr">
    <td style="width:232pt;"></td><td style="width:33pt;"></td><td style="width:270pt;"></td>
  </tr>
  <tr>
    <td style="vertical-align:top;">
      <table class="grid">
        <tr class="wr"><td style="width:92pt;"></td><td style="width:70pt;"></td><td style="width:70pt;"></td></tr>
        <tr><th>KESEHARIAN</th><th>NILAI</th><th>PREDIKAT</th></tr>
        <tr><td class="kiri">Akhlak</td><td></td><td></td></tr>
        <tr><td class="kiri">Kepribadian</td><td></td><td></td></tr>
        <tr><th colspan="2">STATUS</th><td></td></tr>
      </table>
    </td>
    <td></td>
    <td style="vertical-align:top;">
      <table class="grid">
        <tr class="wr"><td style="width:30pt;"></td><td style="width:140pt;"></td><td style="width:100pt;"></td></tr>
        <tr><th colspan="3">KEAKTIFAN</th></tr>
        <tr><th>NO</th><th>JENIS</th><th>JUMLAH HARI</th></tr>
        <tr><td class="ctr">1</td><td class="kiri">Sakit</td><td class="ctr">{{ $sakit }}</td></tr>
        <tr><td class="ctr">2</td><td class="kiri">Izin</td><td class="ctr">{{ $izin }}</td></tr>
        <tr><td class="ctr">3</td><td class="kiri">Tanpa Keterangan</td><td class="ctr">{{ $tanpaKet }}</td></tr>
      </table>
    </td>
  </tr>
</table>
<div style="height:14pt;"></div>

{{-- Tanda tangan: mengikuti kolom tabel di atas (232pt | 33pt | 270pt).
     Kanan (sejajar tepi kiri tabel Keaktifan) = Dikeluarkan di, Tanggal, Wali Kelas.
     Kiri = Mengetahui, (sebaris dengan Tanggal), Wali Murid. --}}
<table class="sign">
  <tr class="wr">
    <td style="width:232pt;"></td><td style="width:33pt;"></td><td style="width:270pt;"></td>
  </tr>
  <tr>
    <td style="padding-left:7pt;"><div style="height:15pt;"></div>Mengetahui,</td>
    <td></td>
    <td style="white-space:nowrap;">
      <div>Dikeluarkan di : {{ $tempat }}</div>
      <div>Tanggal : {{ $tanggalCetak }}</div>
    </td>
  </tr>
  <tr>
    <td style="padding-left:7pt; padding-top:15pt;">Wali Murid</td>
    <td></td>
    <td style="padding-left:43pt; padding-top:15pt;">Wali Kelas</td>
  </tr>
  <tr>
    <td style="padding-left:7pt; padding-top:90pt;">..................................</td>
    <td></td>
    <td style="padding-left:43pt; padding-top:90pt;" class="b">{{ $waliBesar }}</td>
  </tr>
</table>

</div>

</div>
