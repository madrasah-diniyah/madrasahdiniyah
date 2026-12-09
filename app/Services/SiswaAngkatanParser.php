<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Siswa;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SiswaAngkatanParser
{
    /** @return array{rows: array, sheets: array, tingkat: string} */
    public function parse(string $path, string $angkatan, ?string $kelompokPaksa = null): array
    {
        $semua = $angkatan === 'semua';
        $tingkat = $semua ? 'Semua kelas' : (Kelas::ANGKATAN_TINGKAT[$angkatan] ?? throw new \InvalidArgumentException('Angkatan tidak dikenali.'));

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $rows = [];
        $sheets = [];
        $seen = [];

        foreach ($book->getWorksheetIterator() as $ws) {
            $judul = $ws->getTitle();
            $data = $ws->toArray(null, true, false, false);

            [$hdr, $colNama, $colJk, $colNis, $colNisn] = $this->cariHeader($data);
            if ($hdr === null) {
                $sheets[] = ['judul' => $judul, 'info' => 'Dilewati: tidak ada kolom NAMA.', 'jumlah' => 0];
                continue;
            }

                        $tingkatSheet = $tingkat;
            if ($semua) {
                if (! preg_match('/^\s*(VIII|VII|VI|IV|V|III|II|I)\s+DINIYAH\s+([AB])\s*$/i', $judul, $mk)) {
                    $sheets[] = ['judul' => $judul, 'info' => 'Dilewati: nama sheet bukan nama kelas (contoh: VII Diniyah A).', 'jumlah' => 0];
                    continue;
                }

                $tingkatSheet = strtoupper($mk[1]) . ' Diniyah';
                $kelompok = strtoupper($mk[2]);
            } else {
                $kelompok = $this->kelompokDariSheet($judul);
            }
            if ($kelompokPaksa !== null && $kelompokPaksa !== '') {
                if ($kelompok !== null && $kelompok !== $kelompokPaksa) {
                    $sheets[] = ['judul' => $judul, 'info' => "Dilewati: bukan kelompok {$kelompokPaksa}.", 'jumlah' => 0];
                    continue;
                }
                $kelompok = $kelompok ?? $kelompokPaksa;
            }

            if ($kelompok === null) {
                $adaData = collect(array_slice($data, $hdr + 1))->contains(fn ($r) => trim((string) ($r[$colNama] ?? '')) !== '');
                $sheets[] = ['judul' => $judul, 'info' => $adaData ? 'Dilewati: kelompok A/Putra atau B/Putri tidak dikenali dari nama sheet.' : 'Kosong.', 'jumlah' => 0];
                continue;
            }

            $kelasNama = "{$tingkatSheet} {$kelompok}";
            $jenisSheet = Kelas::jenisDariRombel($kelompok);
            $jumlah = 0;

            foreach (array_slice($data, $hdr + 1, null, true) as $i => $r) {
                $mentah = trim((string) ($r[$colNama] ?? ''));
                if ($mentah === '') {
                    continue;
                }

                $nomorBaris = $i + 1;
                $nama = preg_replace('/\s+/u', ' ', $mentah);
                $jumlah++;

                $row = [
                    'sheet' => $judul,
                    'baris' => $nomorBaris,
                    'nama' => $nama,
                    'nis' => $colNis !== null ? $this->bersihkanAngka($r[$colNis] ?? null) : null,
                    'nisn' => $colNisn !== null ? $this->bersihkanAngka($r[$colNisn] ?? null) : null,
                    'jenis_kelamin' => $jenisSheet,
                    'tingkat' => $tingkatSheet,
                    'rombel' => $kelompok,
                    'kelas' => $kelasNama,
                    'status' => 'baru',
                    'pesan' => '',
                ];

                if (mb_strlen($nama) < 3 || preg_match('/\d/u', $nama)) {
                    $row['status'] = 'gagal';
                    $row['pesan'] = 'Nama tidak valid (terlalu pendek atau mengandung angka).';
                } elseif ($colJk !== null && ($jk = $this->jenisDariTeks((string) ($r[$colJk] ?? ''))) !== null && $jk !== $jenisSheet) {
                    $row['status'] = 'gagal';
                    $row['pesan'] = "Jenis kelamin di Excel ({$jk}) tidak sesuai sheet {$judul} ({$jenisSheet}).";
                } else {
                    $kunci = mb_strtolower($nama) . '|' . $tingkatSheet  . '|' . $kelompok;
                    if (isset($seen[$kunci])) {
                        $row['status'] = 'duplikat_file';
                        $row['pesan'] = "Nama sama dengan baris {$seen[$kunci]['baris']} (sheet {$seen[$kunci]['sheet']}) di file ini.";
                    } else {
                        $seen[$kunci] = ['baris' => $nomorBaris, 'sheet' => $judul];
                    }
                }

                $rows[] = $row;
            }

            $sheets[] = ['judul' => $judul, 'info' => "Kelas {$kelasNama}", 'jumlah' => $jumlah];
        }

        $this->tandaiDuplikatDatabase($rows);

        return ['rows' => $rows, 'sheets' => $sheets, 'tingkat' => $tingkat];
    }

    private function tandaiDuplikatDatabase(array &$rows): void
    {
        $semua = Siswa::query()->get(['id', 'nis', 'nisn', 'nama', 'kelas', 'rombel']);
        $ada = $semua->groupBy(fn ($s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s->nama))));
        $nisDipakai = $semua->filter(fn ($s) => $s->nis !== null && $s->nis !== '')->pluck('id', 'nis');
        $nisnDipakai = $semua->filter(fn ($s) => $s->nisn !== null && $s->nisn !== '')->pluck('id', 'nisn');

        foreach ($rows as &$row) {
            if ($row['status'] !== 'baru') {
                continue;
            }
            $cocok = $ada->get(mb_strtolower($row['nama']));
            if (! $cocok) {
                continue;
            }
            $sama = $cocok->first(fn ($s) => $s->kelas === $row['tingkat'] && $s->rombel === $row['rombel']);
            if ($sama) {
                $row['siswa_id'] = $sama->id;
                $row['status'] = 'duplikat_db';
                $row['pesan'] = "Sudah ada di database pada kelas {$row['kelas']}.";

                $nisBeda = ! empty($row['nis']) && $row['nis'] !== (string) $sama->nis;
                $nisnBeda = ! empty($row['nisn']) && $row['nisn'] !== (string) $sama->nisn;
                if ($nisBeda || $nisnBeda) {
                    $row['status'] = 'update_nis';
                    $row['pesan'] = 'Siswa sudah ada. NIS/NISN akan diperbarui.';
                }
            } else {
                $lain = $cocok->first();
                $row['status'] = 'mirip';
                $row['pesan'] = "Nama sama sudah ada di kelas {$lain->kelas} {$lain->rombel}. Periksa apakah siswa yang sama.";
            }
        }
        unset($row);

        // NIS/NISN tidak boleh kembar (di file maupun di database), karena kolomnya unik.
        $seen = ['nis' => [], 'nisn' => []];
        $dipakai = ['nis' => $nisDipakai, 'nisn' => $nisnDipakai];

        foreach ($rows as &$row) {
            if (! in_array($row['status'], ['baru', 'mirip', 'update_nis'], true)) {
                continue;
            }
            $selfId = $row['siswa_id'] ?? null;

            foreach (['nis', 'nisn'] as $f) {
                $v = $row[$f] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                $pemilik = $dipakai[$f]->get($v);
                if ($pemilik !== null && $pemilik !== $selfId) {
                    $row['status'] = 'gagal';
                    $row['pesan'] = strtoupper($f) . " {$v} sudah dipakai siswa lain di database.";
                    break;
                }
                if (isset($seen[$f][$v])) {
                    $row['status'] = 'gagal';
                    $row['pesan'] = strtoupper($f) . " {$v} kembar dengan baris {$seen[$f][$v]} di file ini.";
                    break;
                }
                $seen[$f][$v] = $row['baris'];
            }
        }
        unset($row);
    }

    /** Ubah isi sel NIS/NISN jadi teks angka utuh (tanpa .0 atau notasi ilmiah). */
    private function bersihkanAngka(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) || is_int($v)) {
            $v = number_format((float) $v, 0, '', '');
        }
        $v = trim((string) $v);
        $v = ltrim($v, "'");

        return $v === '' ? null : $v;
    }

    private function cariHeader(array $data): array
    {
        foreach (array_slice($data, 0, 10, true) as $i => $r) {
            $colNama = null;
            $colJk = null;
            $colNis = null;
            $colNisn = null;
            foreach ($r as $c => $v) {
                $t = strtoupper(trim((string) $v));
                if ($t === 'NAMA' && $colNama === null) {
                    $colNama = $c;
                } elseif ($t === 'JENIS KELAMIN' && $colJk === null) {
                    $colJk = $c;
                } elseif ($t === 'NIS' && $colNis === null) {
                    $colNis = $c;
                } elseif ($t === 'NISN' && $colNisn === null) {
                    $colNisn = $c;
                }
            }
            if ($colNama !== null) {
                return [$i, $colNama, $colJk, $colNis, $colNisn];
            }
        }

        return [null, null, null, null, null];
    }

    private function kelompokDariSheet(string $judul): ?string
    {
        $j = strtoupper($judul);
        if (str_contains($j, 'PUTRA')) {
            return 'A';
        }
        if (str_contains($j, 'PUTRI')) {
            return 'B';
        }
        if (preg_match('/(?:\d|\s|_|-)([AB])\s*$/', $j, $m)) {
            return $m[1];
        }

        return null;
    }

    private function jenisDariTeks(string $t): ?string
    {
        $t = strtoupper(trim($t));
        if (str_contains($t, 'PEREMPUAN') || $t === 'P' || str_contains($t, 'PUTRI')) {
            return 'Putri';
        }
        if (str_contains($t, 'LAKI') || $t === 'L' || str_contains($t, 'PUTRA')) {
            return 'Putra';
        }

        return null;
    }
}
