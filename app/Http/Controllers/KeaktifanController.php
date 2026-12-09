<?php

namespace App\Http\Controllers;

use App\Http\Traits\RestrictsByKelas;
use App\Models\Keaktifan;
use App\Models\Siswa;
use Illuminate\Http\Request;

class KeaktifanController extends Controller
{
    use RestrictsByKelas;

    const KELAS_LIST = \App\Models\Kelas::TINGKAT_LIST;

    /**
     * Absensi harian: pilih Kelas -> pilih Rombel (A/B) -> pilih Tanggal -> tampil daftar siswa
     * dengan status default "Hadir", tinggal diubah untuk yang Sakit/Izin/Tanpa Keterangan.
     */
    public function index(Request $request)
    {
        $kelasScope = $this->kelasScope();
        $kelasList = $kelasScope ? [$kelasScope] : self::KELAS_LIST;

        // Jumlah siswa aktif per kelas, untuk kartu pilihan kelas.
        $countBase = Siswa::where('status', 'Aktif');
        if ($kelasScope) {
            $countBase->where('kelas', $kelasScope);
        }
        $jumlahKelas = (clone $countBase)
            ->selectRaw('kelas, COUNT(*) as total')
            ->groupBy('kelas')
            ->pluck('total', 'kelas');

        // Kelas terpilih: untuk Wali Murid/Wali Kelas selalu terkunci ke kelasnya sendiri.
        $selectedKelas = $kelasScope ?: (string) $request->query('kelas', '');
        if ($selectedKelas && ! in_array($selectedKelas, self::KELAS_LIST, true)) {
            $selectedKelas = '';
        }
        if ($kelasScope) {
            $selectedKelas = $kelasScope;
        }

        // Jumlah siswa per rombel pada kelas terpilih, untuk kartu pilihan rombel.
        $jumlahRombel = ['A' => 0, 'B' => 0];
        if ($selectedKelas) {
            $rombelBase = Siswa::where('status', 'Aktif')->where('kelas', $selectedKelas);
            foreach (Siswa::ROMBEL_LIST as $r) {
                $jumlahRombel[$r] = (clone $rombelBase)->where('rombel', $r)->count();
            }
        }

        // Wali kelas: rombel terkunci ke rombel kelasnya.
        $selectedRombel = $this->rombelScope() ?: (string) $request->query('rombel', '');
        if (! in_array($selectedRombel, Siswa::ROMBEL_LIST, true)) {
            $selectedRombel = '';
        }

        $tanggal = $request->query('tanggal') ?: now()->toDateString();

        $siswaList = collect();
        if ($selectedKelas && $selectedRombel) {
            $siswaList = Siswa::where('status', 'Aktif')
                ->where('kelas', $selectedKelas)
                ->where('rombel', $selectedRombel)
                ->orderBy('nama')
                ->get();

            $existing = Keaktifan::whereIn('siswa_id', $siswaList->pluck('id'))
                ->where('tanggal', $tanggal)
                ->get()
                ->keyBy('siswa_id');

            $siswaList->each(function ($s) use ($existing) {
                $s->status_hari_ini = optional($existing->get($s->id))->jenis ?: 'Hadir';
            });
        }

        // Statistik bulan berjalan (dibatasi kelas untuk Wali Murid/Wali Kelas).
        $statQuery = Keaktifan::whereHas('siswa', function ($q) use ($kelasScope) {
            if ($kelasScope) {
                $q->where('kelas', $kelasScope);
            }
        })->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year);

        $sakit = (clone $statQuery)->where('jenis', 'Sakit')->count();
        $izin = (clone $statQuery)->where('jenis', 'Izin')->count();
        $alpa = (clone $statQuery)->where('jenis', 'Tanpa Keterangan')->count();

