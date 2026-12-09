<?php

namespace App\Imports;

use App\Models\Siswa;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SiswaImport implements ToCollection, WithHeadingRow
{
    const KELAS_LIST = \App\Models\Kelas::TINGKAT_LIST;
    const WALI_LIST = ['UST. Ahmad Taufik', 'UST. Muhammad Husen', 'UST. Abdur Roqib', 'UST. Abdur Rofiq', 'USTZH. Siti Amina', 'UST. Zainal Arifin'];

    /** Wali kelas: impor hanya boleh untuk tingkat + rombel kelasnya (null = Admin, bebas). */
    public function __construct(private ?string $kelasScope = null, private ?string $rombelScope = null)
    {
    }

    public int $createdCount = 0;
    public int $updatedCount = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function collection(Collection $rows): void
    {
        $seenNis = [];
        $seenNisn = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $nis = trim((string) ($row['nis'] ?? ''));
            $nisn = trim((string) ($row['nisn'] ?? ''));
            $nama = trim((string) ($row['nama'] ?? ''));
            $kelas = trim((string) ($row['kelas'] ?? ''));
            $waliKelas = trim((string) ($row['wali_kelas'] ?? $row['wali kelas'] ?? ''));
            $rombel = strtoupper(trim((string) ($row['rombel'] ?? '')));
            $status = trim((string) ($row['status'] ?? ''));

            if ($nis === '' && $nisn === '' && $nama === '' && $kelas === '' && $rombel === '' && $waliKelas === '' && $status === '') {
                continue;
            }

            if ($this->kelasScope !== null) {
                if ($kelas !== $this->kelasScope || ($rombel !== '' && $rombel !== $this->rombelScope)) {
                    $this->errors[] = "Baris {$rowNumber}: Anda hanya boleh mengimpor siswa kelas {$this->kelasScope} {$this->rombelScope}.";
                    continue;
                }
                $rombel = (string) $this->rombelScope;
            }

            if ($nis === '') {
                $this->errors[] = "Baris {$rowNumber}: NIS wajib diisi, dipakai sebagai kunci pencocokan data siswa.";
                continue;
            }
            if ($nama === '') {
                $this->errors[] = "Baris {$rowNumber}: Nama wajib diisi.";
                continue;
            }
            if (!in_array($kelas, self::KELAS_LIST, true)) {
                $this->errors[] = "Baris {$rowNumber}: Kelas \"{$kelas}\" tidak dikenali. Gunakan salah satu: " . implode(', ', self::KELAS_LIST) . '.';
                continue;
            }
            if ($rombel !== '' && !in_array($rombel, Siswa::ROMBEL_LIST, true)) {
                $this->errors[] = "Baris {$rowNumber}: Rombel \"{$rombel}\" tidak dikenali. Gunakan salah satu: " . implode(', ', Siswa::ROMBEL_LIST) . ' (boleh dikosongkan).';
                continue;
            }
            if (!in_array($waliKelas, self::WALI_LIST, true)) {
                $this->errors[] = "Baris {$rowNumber}: Wali Kelas \"{$waliKelas}\" tidak dikenali. Gunakan salah satu: " . implode(', ', self::WALI_LIST) . '.';
                continue;
            }
            if (!in_array($status, ['Aktif', 'Tidak Aktif'], true)) {
                $this->errors[] = "Baris {$rowNumber}: Status harus \"Aktif\" atau \"Tidak Aktif\".";
                continue;
            }

            if (isset($seenNis[$nis])) {
                $this->errors[] = "Baris {$rowNumber}: NIS \"{$nis}\" dobel dengan baris {$seenNis[$nis]} di file ini.";
                continue;
            }
            if ($nisn !== '' && isset($seenNisn[$nisn])) {
                $this->errors[] = "Baris {$rowNumber}: NISN \"{$nisn}\" dobel dengan baris {$seenNisn[$nisn]} di file ini.";
                continue;
            }

            $existingByNis = Siswa::where('nis', $nis)->first();

            // NIS milik siswa di luar kelas wali ini: tidak boleh ditimpa maupun dibuat ganda.
            if (! $existingByNis && Siswa::withoutGlobalScopes()->where('nis', $nis)->exists()) {
                $this->errors[] = "Baris {$rowNumber}: NIS \"{$nis}\" sudah terdaftar pada siswa di kelas lain. Baris dilewati.";
                continue;
            }

            if ($nisn !== '') {
                $nisnOwner = Siswa::withoutGlobalScopes()->where('nisn', $nisn)->first();
                if ($nisnOwner && (!$existingByNis || $nisnOwner->id !== $existingByNis->id)) {
                    $pemilik = $this->kelasScope !== null ? 'siswa lain' : "siswa lain (\"{$nisnOwner->nama}\")";
                    $this->errors[] = "Baris {$rowNumber}: NISN \"{$nisn}\" sudah dipakai {$pemilik}. Baris dilewati, mohon periksa.";
                    continue;
                }
            }

            $seenNis[$nis] = $rowNumber;
            if ($nisn !== '') {
                $seenNisn[$nisn] = $rowNumber;
            }

            $payload = [
                'nis' => $nis,
                'nisn' => $nisn !== '' ? $nisn : null,
                'nama' => $nama,
                'kelas' => $kelas,
                'wali_kelas' => $waliKelas,
                'status' => $status,
            ];

            if ($rombel !== '') {
                $payload['rombel'] = $rombel;
            }

            if ($existingByNis) {
                $existingByNis->update($payload);
                $this->updatedCount++;
            } else {
                Siswa::create($payload);
                $this->createdCount++;
            }
        }
    }
}
