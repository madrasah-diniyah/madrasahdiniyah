<?php

namespace App\Services;

use App\Models\JenisKegiatan;
use App\Models\NilaiKegiatan;
use App\Models\Siswa;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Membaca file Excel nilai kegiatan dan mengubahnya menjadi daftar baris untuk preview.
 *
 * Format yang dikenali (boleh banyak kelas dalam satu file / banyak sheet):
 *  - Template: kolom Nama Siswa, Kelas, Jenis Kegiatan, Nilai.
 *  - Lebar: satu kolom per jenis kegiatan (judul kolom = nama kegiatan).
 *
 * Toleran: judul dicocokkan tanpa peduli huruf besar/kecil dan tanda baca, siswa dicocokkan lewat
 * nama (kolom Kelas dipakai bila ada nama kembar), nama yang mirip diterima bila jelas satu-satunya,
 * "85,5" dibulatkan, nilai di luar 0-100 dibatasi, sel kosong dilewati.
 *
 * Status tiap baris: baru | timpa (nilai lama diganti) | gagal (beserta alasannya).
 */
class NilaiKegiatanImporter
{
    public int $kosong = 0;

    private static function kunci($v): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $v));
    }

    private static function teks($v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_float($v) && floor($v) == $v) {
            $v = (int) $v;
        }

        return trim((string) $v);
    }

    private static function persen(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0;
        }
        similar_text($a, $b, $p);

        return $p;
    }

    private static function labelKelas(Siswa $s): string
    {
        return $s->kelasRef->nama ?? trim($s->kelas . ' ' . $s->rombel);
    }

    /**
     * @param  string|null  $scope  wali kelas: hanya boleh siswa tingkat ini
     * @return array<int, array<string, mixed>>
     */
    public function parse(string $path, ?string $scope = null): array
    {
        $book = IOFactory::load($path);
        $jenisList = JenisKegiatan::orderBy('urutan')->get();
        $siswas = Siswa::with('kelasRef:id,nama')->get();

        $perNama = [];
        foreach ($siswas as $s) {
            $perNama[self::kunci($s->nama)][] = $s;
        }

        $hasil = [];   // kunci "siswa-jenis" => baris (yang terakhir menang bila dobel)
        $gagal = [];

        foreach ($book->getAllSheets() as $sheet) {
            $rows = $sheet->toArray(null, true, false, false);
            $this->bacaSheet($rows, $jenisList, $siswas, $perNama, $scope, $hasil, $gagal);
        }

        return array_merge(array_values($hasil), $gagal);
    }

    private function bacaSheet(array $rows, $jenisList, $siswas, array $perNama, ?string $scope, array &$hasil, array &$gagal): void
    {
        $barisJudul = null;
        foreach (array_slice($rows, 0, 20, true) as $i => $row) {
            foreach ($row as $sel) {
                if (in_array(self::kunci($sel), ['namasiswa', 'nama', 'namasantri', 'namalengkap'], true)) {
                    $barisJudul = $i;
                    break 2;
                }
            }
        }
        if ($barisJudul === null) {
            return;
        }

        $judul = array_values($rows[$barisJudul]);
        $kNama = $kKelas = $kJenis = $kNilai = null;
        $kolomJenisLebar = [];

        foreach ($judul as $c => $sel) {
            $h = self::kunci($sel);
            if (in_array($h, ['namasiswa', 'nama', 'namasantri', 'namalengkap'], true) && $kNama === null) {
                $kNama = $c;
            } elseif (in_array($h, ['kelas', 'rombel', 'kelasrombel'], true) && $kKelas === null) {
                $kKelas = $c;
            } elseif (in_array($h, ['jeniskegiatan', 'kegiatan', 'namakegiatan'], true)) {
                $kJenis = $c;
            } elseif ($h === 'nilai') {
                $kNilai = $c;
            } elseif ($h !== '') {
                $j = $this->cocokkanJenis($sel, $jenisList);
                if ($j) {
                    $kolomJenisLebar[$c] = $j;
                }
            }
        }

        $panjang = $kJenis !== null && $kNilai !== null;
        if (! $panjang && empty($kolomJenisLebar)) {
            return;
        }

        foreach ($rows as $i => $row) {
            if ($i <= $barisJudul) {
                continue;
            }
            $row = array_values($row);
            $baris = $i + 1;

            $namaAsli = self::teks($row[$kNama] ?? '');
            if ($namaAsli === '') {
                continue;
            }
            $kelasFile = $kKelas !== null ? self::teks($row[$kKelas] ?? '') : '';

            // Pasangan (jenis, nilai mentah) pada baris ini
            $pasangan = [];
            if ($panjang) {
                $j = $this->cocokkanJenis(self::teks($row[$kJenis] ?? ''), $jenisList);
                $mentah = self::teks($row[$kNilai] ?? '');
                if ($mentah === '' || $mentah === '-') {
                    $this->kosong++;
                    continue;
                }
                if (! $j) {
                    $gagal[] = $this->barisGagal($baris, $namaAsli, $kelasFile, self::teks($row[$kJenis] ?? ''), $mentah, 'Jenis kegiatan tidak dikenali.');
                    continue;
                }
                $pasangan[] = [$j, $mentah];
            } else {
                foreach ($kolomJenisLebar as $c => $j) {
                    $mentah = self::teks($row[$c] ?? '');
                    if ($mentah === '' || $mentah === '-') {
                        $this->kosong++;
                        continue;
                    }
                    $pasangan[] = [$j, $mentah];
                }
            }
            if (empty($pasangan)) {
                continue;
            }

            [$siswa, $catatSiswa] = $this->cariSiswa($namaAsli, $kelasFile, $perNama, $siswas);

            foreach ($pasangan as [$j, $mentah]) {
                if (! $siswa) {
                    $gagal[] = $this->barisGagal($baris, $namaAsli, $kelasFile, $j->nama, $mentah, $catatSiswa);
                    continue;
                }
                if ($scope && $siswa->kelas !== $scope) {
                    $gagal[] = $this->barisGagal($baris, $siswa->nama, self::labelKelas($siswa), $j->nama, $mentah, "Bukan siswa kelas {$scope}.");
                    continue;
                }
                $angka = str_replace(',', '.', $mentah);
                if (! is_numeric($angka)) {
                    $gagal[] = $this->barisGagal($baris, $siswa->nama, self::labelKelas($siswa), $j->nama, $mentah, "Isi sel '{$mentah}' bukan angka.");
                    continue;
                }
                $nilai = (int) max(0, min(100, round((float) $angka)));
                $predikat = NilaiKegiatan::predikatDariNilai($nilai);

                $catatan = $catatSiswa;
                if ((float) $angka !== (float) $nilai) {
                    $catatan = trim($catatan . ' Nilai ' . $mentah . ' disesuaikan menjadi ' . $nilai . '.');
                }

                $hasil[$siswa->id . '-' . $j->id] = [
                    'baris' => $baris,
                    'siswa_id' => $siswa->id,
                    'nama' => $siswa->nama,
                    'kelas' => self::labelKelas($siswa),
                    'kelas_id' => $siswa->kelas_id,
                    'jenis_id' => $j->id,
                    'jenis' => $j->nama,
                    'nilai' => $nilai,
                    'predikat' => $predikat,
                    'keterangan' => NilaiKegiatan::KETERANGAN[$predikat],
                    'nilai_lama' => null,
                    'status' => 'baru',
                    'catatan' => $catatan,
                ];
            }
        }
    }

    private function barisGagal(int $baris, string $nama, string $kelas, string $jenis, string $nilai, string $alasan): array
    {
        return [
            'baris' => $baris, 'siswa_id' => null, 'nama' => $nama, 'kelas' => $kelas, 'kelas_id' => null,
            'jenis_id' => null, 'jenis' => $jenis, 'nilai' => $nilai, 'predikat' => '', 'keterangan' => '',
            'nilai_lama' => null, 'status' => 'gagal', 'catatan' => $alasan,
        ];
    }

    private function cocokkanJenis(string $teks, $jenisList): ?JenisKegiatan
    {
        $h = self::kunci($teks);
        if ($h === '') {
            return null;
        }
        foreach ($jenisList as $j) {
            if (self::kunci($j->nama) === $h) {
                return $j;
            }
        }
        $terbaik = null;
        $skorMaks = 0;
        foreach ($jenisList as $j) {
            $kk = self::kunci($j->nama);
            $skor = (strlen($h) >= 5 && strlen($kk) >= 5 && (str_contains($h, $kk) || str_contains($kk, $h))) ? 95 : self::persen($h, $kk);
            if ($skor >= 85 && $skor > $skorMaks) {
                $skorMaks = $skor;
                $terbaik = $j;
            }
        }

        return $terbaik;
    }

    /** @return array{0: ?Siswa, 1: string} siswa (atau null) dan catatan/alasan */
    private function cariSiswa(string $namaAsli, string $kelasFile, array $perNama, $siswas): array
    {
        $n = self::kunci($namaAsli);
        $kandidat = $perNama[$n] ?? [];

        if (count($kandidat) > 1 && $kelasFile !== '') {
            $kf = self::kunci($kelasFile);
            $saring = array_values(array_filter($kandidat, fn ($s) => self::kunci(self::labelKelas($s)) === $kf));
            if (! $saring) {
                $saring = array_values(array_filter($kandidat, fn ($s) => str_contains($kf, self::kunci($s->kelas))));
            }
            if ($saring) {
                $kandidat = $saring;
            }
        }
        if ($kandidat) {
            return [$kandidat[0], ''];
        }

        // Nama mirip: diterima hanya bila jelas satu-satunya yang paling mirip
        $skor = [];
        foreach ($siswas as $s) {
            $skor[$s->id] = self::persen($n, self::kunci($s->nama));
        }
        arsort($skor);
        $nilai = array_values($skor);
        if ($nilai && $nilai[0] >= 90 && (! isset($nilai[1]) || $nilai[1] < $nilai[0] - 3)) {
            $dipilih = $siswas->firstWhere('id', array_key_first($skor));

            return [$dipilih, "Dicocokkan dengan '{$dipilih->nama}' (nama di file sedikit berbeda)."];
        }

        return [null, 'Nama siswa tidak ada di Data Siswa. Periksa penulisan nama atau tambahkan siswanya dulu.'];
    }

    /**
     * Menandai baris yang nilainya sudah ada di database (status "timpa").
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function tandaiSudahAda(array $rows, string $tahun): array
    {
        $ids = collect($rows)->where('status', 'baru')->pluck('siswa_id')->unique()->values();
        if ($ids->isEmpty()) {
            return $rows;
        }

        $ada = NilaiKegiatan::whereIn('siswa_id', $ids)->where('tahun_pelajaran', $tahun)->get()
            ->keyBy(fn ($n) => $n->siswa_id . '-' . $n->jenis_kegiatan_id);

        foreach ($rows as &$r) {
            if ($r['status'] !== 'baru') {
                continue;
            }
            $lama = $ada->get($r['siswa_id'] . '-' . $r['jenis_id']);
            if ($lama) {
                $r['status'] = 'timpa';
                $r['nilai_lama'] = $lama->nilai;
            }
        }
        unset($r);

        return $rows;
    }
}