        return view('keaktifan.index', compact(
            'kelasList', 'jumlahKelas', 'selectedKelas',
            'jumlahRombel', 'selectedRombel', 'tanggal',
            'siswaList', 'sakit', 'izin', 'alpa'
        ));
    }

    /**
     * Simpan absensi satu kelas+rombel pada satu tanggal sekaligus.
     * Siswa berstatus "Hadir" tidak disimpan sebagai baris (hemat data); hanya yang
     * tidak hadir (Sakit/Izin/Tanpa Keterangan) yang dicatat ke tabel keaktifans.
     */
    public function simpanAbsen(Request $request)
    {
        $data = $request->validate([
            'kelas' => ['required', 'string', 'in:' . implode(',', self::KELAS_LIST)],
            'rombel' => ['required', 'in:' . implode(',', Siswa::ROMBEL_LIST)],
            'tanggal' => ['required', 'date'],
            'absen' => ['required', 'array'],
            'absen.*' => ['required', 'in:Hadir,Sakit,Izin,Tanpa Keterangan'],
        ]);

        // Pastikan Wali Murid/Wali Kelas hanya bisa menyimpan absensi kelasnya sendiri,
        // walaupun form di-manipulasi langsung.
        $this->assertKelasAccess($data['kelas'], $data['rombel']);

        $siswaIds = Siswa::where('kelas', $data['kelas'])
            ->where('rombel', $data['rombel'])
            ->pluck('id')
            ->all();

        foreach ($data['absen'] as $siswaId => $jenis) {
            // Abaikan siswa_id yang bukan milik kelas+rombel yang sedang dipilih.
            if (! in_array((int) $siswaId, $siswaIds, true)) {
                continue;
            }

            if ($jenis === 'Hadir') {
                Keaktifan::where('siswa_id', $siswaId)->where('tanggal', $data['tanggal'])->delete();
            } else {
                Keaktifan::updateOrCreate(
                    ['siswa_id' => $siswaId, 'tanggal' => $data['tanggal']],
                    ['jenis' => $jenis]
                );
            }
        }

        return redirect()->route('keaktifan.index', [
            'kelas' => $data['kelas'],
            'rombel' => $data['rombel'],
            'tanggal' => $data['tanggal'],
        ])->with('success', 'Absensi tanggal '.\Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y').' berhasil disimpan');
    }

    /**
     * Tab "Data Absensi": riwayat catatan Sakit/Izin/Tanpa Keterangan (bukan "Hadir",
     * karena "Hadir" memang tidak disimpan sebagai baris) untuk satu kelas+bulan,
     * bisa disaring lagi per rombel.
     */
    public function data(Request $request)
    {
        $kelasScope = $this->kelasScope();
        $kelasList = $kelasScope ? [$kelasScope] : self::KELAS_LIST;

        $selectedKelas = $kelasScope ?: (string) $request->query('kelas', $kelasList[0] ?? '');
        if ($kelasScope) {
            $selectedKelas = $kelasScope;
        } elseif (! in_array($selectedKelas, self::KELAS_LIST, true)) {
            $selectedKelas = $kelasList[0] ?? '';
        }

        $selectedRombel = $this->rombelScope() ?: (string) $request->query('rombel', '');
        if ($selectedRombel !== '' && ! in_array($selectedRombel, Siswa::ROMBEL_LIST, true)) {
            $selectedRombel = '';
        }

        $bulan = (string) $request->query('bulan', now()->format('Y-m'));
        try {
            $periode = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        } catch (\Exception $e) {
            $periode = now()->startOfMonth();
            $bulan = $periode->format('Y-m');
        }

        $riwayat = collect();
        if ($selectedKelas) {
            $riwayat = Keaktifan::with('siswa')
                ->whereHas('siswa', function ($q) use ($selectedKelas, $selectedRombel) {
                    $q->where('kelas', $selectedKelas);
                    if ($selectedRombel) {
                        $q->where('rombel', $selectedRombel);
                    }
                })
                ->whereBetween('tanggal', [$periode->copy()->startOfMonth()->toDateString(), $periode->copy()->endOfMonth()->toDateString()])
                ->orderByDesc('tanggal')
                ->get();
        }

        $sakit = $riwayat->where('jenis', 'Sakit')->count();
        $izin = $riwayat->where('jenis', 'Izin')->count();
        $alpa = $riwayat->where('jenis', 'Tanpa Keterangan')->count();

        return view('keaktifan.data', compact(
            'kelasList', 'selectedKelas', 'selectedRombel', 'bulan',
            'riwayat', 'sakit', 'izin', 'alpa'
        ));
    }

    public function destroy(Keaktifan $keaktifan)
    {
        $this->assertSiswaAccess($keaktifan->siswa);

        $tanggal = $keaktifan->tanggal;
        $keaktifan->delete();

        return redirect()->route('keaktifan.data', ['bulan' => $tanggal->format('Y-m')])
            ->with('success', 'Catatan berhasil dihapus');
    }
}
