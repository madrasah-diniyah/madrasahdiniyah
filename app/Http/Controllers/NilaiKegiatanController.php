<?php

namespace App\Http\Controllers;

use App\Exports\NilaiKegiatanKelasTemplateExport;
use App\Http\Traits\RestrictsByKelas;
use App\Models\JenisKegiatan;
use App\Models\Kelas;
use App\Models\NilaiKegiatan;
use App\Models\Siswa;
use App\Services\NilaiKegiatanImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class NilaiKegiatanController extends Controller
{
    use RestrictsByKelas;

    private function tahun(): string
    {
        return RaportController::TAHUN_PELAJARAN;
    }

    private function dir(): string
    {
        File::ensureDirectoryExists(storage_path('app/import-nilai-kegiatan'));

        return storage_path('app/import-nilai-kegiatan');
    }

    private function kelasOptions()
    {
        // Wali kelas: hanya satu kelasnya sendiri (tingkat + rombel), bukan seluruh tingkat.
        $milik = $this->kelasDitugaskan();

        return Kelas::when($this->isWaliKelas(), fn ($q) => $q->where('id', $milik?->id ?? 0))
            ->orderBy('urutan')->get();
    }

    public function index(Request $request)
    {
        $scope = $this->kelasScope();
        $tahun = $this->tahun();

        // Satu baris = satu siswa (bukan satu baris per kegiatan)
        $data = Siswa::query()
            ->whereHas('nilaiKegiatans', fn ($q) => $q->where('tahun_pelajaran', $tahun))
            ->with([
                'kelasRef:id,nama',
                'nilaiKegiatans' => fn ($q) => $q->where('tahun_pelajaran', $tahun),
            ])
            ->when($scope, fn ($q) => $q->where('kelas', $scope))
            ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', (int) $request->kelas_id))
            ->when($request->filled('q'), fn ($q) => $q->where('nama', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], trim($request->q)) . '%'))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        // Semua siswa aktif dari SEMUA kelas, untuk kotak pencarian di form input
        $siswaOpsi = Siswa::with('kelasRef:id,nama')
            ->where('status', 'Aktif')
            ->when($scope, fn ($q) => $q->where('kelas', $scope))
            ->orderBy('nama')
            ->get(['id', 'nama', 'kelas', 'rombel', 'kelas_id'])
            ->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'kelas_id' => $s->kelas_id,
                'kelas' => $s->kelasRef->nama ?? trim($s->kelas . ' ' . $s->rombel),
            ])->values();

        return view('nilai-kegiatan.index', [
            'data' => $data,
            'jenisList' => JenisKegiatan::orderBy('urutan')->get(),
            'kelasList' => $this->kelasOptions(),
            'tingkatList' => $scope ? [$scope] : Kelas::tingkatList(),
            'siswaOpsi' => $siswaOpsi,
            'filter' => $request->only(['kelas_id', 'q']),
            'tahun' => $tahun,
            'bisaKelola' => ! $this->isWaliKelas(),
        ]);
    }

    private function aturan(): array
    {
        return [
            'jenis_kegiatan_id' => ['required', 'exists:jenis_kegiatans,id'],
            'nilai' => ['required', 'integer', 'min:0', 'max:100'],
            'predikat' => ['nullable', Rule::in(NilaiKegiatan::PREDIKAT)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function lengkapi(array $d): array
    {
        $seharusnya = NilaiKegiatan::predikatDariNilai((int) $d['nilai']);
        if (! empty($d['predikat']) && $d['predikat'] !== $seharusnya) {
            throw ValidationException::withMessages(['predikat' => "Predikat tidak sesuai nilai {$d['nilai']} (seharusnya {$seharusnya})."]);
        }
        $d['predikat'] = $seharusnya;
        $d['keterangan'] = filled($d['keterangan'] ?? null) ? trim($d['keterangan']) : NilaiKegiatan::KETERANGAN[$seharusnya];

        return $d;
    }

    /**
     * Simpan nilai SEMUA jenis kegiatan seorang siswa sekaligus.
     * Menyimpan ulang = memperbarui nilai lama (tidak ada data ganda).
     */
    public function store(Request $request)
    {
        $jenisList = JenisKegiatan::orderBy('urutan')->get();

        $aturan = ['siswa_id' => ['required', 'exists:siswas,id']];
        $nama = [];
        foreach ($jenisList as $j) {
            $aturan["nilai.{$j->id}"] = ['required', 'integer', 'min:0', 'max:100'];
            $nama["nilai.{$j->id}"] = "Nilai {$j->nama}";
        }
        $d = $request->validate($aturan, [], $nama);

        $siswa = Siswa::findOrFail($d['siswa_id']);
        $this->assertSiswaAccess($siswa);

        DB::transaction(function () use ($jenisList, $d, $siswa) {
            foreach ($jenisList as $j) {
                $nilai = (int) $d['nilai'][$j->id];
                $predikat = NilaiKegiatan::predikatDariNilai($nilai);

                NilaiKegiatan::updateOrCreate(
                    ['siswa_id' => $siswa->id, 'jenis_kegiatan_id' => $j->id, 'tahun_pelajaran' => $this->tahun()],
                    [
                        'kelas_id' => $siswa->kelas_id,
                        'nilai' => $nilai,
                        'predikat' => $predikat,
                        'keterangan' => NilaiKegiatan::KETERANGAN[$predikat],
                    ]
                );
            }
        });

        return redirect()->route('nilai-kegiatan.index', ['q' => $siswa->nama])
            ->with('success', "Nilai kegiatan {$siswa->nama} berhasil disimpan");
    }

    /** Nilai kegiatan yang sudah tersimpan milik satu siswa (untuk mengisi form otomatis). */
    public function nilaiSiswa(Siswa $siswa)
    {
        $this->assertSiswaAccess($siswa);

        $data = NilaiKegiatan::where('siswa_id', $siswa->id)
            ->where('tahun_pelajaran', $this->tahun())
            ->get()
            ->mapWithKeys(fn ($n) => [$n->jenis_kegiatan_id => ['nilai' => $n->nilai, 'keterangan' => $n->keterangan]])
            ->all();

        return response()->json(['data' => (object) $data]);
    }

    public function update(Request $request, NilaiKegiatan $nilaiKegiatan)
    {
        $this->assertSiswaAccess($nilaiKegiatan->siswa);

        $d = $this->lengkapi($request->validate($this->aturan()));

        $bentrok = NilaiKegiatan::where('siswa_id', $nilaiKegiatan->siswa_id)->where('jenis_kegiatan_id', $d['jenis_kegiatan_id'])
            ->where('tahun_pelajaran', $nilaiKegiatan->tahun_pelajaran)->where('id', '!=', $nilaiKegiatan->id)->exists();
        if ($bentrok) {
            throw ValidationException::withMessages(['jenis_kegiatan_id' => 'Siswa ini sudah memiliki nilai untuk jenis kegiatan tersebut.']);
        }

        $nilaiKegiatan->update($d);

        return back()->with('success', 'Nilai kegiatan berhasil diperbarui');
    }

    public function destroy(NilaiKegiatan $nilaiKegiatan)
    {
        $this->assertSiswaAccess($nilaiKegiatan->siswa);
        $nilaiKegiatan->delete();

        return back()->with('success', 'Nilai kegiatan berhasil dihapus');
    }

    public function destroySiswa(Siswa $siswa)
    {
        $this->assertSiswaAccess($siswa);

        NilaiKegiatan::where('siswa_id', $siswa->id)->where('tahun_pelajaran', $this->tahun())->delete();

        return redirect()->route('nilai-kegiatan.index')->with('success', "Nilai kegiatan {$siswa->nama} dihapus");
    }

    /**
     * Template import: siswa aktif (rombel A dan B), masing-masing satu baris per jenis kegiatan.
     * ?kelas=Semua (bawaan) = semua tingkat dalam satu file; atau satu tingkat saja.
     * Tinggal mengisi kolom Nilai.
     */
    public function template(Request $request)
    {
        $semuaTingkat = Kelas::tingkatList();
        $scope = $this->kelasScope();
        $pilih = (string) $request->query('kelas', 'Semua');

        if ($scope) {
            $tingkatDipilih = [$scope];
        } elseif ($pilih === 'Semua' || $pilih === '') {
            $tingkatDipilih = $semuaTingkat;
        } else {
            abort_unless(in_array($pilih, $semuaTingkat, true), 404);
            $tingkatDipilih = [$pilih];
        }

        $siswas = Siswa::with('kelasRef:id,nama')
            ->where('status', 'Aktif')->whereIn('kelas', $tingkatDipilih)
            ->get()
            ->sortBy([
                fn ($a, $b) => array_search($a->kelas, $tingkatDipilih, true) <=> array_search($b->kelas, $tingkatDipilih, true),
                fn ($a, $b) => strcmp((string) $a->rombel, (string) $b->rombel),
                fn ($a, $b) => strcasecmp($a->nama, $b->nama),
            ])->values();
        $jenisList = JenisKegiatan::orderBy('urutan')->get();

        $ada = NilaiKegiatan::whereIn('siswa_id', $siswas->pluck('id'))
            ->where('tahun_pelajaran', $this->tahun())->get()
            ->keyBy(fn ($n) => $n->siswa_id . '-' . $n->jenis_kegiatan_id);

        $rows = [];
        $no = 1;
        foreach ($siswas as $s) {
            foreach ($jenisList as $j) {
                $n = $ada->get($s->id . '-' . $j->id);
                $rows[] = [
                    $no++,
                    $s->nama,
                    $s->kelasRef->nama ?? trim($s->kelas . ' ' . $s->rombel),
                    $j->nama,
                    $n ? $n->nilai : '',
                    $n ? $n->predikat : '',
                    $n ? $n->keterangan : '',
                ];
            }
        }

        $namaFile = count($tingkatDipilih) === 1 ? str($tingkatDipilih[0])->slug() : 'semua-kelas';

        return Excel::download(new NilaiKegiatanKelasTemplateExport($rows), 'template-nilai-kegiatan-' . $namaFile . '.xlsx');
    }

    public function importPreview(Request $request, NilaiKegiatanImporter $imp)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:10240']);

        try {
            $rows = $imp->parse($request->file('file')->getRealPath(), $this->kelasScope());
        } catch (\Throwable $e) {
            return redirect()->route('nilai-kegiatan.index')->with('error', 'Import gagal dibaca: ' . $e->getMessage());
        }
        $rows = $imp->tandaiSudahAda($rows, $this->tahun());

        $token = bin2hex(random_bytes(16));
        File::put($this->dir() . "/{$token}.json", json_encode(['user_id' => Auth::id(), 'rows' => $rows], JSON_UNESCAPED_UNICODE));

        $c = collect($rows);

        return view('nilai-kegiatan.import-preview', [
            'token' => $token,
            'rows' => $rows,
            'nama_file' => $request->file('file')->getClientOriginalName(),
            'kosong' => $imp->kosong,
            'jumlah' => [
                'total' => $c->count(), 'baru' => $c->where('status', 'baru')->count(),
                'timpa' => $c->where('status', 'timpa')->count(), 'gagal' => $c->where('status', 'gagal')->count(),
            ],
        ]);
    }

    public function importCommit(Request $request)
    {
        $request->validate(['token' => ['required', 'regex:/^[a-f0-9]{32}$/'], 'pilih' => ['nullable', 'regex:/^[0-9,]*$/']]);

        $path = $this->dir() . '/' . $request->token . '.json';
        if (! is_file($path)) {
            return redirect()->route('nilai-kegiatan.index')->with('error', 'Data preview sudah kedaluwarsa. Unggah ulang file Excel.');
        }
        $data = json_decode(File::get($path), true);
        if (($data['user_id'] ?? null) !== Auth::id()) {
            abort(403);
        }

        $pilih = array_map('intval', array_filter(explode(',', (string) $request->input('pilih', '')), fn ($v) => $v !== ''));
        $baru = 0;
        $diperbarui = 0;

        try {
            DB::transaction(function () use ($data, $pilih, &$baru, &$diperbarui) {
                foreach ($data['rows'] as $i => $r) {
                    if (! in_array($i, $pilih, true) || ! in_array($r['status'], ['baru', 'timpa'], true)) {
                        continue;
                    }
                    $siswa = Siswa::findOrFail($r['siswa_id']);
                    $this->assertSiswaAccess($siswa);

                    $n = NilaiKegiatan::updateOrCreate(
                        ['siswa_id' => $r['siswa_id'], 'jenis_kegiatan_id' => $r['jenis_id'], 'tahun_pelajaran' => $this->tahun()],
                        ['kelas_id' => $r['kelas_id'], 'nilai' => $r['nilai'], 'predikat' => $r['predikat'], 'keterangan' => $r['keterangan']]
                    );
                    $n->wasRecentlyCreated ? $baru++ : $diperbarui++;
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('nilai-kegiatan.index')->with('error', 'Import dibatalkan, tidak ada data tersimpan. Penyebab: ' . $e->getMessage());
        }

        File::delete($path);
        $gagal = collect($data['rows'])->where('status', 'gagal')->count();

        return redirect()->route('nilai-kegiatan.index')
            ->with('success', "Import selesai: {$baru} nilai baru, {$diperbarui} nilai diperbarui, {$gagal} baris gagal tidak diimport.");
    }
}
