<?php

namespace App\Http\Controllers;

use App\Exports\SiswaAngkatanTemplateExport;
use App\Exports\SiswaExport;
use App\Http\Traits\RestrictsByKelas;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\SiswaAngkatanParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Facades\Excel;

class SiswaAngkatanController extends Controller
{
    use RestrictsByKelas;

    private function dir(): string
    {
        File::ensureDirectoryExists(storage_path('app/import-siswa'));

        return storage_path('app/import-siswa');
    }

    public function form()
    {
        return view('siswa.import-angkatan', ['angkatanList' => Kelas::ANGKATAN_TINGKAT, 'preview' => null]);
    }

    public function template()
    {
        return Excel::download(new SiswaAngkatanTemplateExport, 'template-import-siswa.xlsx');
    }

    public function preview(Request $request, SiswaAngkatanParser $parser)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240',
            'angkatan' => 'nullable|string',
            'kelompok' => 'nullable|in:A,B',
        ]);

        $file = $request->file('file');
        $angkatan = (string) $request->input('angkatan');

        if ($angkatan === '') {
            $nama = $file->getClientOriginalName();
            if (preg_match('/(\d{2})\s*-\s*(\d{2})/', $nama, $m) && isset(Kelas::ANGKATAN_TINGKAT["20{$m[1]}-20{$m[2]}"])) {
                $angkatan = "20{$m[1]}-20{$m[2]}";
            } elseif (preg_match('/(20\d{2})/', $nama, $m) && isset(Kelas::ANGKATAN_TINGKAT[$m[1]])) {
                $angkatan = $m[1];
            }
        }

        if ($angkatan === '' && preg_match('/^IMPORT_|diniyah/i', $file->getClientOriginalName())) {
            $angkatan = 'semua';
        }

        if ($angkatan !== 'semua' && ! isset(Kelas::ANGKATAN_TINGKAT[$angkatan])) {
            return back()->withInput()->with('error', 'Angkatan tidak dapat dikenali dari nama file. Pilih angkatan secara manual.');
        }

        try {
            $hasil = $parser->parse($file->getRealPath(), $angkatan, $request->input('kelompok'));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
        }

        $token = bin2hex(random_bytes(16));
        File::put($this->dir() . "/{$token}.json", json_encode([
            'user_id' => Auth::id(),
            'angkatan' => $angkatan,
            'nama_file' => $file->getClientOriginalName(),
            'rows' => $hasil['rows'],
        ], JSON_UNESCAPED_UNICODE));

        $rows = collect($hasil['rows']);

        return view('siswa.import-angkatan', [
            'angkatanList' => Kelas::ANGKATAN_TINGKAT,
            'preview' => [
                'token' => $token,
                'angkatan' => $angkatan,
                'tingkat' => $hasil['tingkat'],
                'nama_file' => $file->getClientOriginalName(),
                'sheets' => $hasil['sheets'],
                'rows' => $hasil['rows'],
                'jumlah' => [
                    'total' => $rows->count(),
                    'baru' => $rows->where('status', 'baru')->count(),
                    'mirip' => $rows->where('status', 'mirip')->count(),
                    'update' => $rows->where('status', 'update_nis')->count(),
                    'duplikat' => $rows->whereIn('status', ['duplikat_db', 'duplikat_file'])->count(),
                    'gagal' => $rows->where('status', 'gagal')->count(),
                ],
            ],
        ]);
    }

    public function commit(Request $request)
    {
        $request->validate([
            'token' => ['required', 'regex:/^[a-f0-9]{32}$/'],
            'pilih' => 'nullable|array',
            'pilih.*' => 'integer|min:0',
        ]);

        $path = $this->dir() . '/' . $request->token . '.json';
        if (! is_file($path)) {
            return redirect()->route('siswa.import-angkatan')->with('error', 'Data preview sudah kedaluwarsa. Unggah ulang file Excel.');
        }

        $data = json_decode(File::get($path), true);
        if (($data['user_id'] ?? null) !== Auth::id()) {
            abort(403);
        }

        $pilih = array_map('intval', $request->input('pilih', []));
        $kelasMap = Kelas::all()->keyBy(fn ($k) => $k->tingkat . '|' . $k->rombel);
        $dibuat = [];
        $diperbarui = 0;
        $dilewati = [];

        try {
            DB::transaction(function () use ($data, $pilih, $kelasMap, &$dibuat, &$diperbarui, &$dilewati) {
                foreach ($data['rows'] as $i => $row) {
                    if (! in_array($i, $pilih, true)) {
                        continue;
                    }
                    if (! in_array($row['status'], ['baru', 'mirip', 'update_nis'], true)) {
                        $dilewati[] = "Baris {$row['baris']} ({$row['nama']}): {$row['pesan']}";
                        continue;
                    }

                    $kelas = $kelasMap->get($row['tingkat'] . '|' . $row['rombel']);
                    if (! $kelas) {
                        throw new \RuntimeException("Kelas {$row['kelas']} belum ada. Tambahkan dulu di menu Kelas.");
                    }

                    $nis = $row['nis'] ?? null;
                    $nisn = $row['nisn'] ?? null;

                    $ada = Siswa::where('kelas_id', $kelas->id)->whereRaw('LOWER(nama) = ?', [mb_strtolower($row['nama'])])->first();
                    if ($ada) {
                        $ubah = [];
                        if (! empty($nis) && $nis !== (string) $ada->nis) {
                            $ubah['nis'] = $nis;
                        }
                        if (! empty($nisn) && $nisn !== (string) $ada->nisn) {
                            $ubah['nisn'] = $nisn;
                        }
                        if ($ubah) {
                            $ada->update($ubah);
                            $diperbarui++;
                        } else {
                            $dilewati[] = "Baris {$row['baris']} ({$row['nama']}): sudah ada di {$kelas->nama}.";
                        }
                        continue;
                    }

                    Siswa::create([
                        'nis' => $nis ?: null,
                        'nisn' => $nisn ?: null,
                        'nama' => $row['nama'],
                        'jenis_kelamin' => $kelas->jenis_kelamin,
                        'kelas' => $kelas->tingkat,
                        'rombel' => $kelas->rombel,
                        'kelas_id' => $kelas->id,
                        'status' => 'Aktif',
                    ]);
                    $dibuat[$kelas->nama] = ($dibuat[$kelas->nama] ?? 0) + 1;
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('siswa.import-angkatan')
                ->with('error', 'Import dibatalkan, tidak ada data yang tersimpan. Penyebab: ' . $e->getMessage());
        }

        File::delete($path);
        $total = array_sum($dibuat);

        return redirect()->route('siswa.import-angkatan')
            ->with('success', "Import berhasil: {$total} siswa ditambahkan, {$diperbarui} siswa diperbarui NIS/NISN-nya.")
            ->with('hasil_import', ['per_kelas' => $dibuat, 'total' => $total, 'diperbarui' => $diperbarui, 'dilewati' => $dilewati]);
    }

    public function export(Request $request)
    {
        $scope = $this->kelasScope();

        $q = Siswa::query()
            ->when($scope, fn ($q) => $q->where('kelas', $scope))
            ->when(! $scope && $request->filled('kelas') && $request->kelas !== 'Semua', fn ($q) => $q->where('kelas', $request->kelas))
            ->when(in_array($request->rombel, Siswa::ROMBEL_LIST, true), fn ($q) => $q->where('rombel', $request->rombel));

        $siswas = $q->get()->sortBy([
            fn ($a, $b) => Kelas::urutanTingkat($a->kelas) <=> Kelas::urutanTingkat($b->kelas),
            fn ($a, $b) => strcmp((string) $a->rombel, (string) $b->rombel),
            fn ($a, $b) => strcasecmp($a->nama, $b->nama),
        ])->values();

        return Excel::download(new SiswaExport($siswas), 'data-siswa-' . now()->format('Ymd-His') . '.xlsx');
    }

    /** Autocomplete nama siswa (Input Nilai Raport dan Nilai Kegiatan). */
    public function cari(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $scope = $this->kelasScope();

        if (mb_strlen($q) < 1 && ! $request->filled('kelas_id')) {
            return response()->json([]);
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';

        $hasil = Siswa::query()
            ->where('status', 'Aktif')
            ->where('nama', 'like', $like)
            ->when($scope, fn ($x) => $x->where('kelas', $scope))
            ->when($request->filled('kelas_id'), fn ($x) => $x->where('kelas_id', (int) $request->kelas_id))
            ->when($request->filled('kelas') && ! $scope, fn ($x) => $x->where('kelas', $request->kelas))
            ->orderByRaw('CASE WHEN nama LIKE ? THEN 0 ELSE 1 END', [str_replace(['%', '_'], '', $q) . '%'])
            ->orderBy('nama')
            ->limit($q === '' ? 100 : 15)
            ->get(['id', 'nama', 'kelas', 'rombel', 'kelas_id']);

        return response()->json($hasil->map(fn ($s) => [
            'id' => $s->id,
            'nama' => $s->nama,
            'kelas' => trim($s->kelas . ' ' . ($s->rombel ?? '')),
            'kelas_id' => $s->kelas_id,
            'tingkat' => $s->kelas,
            'rombel' => $s->rombel,
        ])->values());
    }
}
