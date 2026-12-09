<?php

namespace App\Imports;

use App\Http\Controllers\RaportController;
use App\Models\Kelas;
use App\Models\Raport;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Import nilai raport dari Excel (.xlsx/.xls/.csv).
 *
 * Dibuat toleran supaya file apa pun yang masuk akal tetap terbaca:
 * - Kelas boleh dipilih, atau dideteksi otomatis dari judul kolom kitab / nama sheet.
 * - Satu file boleh berisi banyak kelas (satu sheet per kelas).
 * - Judul kolom dicocokkan tanpa peduli huruf besar/kecil, spasi, dan tanda baca.
 * - Siswa dicocokkan lewat NIS, lalu nama (rombel membantu bila ada nama kembar),
 *   lalu nama yang mirip.
 * - Nilai "85,5" diterima (dibulatkan); di luar 0-100 dibatasi ke 0-100; sel kosong atau "-" dilewati.
 * Semua disimpan dalam satu transaksi. Yang tidak mungkin diproses dicatat beserta alasannya.
 */
class NilaiRaportImport
{
    public int $nilaiTersimpan = 0;
    public int $siswaDiperbarui = 0;

    /** @var string[] kelas yang benar-benar menyimpan nilai */
    public array $kelasDiproses = [];

    /** @var string[] catatan untuk ditampilkan ke pengguna */
    public array $errors = [];

    private int $catatanLebih = 0;

    /** @var array<string, string>|null nama (kunci) => kelas, seluruh siswa; dibuat sekali saja */
    private ?array $petaSemuaNama = null;

    private const MAKS_CATATAN = 150;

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

    private function catat(string $pesan): void
    {
        if (count($this->errors) < self::MAKS_CATATAN) {
            $this->errors[] = $pesan;
        } else {
            $this->catatanLebih++;
        }
    }

    private static function persen(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0;
        }
        similar_text($a, $b, $p);

