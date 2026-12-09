<?php

namespace App\Http\Controllers;

use App\Exports\SiswaTemplateExport;
use App\Http\Traits\RestrictsByKelas;
use App\Imports\SiswaImport;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class SiswaController extends Controller
{
    use RestrictsByKelas;

    const KELAS_LIST = \App\Models\Kelas::TINGKAT_LIST;

    public function index(Request $request)
    {
        $kelasScope = $this->kelasScope();

        // Hitungan per kelas untuk kartu filter — tidak terpengaruh filter kelas yang
        // sedang aktif (supaya semua kartu tetap menunjukkan jumlah totalnya),
        // tapi tetap dibatasi ke kelasnya sendiri kalau yang login Wali Murid.
        $countBase = Siswa::query();   // wali kelas: otomatis hanya kelasnya (KelasWaliScope)
        if ($kelasScope) {
            $countBase->where('kelas', $kelasScope);
        }
        $totalSiswaSemua = (clone $countBase)->count();
        $jumlahKelas = (clone $countBase)->selectRaw('kelas, COUNT(*) as total')->groupBy('kelas')->pluck('total', 'kelas');

        // Hitungan per kelas + rombel ('-' = rombel belum diatur)
        $jumlahRombel = [];
        (clone $countBase)->selectRaw('kelas, rombel, COUNT(*) as total')->groupBy('kelas', 'rombel')->get()
            ->each(function ($r) use (&$jumlahRombel) {
                $jumlahRombel[$r->kelas][$r->rombel ?? '-'] = $r->total;
            });

        $query = Siswa::query();

        if ($kelasScope) {
            // Wali kelas: paksa hanya kelasnya sendiri, abaikan input kelas dari luar
            $query->where('kelas', $kelasScope);
        } elseif ($request->filled('kelas') && $request->kelas !== 'Semua') {
            $query->where('kelas', $request->kelas);
        }

        // Filter rombel hanya berlaku jika sebuah kelas sedang dipilih
        $kelasAktif = $kelasScope ?: ($request->kelas ?? 'Semua');
        $rombelFilter = $this->rombelScope() ?: (string) $request->query('rombel', '');
        if ($kelasAktif !== 'Semua' && $rombelFilter === '-') {
            $query->whereNull('rombel');
        } elseif ($kelasAktif !== 'Semua' && in_array($rombelFilter, Siswa::ROMBEL_LIST, true)) {
            $query->where('rombel', $rombelFilter);
        } else {
            $rombelFilter = '';
        }

        // Pencarian nama dilakukan langsung di browser saat mengetik (lihat siswa/index.blade.php),
        // jadi semua siswa pada kelas/rombel terpilih dikirim ke halaman.

        $siswas = $query->with('kelasRef.wali')->orderByDesc('id')->get();

        return view('siswa.index', [
            'siswas' => $siswas,
            'kelasList' => $kelasScope ? [$kelasScope] : Kelas::tingkatList(),
            // Daftar kelas & akun wali hanya dipakai modal pengelolaan kelas milik Admin.
            'semuaKelas' => $this->isWaliKelas() ? collect() : Kelas::with('wali:id,name')->orderBy('urutan')->get(),
            'userList' => $this->isWaliKelas() ? collect() : User::where('role', User::ROLE_WALI_MURID)
                ->orWhereIn('id', Kelas::whereNotNull('wali_user_id')->pluck('wali_user_id'))
                ->orderBy('name')->get(['id', 'name']),
            'search' => $request->search,
            'kelasFilter' => $kelasScope ?: ($request->kelas ?? 'Semua'),
            'kelasLocked' => (bool) $kelasScope,
            'totalSiswaSemua' => $totalSiswaSemua,
            'jumlahKelas' => $jumlahKelas,
            'jumlahRombel' => $jumlahRombel,
            'rombelList' => Siswa::rombelTersedia(),
            'rombelFilter' => $rombelFilter,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nis' => 'required|string|max:50|unique:siswas,nis',
            'nisn' => 'nullable|string|max:50|unique:siswas,nisn',
            'nama' => 'required|string|max:255',
            'kelas' => 'required|string',
            'rombel' => 'required|in:' . implode(',', Siswa::ROMBEL_LIST),
            'status' => 'required|in:Aktif,Tidak Aktif',
        ]);

        $kelasScope = $this->kelasScope();
        if ($kelasScope) {
            // Wali kelas tidak bisa menaruh siswa di kelas/rombel lain walau form diubah manual.
            $data['kelas'] = $kelasScope;
            $data['rombel'] = $this->rombelScope();
        }

        $kelas = $this->cariKelas($data['kelas'], $data['rombel']);
        if (! $kelas) {
            return back()->withInput()->with('error', "Kelas {$data['kelas']} {$data['rombel']} belum ada. Tambahkan dulu lewat tombol Tambah Kelas.");
        }
        $data['kelas_id'] = $kelas->id;
        $data['jenis_kelamin'] = $kelas->jenis_kelamin;

        Siswa::create($data);

        return redirect()->route('siswa.index')->with('success', 'Siswa baru berhasil ditambahkan');
    }

    public function update(Request $request, Siswa $siswa)
    {
        $this->assertSiswaAccess($siswa);

        $data = $request->validate([
            'nis' => 'nullable|string|max:50|unique:siswas,nis,' . $siswa->id,
            'nisn' => 'nullable|string|max:50|unique:siswas,nisn,' . $siswa->id,
            'nama' => 'required|string|max:255',
            'kelas' => 'required|string',
            'rombel' => 'required|in:' . implode(',', Siswa::ROMBEL_LIST),
            'status' => 'required|in:Aktif,Tidak Aktif',
        ]);

        $kelasScope = $this->kelasScope();
        if ($kelasScope) {
            // Wali kelas tidak bisa menaruh siswa di kelas/rombel lain walau form diubah manual.
            $data['kelas'] = $kelasScope;
            $data['rombel'] = $this->rombelScope();
        }

        $kelas = $this->cariKelas($data['kelas'], $data['rombel']);
        if (! $kelas) {
            return back()->withInput()->with('error', "Kelas {$data['kelas']} {$data['rombel']} belum ada. Tambahkan dulu lewat tombol Tambah Kelas.");
        }
        $data['kelas_id'] = $kelas->id;
        $data['jenis_kelamin'] = $kelas->jenis_kelamin;

        $siswa->update($data);

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil diperbarui');
    }

    private function cariKelas(string $tingkat, string $rombel): ?Kelas
    {
        return Kelas::where('tingkat', $tingkat)->where('rombel', $rombel)->first();
    }

    public function destroy(Siswa $siswa)
    {
        $this->assertSiswaAccess($siswa);

        $siswa->delete();

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil dihapus');
    }

    /**
     * Hapus beberapa siswa sekaligus berdasarkan daftar ID yang dicentang di halaman.
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:siswas,id',
        ]);

        $query = Siswa::whereIn('id', $request->ids);

        $kelasScope = $this->kelasScope();
        if ($kelasScope) {
            $query->where('kelas', $kelasScope);
        }

        $count = $query->count();
        $query->delete();

        return redirect()->route('siswa.index')->with('success', "{$count} siswa berhasil dihapus");
    }

    /**
     * Unduh file template Excel untuk import data siswa.
     */
    public function importTemplate()
    {
        return Excel::download(new SiswaTemplateExport, 'template-import-siswa.xlsx');
    }

    /**
     * Proses import data siswa dari file Excel.
     * Pencocokan data memakai NIS: kalau NIS sudah ada di database, datanya
     * diperbarui; kalau belum ada, dibuat sebagai siswa baru.
     * Wali kelas hanya bisa mengimpor data untuk kelasnya sendiri.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $import = new SiswaImport($this->kelasScope(), $this->rombelScope());
        Excel::import($import, $request->file('file'));

        $summary = "Import selesai: {$import->createdCount} siswa baru ditambahkan, {$import->updatedCount} siswa diperbarui.";

        if (!empty($import->errors)) {
            $summary .= ' ' . count($import->errors) . ' baris gagal diproses.';

            return redirect()->route('siswa.index')
                ->with('success', $summary)
                ->with('import_errors', $import->errors);
        }

        return redirect()->route('siswa.index')->with('success', $summary);
    }
}
