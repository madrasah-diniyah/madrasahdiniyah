<?php

namespace App\Http\Controllers;

use App\Exports\NilaiRaportSemuaKelasTemplateExport;
use App\Exports\NilaiRaportTemplateExport;
use App\Http\Traits\RestrictsByKelas;
use App\Http\Traits\RestrictsRaportByWali;
use App\Imports\NilaiRaportImport;
use App\Models\Kelas;
use App\Models\Raport;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class RaportController extends Controller
{
    use RestrictsByKelas, RestrictsRaportByWali;

    // Tahun pelajaran tempat nilai disimpan (dipakai Simpan Nilai manual dan Import Excel agar tidak ganda)
    const TAHUN_PELAJARAN = '2026/2027';

    const MAPEL_LIST = ["Al-Qur'an", 'Tauhid', 'Fiqih', 'Akhlak', 'Nahwu', 'Shorof'];

    const KITAB = [
        'I Diniyah' => [
            'Al-Akhlak Lil-Banin Juz I',
            'Syifa’ul Jinan',
            'Lughothil ‘Arabiyah Juz I',
            '‘Aqidatul ‘Awam',
            'Ad-Diyanah',
            'Imla’',
            'Tahsinul Khoth',
        ],
        'II Diniyah' => [
            'Al-Akhlak Lil-Banin Juz II',
            'Kholashoh Nurul Yaqin',
            'Nadzom Safinah',
            'Lughotul ‘Arabiyah Juz II',
            '‘Aqidatut Tauhid',
            'Tuhfatul Athfal',
            'Imla’',
            'Tahsinul Khoth',
        ],
        'III Diniyah' => [
            'Al-Akhlak Lil-Banin Juz III',
            'Tangihul Qoul',
            'Kholashoh Nurul Yaqin Juz II',
            'Khoridatul Bahiyah',
            'Matnul Jurumiyah',
            'Hidayatul Mustafid',
            'Ad-Durorul Bahiyah',
            'At-Tashrif',
            'Nahwul Wadih',
        ],
        'IV Diniyah' => [
            'Fathul Qorib',
            'Washoya',
            'Kholashoh Nurul Yaqin Juz III',
            'Kailaniy',
            'Amtsilatut Tashrifiyyah',
            '‘Awamil',
            'Riyadhul Badi’ah',
            'Jawahirul Kalamiyyah',
            'Arba’in Nawawi',
            'Qowa’idul I’lal',
            'Imla’',
            'Tahsinul Khoth',
        ],
        'V Diniyah' => [
            '‘Imrithy',
            'Fathul Qorib',
            'Durusut Tahrikh',
            'Tashilul Amani',
            'Kifayatul ‘Awam',
            'Bulughul Marom',
            'Al-Maufud',
            'Adabul ‘Alim Wal-Muta’allim',
        ],
        'VI Diniyah' => [
            'Alfiyah Ibnu Malik',
            'Tafsir Yasin',
            'Hud-hudi',
            'Idohul Mubham',
            'Qothrul Goits',
            'Minhatul Mugits',
            'Fathul Qorib',
            'Fiqh Mawarits',
        ],
                // SEMENTARA (placeholder): daftar kitab VII & VIII belum berasal dari data asli madrasah.
        'VII Diniyah' => [
            'Fathul Mu’in',
            'Jauharul Maknun',
            'Tafsir Jalalain',
            'Uqudul Lujain',
            'Al-Waraqat',
            'Faroidul Bahiyyah',
            'Imla’',
            'Tahsinul Khoth',
        ],
        'VIII Diniyah' => [
            'Fathul Mu’in Juz II',
            'Tafsir Jalalain Juz II',
            'Jam’ul Jawami’',
            'Sullamul Munauraq',
            'Ta’limul Muta’allim',
            'Baiquniyyah',
            'Fiqh Mawarits',
            'Imla’',
        ],
    ];

    /** Cadangan untuk kode lama. Daftar sebenarnya (termasuk kelas baru) ada di kelasList(). */
    const KELAS_LIST = \App\Models\Kelas::TINGKAT_LIST;

    public static function kelasList(): array
    {
        return Kelas::tingkatList();
    }

    public function input(Request $request)
    {
        // Wali kelas hanya melihat kelasnya sendiri; Admin/Guru melihat semua kelas
        $kelasScope = $this->kelasScope();

        $aktif = Siswa::where('status', 'Aktif')
            ->when($kelasScope, fn ($q) => $q->where('kelas', $kelasScope))
            ->orderBy('nama')
            ->get(['id', 'nama', 'kelas', 'rombel']);

        $siswaByKelas = $aktif->groupBy('kelas')->map(
            fn ($g) => $g->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama, 'rombel' => $s->rombel])->values()
        );
        $jumlahKelas = $aktif->groupBy('kelas')->map(fn ($g) => $g->count())->all();

        $selectedKelas = $kelasScope ?: $request->query('kelas');   // wali kelas: kelasnya langsung terpilih
        $selectedId = null;

        if ($request->filled('siswa_id')) {
            $siswa = Siswa::find($request->query('siswa_id'));
            if ($siswa && (! $kelasScope || $siswa->kelas === $kelasScope)) {
                $selectedKelas = $siswa->kelas;
                $selectedId = $siswa->id;
            }
        }

        if (! in_array($selectedKelas, self::kelasList(), true)) {
            $selectedKelas = null;
            $selectedId = null;
        }

        $siswaKelasSemua = $selectedKelas ? $siswaByKelas->get($selectedKelas, collect())->all() : [];

        $selectedRombel = (string) $request->query('rombel', '');
        if (! in_array($selectedRombel, Siswa::ROMBEL_LIST, true) || ! $selectedKelas) {
            $selectedRombel = '';
        }

        $jumlahRombelKelas = ['all' => count($siswaKelasSemua)];
        foreach (Siswa::ROMBEL_LIST as $r) {
            $jumlahRombelKelas[$r] = collect($siswaKelasSemua)->where('rombel', $r)->count();
        }

        $siswaKelas = $selectedRombel
            ? array_values(array_filter($siswaKelasSemua, fn ($s) => $s['rombel'] === $selectedRombel))
            : $siswaKelasSemua;

        // siswa terpilih harus aktif dan benar-benar berada di kelas (dan rombel) tersebut
        if ($selectedId && ! collect($siswaKelas)->contains('id', $selectedId)) {
            $selectedId = null;
        }

        $nilaiExisting = $selectedId
            ? Raport::where('siswa_id', $selectedId)->pluck('nilai', 'mapel')
            : collect();

        return view('raport.input', [
            'kelasList' => $kelasScope ? [$kelasScope] : self::kelasList(),
            'kelasLocked' => (bool) $kelasScope,
            'jumlahKelas' => $jumlahKelas,
            'siswaByKelas' => $siswaByKelas,
            'selectedKelas' => $selectedKelas,
            'siswaKelas' => $siswaKelas,
            'selectedRombel' => $selectedRombel,
            'jumlahRombelKelas' => $jumlahRombelKelas,
            'selectedId' => $selectedId,
            'kitabByKelas' => self::KITAB,
            'kitabList' => $selectedKelas ? (self::KITAB[$selectedKelas] ?? []) : [],
            'nilaiExisting' => $nilaiExisting,
        ]);
    }

    public function nilai(Siswa $siswa)
    {
        $this->assertKelasAccess($siswa->kelas);

        return response()->json([
            'nilai' => Raport::where('siswa_id', $siswa->id)->pluck('nilai', 'mapel'),
        ]);
    }

    public function storeInput(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'nilai' => 'required|array',
            'nilai.*' => 'nullable|integer|min:0|max:100',
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);
        $this->assertKelasAccess($siswa->kelas);

        $kitabList = self::KITAB[$siswa->kelas] ?? [];

        if (empty($kitabList)) {
            return back()->with('error', 'Kelas siswa ini belum memiliki daftar kitab.');
        }

        foreach ($kitabList as $i => $kitab) {
            $nilai = $data['nilai'][$i] ?? 0;
            Raport::updateOrCreate(
                ['siswa_id' => $siswa->id, 'mapel' => $kitab, 'tahun_pelajaran' => self::TAHUN_PELAJARAN],
                ['nilai' => $nilai]
            );
        }

        return redirect()->route('raport.input', ['kelas' => $siswa->kelas, 'rombel' => $siswa->rombel])->with('success', 'Nilai raport berhasil disimpan');
    }

    /**
     * Unduh template Excel nilai untuk satu kelas (siswa aktif kelas A dan B sekaligus),
     * sudah berisi NIS, nama, rombel, dan nilai yang tersimpan.
     */
    public function importTemplate(Request $request)
    {
        $scope = $this->kelasScope();
        $kelas = $scope ?: (string) $request->query('kelas', 'Semua');

        // "Semua" = satu file, satu sheet per kelas
        if ($kelas === 'Semua') {
            return Excel::download(
                new NilaiRaportSemuaKelasTemplateExport(self::kelasList()),
                'template-nilai-semua-kelas.xlsx'
            );
        }

        abort_unless(in_array($kelas, self::kelasList(), true), 404);

        return Excel::download(
            new NilaiRaportTemplateExport($kelas),
            'template-nilai-' . str($kelas)->slug() . '.xlsx'
        );
    }

    /**
     * Import nilai dari Excel. Kelas bisa dipilih atau dideteksi otomatis dari isi file,
     * satu file boleh berisi banyak kelas (satu sheet per kelas).
     */
    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:10240']);

        $scope = $this->kelasScope();
        $pilih = (string) $request->input('kelas', '');
        $paksa = $scope ?: (in_array($pilih, self::kelasList(), true) ? $pilih : null);

        $import = new NilaiRaportImport();

        try {
            $import->proses($request->file('file')->getRealPath(), $paksa, $scope);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'File Excel tidak dapat dibaca atau import dibatalkan (tidak ada nilai yang tersimpan): ' . $e->getMessage());
        }

        $params = count($import->kelasDiproses) === 1 ? ['kelas' => $import->kelasDiproses[0]] : [];

        if ($import->nilaiTersimpan === 0) {
            $redirect = redirect()->route('raport.input', $params)
                ->with('error', 'Tidak ada nilai yang bisa dibaca dari file. Pastikan kolom nilai terisi angka, lalu lihat catatan di bawah.');
        } else {
            $daftarKelas = implode(', ', $import->kelasDiproses);
            $redirect = redirect()->route('raport.input', $params)
                ->with('success', "Import selesai: {$import->nilaiTersimpan} nilai dari {$import->siswaDiperbarui} siswa tersimpan ({$daftarKelas}).");
        }

        if (! empty($import->errors)) {
            $redirect->with('import_errors', $import->errors);
        }

        return $redirect;
    }

    public function data()
    {
        $siswas = $this->batasiSiswaRaport(Siswa::with('raports')->whereHas('raports'))
            ->orderBy('kelas')
            ->orderBy('rombel')
            ->orderBy('nama')
            ->get();

        // Wali kelas: hanya kelas yang ia ampu (mis. III Diniyah B). Admin: null = semua kelas.
        $batasKelas = $this->batasRaport();

        return view('raport.data', compact('siswas', 'batasKelas'));
    }

    /** Hapus data raport (semua nilai) satu siswa. Data siswanya tetap ada. */
    public function destroy(Siswa $siswa)
    {
        $this->assertRaportAccess($siswa);

        $jumlah = Raport::where('siswa_id', $siswa->id)->delete();

        return redirect()->route('raport.data')
            ->with('success', "Data raport {$siswa->nama} dihapus ({$jumlah} nilai).");
    }

    /** Hapus data raport beberapa siswa yang dicentang. */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:siswas,id',
        ]);

        // Wali kelas hanya bisa menghapus siswa di kelas yang ia ampu
        $siswaIds = $this->batasiSiswaRaport(Siswa::whereIn('id', $data['ids']))->pluck('id');

        $jumlah = Raport::whereIn('siswa_id', $siswaIds)->delete();

        return redirect()->route('raport.data')
            ->with('success', "Data raport {$siswaIds->count()} siswa dihapus ({$jumlah} nilai).");
    }

    /** Hapus data raport satu kelas sekaligus (boleh dipersempit ke rombel A/B). */
    public function destroyKelas(Request $request)
    {
        $data = $request->validate([
            'kelas' => 'required|string',
            'rombel' => 'nullable|in:A,B,-',
        ]);

        abort_unless(in_array($data['kelas'], self::kelasList(), true), 404);

        $rombel = $data['rombel'] ?? '';

        // Wali kelas hanya boleh menghapus kelas (dan rombel) yang ia ampu
        if ($this->raportDibatasi()) {
            abort_unless(
                in_array($rombel, Siswa::ROMBEL_LIST, true) && $this->bolehKelasRaport($data['kelas'], $rombel),
                403,
                'Anda tidak memiliki akses ke data raport kelas ini.'
            );
        }

        $siswaIds = $this->batasiSiswaRaport(
            Siswa::where('kelas', $data['kelas'])
                ->when($rombel === '-', fn ($q) => $q->where(fn ($x) => $x->whereNull('rombel')->orWhere('rombel', '')))
                ->when(in_array($rombel, Siswa::ROMBEL_LIST, true), fn ($q) => $q->where('rombel', $rombel))
        )->pluck('id');

        $jumlah = Raport::whereIn('siswa_id', $siswaIds)->delete();

        $namaKelas = trim($data['kelas'] . ' ' . (in_array($rombel, Siswa::ROMBEL_LIST, true) ? $rombel : ''));

        return redirect()->route('raport.data')
            ->with('success', "Data raport {$namaKelas} dihapus ({$jumlah} nilai dari {$siswaIds->count()} siswa).");
    }

    public function show(Siswa $siswa)
    {
        $this->assertRaportAccess($siswa);

        $siswa->load('raports');

        return view('raport.show', compact('siswa'));
    }
}