        return $p;
    }

    /**
     * @param  string|null  $kelasPaksa  kelas yang dipilih pengguna (null = deteksi otomatis)
     * @param  string|null  $batasKelas  wali kelas: hanya boleh kelas ini
     */
    public function proses(string $path, ?string $kelasPaksa = null, ?string $batasKelas = null): void
    {
        $book = IOFactory::load($path);

        DB::transaction(function () use ($book, $kelasPaksa, $batasKelas) {
            foreach ($book->getAllSheets() as $sheet) {
                $rows = $sheet->toArray(null, true, false, false);
                $this->prosesSheet($rows, $sheet->getTitle(), $kelasPaksa, $batasKelas);
            }
        });

        if ($this->catatanLebih > 0) {
            $this->errors[] = "...dan {$this->catatanLebih} catatan lainnya.";
        }
    }

    private function cariBarisJudul(array $rows): ?int
    {
        foreach (array_slice($rows, 0, 20, true) as $i => $row) {
            foreach ($row as $sel) {
                if (in_array(self::kunci($sel), ['namasiswa', 'nama', 'namasantri', 'namalengkap'], true)) {
                    return $i;
                }
            }
        }

        return null;
    }

    /** Kolom judul -> kitab milik $kelas (indeks kolom => nama kitab) */
    private function petaKitab(array $judul, string $kelas): array
    {
        $kitabList = RaportController::KITAB[$kelas] ?? [];
        $peta = [];
        $terpakai = [];

        foreach (array_values($judul) as $c => $sel) {
            $h = self::kunci($sel);
            if ($h === '' || in_array($h, ['no', 'nis', 'nisn', 'rombel', 'namasiswa', 'nama', 'kelas'], true)) {
                continue;
            }

            $cocok = null;
            foreach ($kitabList as $k) {
                if (self::kunci($k) === $h) {
                    $cocok = $k;
                    break;
                }
            }
            if ($cocok === null) {
                $terbaik = 0;
                foreach ($kitabList as $k) {
                    $kk = self::kunci($k);
                    $skor = (strlen($h) >= 6 && strlen($kk) >= 6 && (str_contains($h, $kk) || str_contains($kk, $h)))
                        ? 95 : self::persen($h, $kk);
                    if ($skor >= 88 && $skor > $terbaik) {
                        $terbaik = $skor;
                        $cocok = $k;
                    }
                }
            }
            if ($cocok !== null && ! isset($terpakai[$cocok])) {
                $peta[$c] = $cocok;
                $terpakai[$cocok] = true;
            }
        }

        return $peta;
    }

    private function deteksiKelas(array $judul, string $namaSheet): ?string
    {
        $terbaik = null;
        $maks = 0;
        foreach (array_keys(RaportController::KITAB) as $kelas) {
            $n = count($this->petaKitab($judul, $kelas));
            if ($n > $maks) {
                $maks = $n;
                $terbaik = $kelas;
            }
        }
        if ($terbaik !== null) {
            return $terbaik;
        }

        $dariSheet = Kelas::normalisasiTingkat($namaSheet);

        return isset(RaportController::KITAB[$dariSheet]) ? $dariSheet : null;
    }

    private function prosesSheet(array $rows, string $namaSheet, ?string $kelasPaksa, ?string $batasKelas): void
    {
        $barisJudul = $this->cariBarisJudul($rows);
        if ($barisJudul === null) {
            if (count(array_filter($rows, fn ($r) => array_filter($r, fn ($s) => self::teks($s) !== ''))) > 0) {
                $this->catat("Sheet '{$namaSheet}': baris judul (kolom 'Nama Siswa') tidak ditemukan, sheet dilewati. Gunakan template dari tombol Unduh Template.");
            }

            return;
        }
        $judul = array_values($rows[$barisJudul]);

        $kelas = $kelasPaksa;
        $kolomKitab = $kelas ? $this->petaKitab($judul, $kelas) : [];
        if (empty($kolomKitab)) {
            $deteksi = $this->deteksiKelas($judul, $namaSheet);
            if ($deteksi === null) {
                $this->catat("Sheet '{$namaSheet}': judul kolom tidak cocok dengan daftar kitab kelas mana pun, sheet dilewati.");

                return;
            }
            if ($kelas && $kelas !== $deteksi) {
                $this->catat("Sheet '{$namaSheet}': kolom di file cocok dengan {$deteksi}, bukan {$kelas}. Diproses sebagai {$deteksi}.");
            }
            $kelas = $deteksi;
            $kolomKitab = $this->petaKitab($judul, $kelas);
        }

        if ($batasKelas && $kelas !== $batasKelas) {
            $this->catat("Sheet '{$namaSheet}' ({$kelas}) dilewati karena Anda hanya boleh mengisi nilai kelas {$batasKelas}.");

            return;
        }
        if (empty($kolomKitab)) {
            $this->catat("Sheet '{$namaSheet}': tidak ada kolom kitab {$kelas} yang dikenali.");

            return;
        }

        $kolomNis = $kolomNama = $kolomRombel = null;
        foreach ($judul as $c => $sel) {
            $h = self::kunci($sel);
            if ($h === 'nis') {
                $kolomNis = $c;
            } elseif (in_array($h, ['namasiswa', 'nama', 'namasantri', 'namalengkap'], true) && $kolomNama === null) {
                $kolomNama = $c;
            } elseif ($h === 'rombel') {
                $kolomRombel = $c;
            }
        }

        $siswas = Siswa::where('kelas', $kelas)->get();
        $perNis = [];
        $perNama = [];
        foreach ($siswas as $s) {
            if (filled($s->nis)) {
                $perNis[self::kunci($s->nis)] = $s;
            }
            $perNama[self::kunci($s->nama)][] = $s;
        }

        $tersimpanKelas = 0;

        foreach ($rows as $i => $row) {
            if ($i <= $barisJudul) {
                continue;
            }
            $row = array_values($row);
            $baris = $i + 1;

            $nisSel = $kolomNis !== null ? self::kunci(self::teks($row[$kolomNis] ?? '')) : '';
            $namaAsli = self::teks($row[$kolomNama] ?? '');
            $namaKunci = self::kunci($namaAsli);
            if ($nisSel === '' && $namaKunci === '') {
                continue;
            }

            $siswa = $this->cariSiswa($nisSel, $namaKunci, $namaAsli, $kolomRombel !== null ? strtoupper(self::teks($row[$kolomRombel] ?? '')) : '', $perNis, $perNama, $siswas, $kelas, $baris);
            if (! $siswa) {
                continue;
            }

            $tersimpan = 0;
            foreach ($kolomKitab as $c => $kitab) {
                $mentah = self::teks($row[$c] ?? '');
                if ($mentah === '' || $mentah === '-') {
                    continue;
                }
                $angka = str_replace(',', '.', $mentah);
                if (! is_numeric($angka)) {
                    $this->catat("Baris {$baris} ({$siswa->nama}), {$kitab}: isi sel '{$mentah}' bukan angka, sel dilewati.");
                    continue;
                }
                $nilai = (int) max(0, min(100, round((float) $angka)));

                Raport::updateOrCreate(
                    ['siswa_id' => $siswa->id, 'mapel' => $kitab, 'tahun_pelajaran' => RaportController::TAHUN_PELAJARAN],
                    ['nilai' => $nilai]
                );
                $tersimpan++;
            }

            if ($tersimpan > 0) {
                $this->nilaiTersimpan += $tersimpan;
                $this->siswaDiperbarui++;
                $tersimpanKelas += $tersimpan;
            }
        }

        if ($tersimpanKelas > 0 && ! in_array($kelas, $this->kelasDiproses, true)) {
            $this->kelasDiproses[] = $kelas;
        }
    }

    private function cariSiswa(string $nis, string $namaKunci, string $namaAsli, string $rombel, array $perNis, array $perNama, $siswas, string $kelas, int $baris): ?Siswa
    {
        if ($nis !== '' && isset($perNis[$nis])) {
            return $perNis[$nis];
        }

        if ($namaKunci !== '' && isset($perNama[$namaKunci])) {
            $kandidat = $perNama[$namaKunci];
            if (count($kandidat) > 1 && $rombel !== '') {
                $saring = array_values(array_filter($kandidat, fn ($s) => strtoupper((string) $s->rombel) === $rombel));
                if ($saring) {
                    $kandidat = $saring;
                }
            }

            return $kandidat[0];
        }

        // Nama mirip (salah ketik kecil): diterima hanya kalau jelas satu-satunya yang paling mirip
        if ($namaKunci !== '') {
            $skor = [];
            foreach ($siswas as $s) {
                $skor[$s->id] = self::persen($namaKunci, self::kunci($s->nama));
            }
            arsort($skor);
            $nilai = array_values($skor);
            if (! empty($nilai) && $nilai[0] >= 90 && (! isset($nilai[1]) || $nilai[1] < $nilai[0] - 3)) {
                $dipilih = $siswas->firstWhere('id', array_key_first($skor));
                $this->catat("Baris {$baris}: '{$namaAsli}' dicocokkan dengan '{$dipilih->nama}'. Periksa kembali jika kurang tepat.");

                return $dipilih;
            }

            if ($this->petaSemuaNama === null) {
                $this->petaSemuaNama = [];
                foreach (Siswa::get(['nama', 'kelas']) as $s) {
                    $this->petaSemuaNama[self::kunci($s->nama)] = $s->kelas;
                }
            }
            if (isset($this->petaSemuaNama[$namaKunci]) && $this->petaSemuaNama[$namaKunci] !== $kelas) {
                $this->catat("Baris {$baris}: '{$namaAsli}' terdaftar di {$this->petaSemuaNama[$namaKunci]}, bukan {$kelas}, jadi dilewati.");

                return null;
            }
        }

        $this->catat("Baris {$baris}: siswa '{$namaAsli}' tidak ada di data siswa {$kelas}. Tambahkan dulu di Data Siswa atau periksa penulisan namanya.");

        return null;
    }
}
