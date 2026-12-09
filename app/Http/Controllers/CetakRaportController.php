<?php

namespace App\Http\Controllers;

use App\Models\JenisKegiatan;
use App\Models\Keaktifan;
use App\Models\Kelas;
use App\Models\NilaiKegiatan;
use App\Models\Pengaturan;
use App\Models\Raport;
use App\Models\Siswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class CetakRaportController extends Controller
{
    /** Cadangan untuk kode lama. Daftar sebenarnya (termasuk kelas baru): Kelas::tingkatList(). */
    const KELAS_LIST = \App\Models\Kelas::TINGKAT_LIST;
    const JENIS_LIST = ['Raport Semester Ganjil', 'Raport Semester Genap', 'Raport Kenaikan Kelas'];

    const KKM_DEFAULT = 70;

    const KELAS_NAMA = \App\Models\Kelas::TINGKAT_NAMA;

    const PREDIKAT_LABEL = [
        'A' => 'A - Sangat Baik',
        'B' => 'B - Baik',
        'C' => 'C - Cukup',
    ];

    // Deskripsi otomatis per predikat
    const DESKRIPSI = [
        'A' => 'Sangat baik dalam memahami dan menguasai materi pembelajaran.',
        'B' => 'Baik dalam memahami dan menguasai materi pembelajaran.',
        'C' => 'Cukup dalam memahami materi pembelajaran dan perlu meningkatkan penguasaan materi.',
    ];

    public function index(Request $request)
    {
        $kelasList = Kelas::tingkatList();
        $kelas = $request->kelas ?? $kelasList[0];
        $rombel = in_array($request->rombel, Siswa::ROMBEL_LIST, true) ? $request->rombel : '';
        $siswaDiKelas = Siswa::where('kelas', $kelas)
            ->when($rombel, fn ($q) => $q->where('rombel', $rombel))
            ->orderBy('nama')
            ->get();
        $siswaId = (int) ($request->siswa_id ?? optional($siswaDiKelas->first())->id);
        $jenis = $request->jenis ?? self::JENIS_LIST[0];

        $siswa = $siswaId ? Siswa::find($siswaId) : null;

        return view('cetak.index', [
            'kelasList' => $kelasList,
            'jenisList' => self::JENIS_LIST,
            'kelas' => $kelas,
            'rombel' => $rombel,
            'rombelList' => Siswa::ROMBEL_LIST,
            'jenis' => $jenis,
            'siswaDiKelas' => $siswaDiKelas,
            'siswaId' => $siswaId,
            'siswa' => $siswa,
            'raport' => $siswa ? $this->dataRaport($siswa, $jenis) : null,
        ]);
    }

    public function pdf(Request $request)
    {
        $siswa = Siswa::findOrFail($request->siswa_id);
        $jenis = $request->jenis ?? self::JENIS_LIST[0];

        $data = $this->dataRaport($siswa, $jenis);

        $data['kop'] = $this->kopBase64();

        // Folder cache font untuk dompdf (font Calibri-kompatibel 'Carlito' dimuat dari public/fonts)
        File::ensureDirectoryExists(storage_path('fonts'));

        // Ukuran halaman persis template Word (11907 x 18711 twips = 595,35 x 935,55 pt, F4)
        $pdf = Pdf::loadView('cetak.print', $data)->setPaper([0, 0, 595.35, 935.55], 'portrait');

        return $pdf->download('Raport-' . str($siswa->nama)->slug() . '.pdf');
    }

    /**
     * Cetak semua raport satu kelas (dan rombel bila dipilih) dalam SATU file PDF.
     * Satu siswa = satu halaman, diurutkan sesuai nama. Hanya siswa berstatus Aktif.
     */
    public function pdfSemua(Request $request)
    {
        $kelas = (string) $request->kelas;
        abort_unless(in_array($kelas, Kelas::tingkatList(), true), 404);

        $rombel = in_array($request->rombel, Siswa::ROMBEL_LIST, true) ? $request->rombel : '';
        $jenis = $request->jenis ?? self::JENIS_LIST[0];

        $siswas = Siswa::where('kelas', $kelas)
            ->where('status', 'Aktif')
            ->when($rombel, fn ($q) => $q->where('rombel', $rombel))
            ->orderBy('nama')
            ->get();

        if ($siswas->isEmpty()) {
            return back()->with('error', 'Tidak ada siswa aktif pada pilihan kelas ini.');
        }

        // Membuat banyak halaman butuh waktu & memori lebih besar
        set_time_limit(180);
        ini_set('memory_limit', '512M');

        $halaman = $siswas->map(fn ($s) => $this->dataRaport($s, $jenis))->all();
        $kelasJudul = trim($kelas . ' ' . $rombel);
        $kop = $this->kopBase64();

        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('cetak.print-semua', compact('halaman', 'jenis', 'kelasJudul', 'kop'))
            ->setPaper([0, 0, 595.35, 935.55], 'portrait');

        return $pdf->download('Raport-' . str($kelasJudul)->slug() . '.pdf');
    }

    // Kop surat (dari template raport), ditanam langsung agar pasti tampil di PDF
    private function kopBase64(): ?string
    {
        $path = public_path('assets/images/kop-raport.jpeg');

        return is_file($path)
            ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($path))
            : null;
    }

    public static function predikatHuruf(int $nilai): string
    {
        if ($nilai >= 85) {
            return 'A';
        }
        if ($nilai >= 70) {
            return 'B';
        }

        return 'C';
    }

    /**
     * Seluruh data raport diambil dari database:
     * kelas siswa -> daftar kitab kelas tsb -> nilai siswa -> KKM, predikat, deskripsi, rata-rata.
     */
    private function dataRaport(Siswa $siswa, string $jenis): array
    {
        $pengaturan = Pengaturan::current();
        $kkm = (int) ($pengaturan->kkm ?: self::KKM_DEFAULT);

        $nilaiMap = Raport::where('siswa_id', $siswa->id)
            ->where('tahun_pelajaran', RaportController::TAHUN_PELAJARAN)
            ->pluck('nilai', 'mapel');

        // Wali kelas = akun yang ditugaskan pada kelas (tingkat + rombel) siswa ini.
        // Siswa lama yang belum punya kelas_id dicari lewat tingkat + rombel.
        $kelasSiswa = $siswa->kelasRef ?: Kelas::where('tingkat', $siswa->kelas)->where('rombel', $siswa->rombel)->first();
        $namaWali = (string) ($kelasSiswa?->wali?->name ?: $siswa->wali_kelas);

        $rows = [];
        $jumlah = 0;
        $terisi = 0;

        foreach (RaportController::KITAB[$siswa->kelas] ?? [] as $kitab) {
            $nilai = $nilaiMap->has($kitab) ? (int) $nilaiMap[$kitab] : null;
            $huruf = $nilai === null ? null : self::predikatHuruf($nilai);

            if ($nilai !== null) {
                $jumlah += $nilai;
                $terisi++;
            }

            $rows[] = [
                'kitab' => $kitab,
                'nilai' => $nilai,
                'predikat' => $huruf,
                'deskripsi' => $huruf ? self::DESKRIPSI[$huruf] : null,
            ];
        }

        $rata = $terisi ? (int) round($jumlah / $terisi) : null;
        $rataHuruf = $rata === null ? null : self::predikatHuruf($rata);

        $keaktifan = Keaktifan::where('siswa_id', $siswa->id)
            ->selectRaw('jenis, COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        // Nama jenis kegiatan diambil dari database agar selalu cocok dengan menu Kegiatan
        $namaKegiatan = JenisKegiatan::orderBy('urutan')->pluck('nama')->all();
        if (empty($namaKegiatan)) {
            $namaKegiatan = ['Al-Miftah Lil ‘Ulum', 'Musyawarah', 'Qiro’atul Qur’an', 'Qiro’atul Kutub', 'Muhafadzoh'];
        }
        $kegiatanRows = NilaiKegiatan::with('jenis')
            ->where('siswa_id', $siswa->id)
            ->where('tahun_pelajaran', RaportController::TAHUN_PELAJARAN)
            ->get()
            ->mapWithKeys(fn ($n) => [$n->jenis->nama => $n])
            ->all();

        // Baris tabel kitab: hanya sebanyak kitab yang ada, tanpa baris kosong tambahan
        $barisKitab = [];
        for ($i = 0; $i < count($rows); $i++) {
            $r = $rows[$i] ?? null;
            $barisKitab[] = [
                'no' => $i + 1,
                'kitab' => $r['kitab'] ?? '',
                'kkm' => $r ? $kkm : '',
                'nilai' => $r['nilai'] ?? '',
                'predikat' => $r['predikat'] ?? '',
                'deskripsi' => $r['deskripsi'] ?? '',
            ];
        }

        // Predikat & keterangan kegiatan otomatis dari nilainya
        $barisKegiatan = [];
        foreach ($namaKegiatan as $i => $nama) {
            $k = $kegiatanRows[$nama] ?? null;
            $predK = $k ? NilaiKegiatan::predikatDariNilai((int) $k->nilai) : '';
            $barisKegiatan[] = [
                'no' => $i + 1,
                'nama' => $nama,
                'nilai' => $k ? $k->nilai : '',
                'predikat' => $predK,
                'ket' => $k ? NilaiKegiatan::KETERANGAN[$predK] : '',
            ];
        }

        return [
            'barisKitab' => $barisKitab,
            'barisKegiatan' => $barisKegiatan,
            'jumlahKegiatan' => count($barisKegiatan),
            'siswa' => $siswa,
            'jenis' => $jenis,
            'judul' => mb_strtoupper($jenis),
            'tahun' => $pengaturan->tahun_pelajaran,
            'kelasNama' => Kelas::namaTingkat($siswa->kelas),
            'nis' => $siswa->nis,
            'wali' => $namaWali,
            'waliBesar' => mb_strtoupper($namaWali),
            'kkm' => $kkm,
            'rows' => $rows,
            'rata' => $rata,
            'rataKelas' => $rataHuruf,
            'rataLabel' => $rataHuruf ? self::PREDIKAT_LABEL[$rataHuruf] : null,
            'keaktifan' => $keaktifan,
            'kegiatanRows' => collect($kegiatanRows)->map(fn ($n) => ['nilai' => $n->nilai, 'predikat' => $n->predikat, 'keterangan' => $n->keterangan])->all(),
            'sakit' => (int) ($keaktifan['Sakit'] ?? 0),
            'izin' => (int) ($keaktifan['Izin'] ?? 0),
            'tanpaKet' => (int) ($keaktifan['Tanpa Keterangan'] ?? 0),
            'tanggal' => $pengaturan->tanggal_raport,
            'tanggalCetak' => $pengaturan->tanggal_raport ?: '........................',
            'tempat' => 'Sukorejo',
        ];
    }
}
