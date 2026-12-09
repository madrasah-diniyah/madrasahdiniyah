<?php

namespace App\Http\Controllers;

use App\Http\Traits\RestrictsByKelas;
use App\Models\Kegiatan;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    use RestrictsByKelas;

    const KELAS_LIST = ['Semua Kelas', ...\App\Models\Kelas::TINGKAT_LIST];
    public function index()
    {
        $kelasScope = $this->kelasScope();

        $query = Kegiatan::query();
        if ($kelasScope) {
            // Wali kelas tetap melihat kegiatan kelasnya sendiri + kegiatan untuk "Semua Kelas"
            $query->where(function ($q) use ($kelasScope) {
                $q->where('kelas', $kelasScope)->orWhere('kelas', 'Semua Kelas');
            });
        }

        $kegiatans = $query->orderByDesc('tanggal')->get();
        $kelasList = $kelasScope ? [$kelasScope] : self::KELAS_LIST;

        return view('kegiatan.index', ['kegiatans' => $kegiatans, 'kelasList' => $kelasList]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'kelas' => 'required|string',
            'keterangan' => 'nullable|string',
        ]);

        $kelasScope = $this->kelasScope();
        if ($kelasScope) {
            // Wali kelas tidak bisa membuat kegiatan untuk kelas lain atau "Semua Kelas"
            $data['kelas'] = $kelasScope;
        }

        Kegiatan::create($data);

        return redirect()->route('kegiatan.index')->with('success', 'Kegiatan berhasil ditambahkan');
    }

    public function destroy(Kegiatan $kegiatan)
    {
        $this->assertKelasAccess($kegiatan->kelas);

        $kegiatan->delete();

        return redirect()->route('kegiatan.index')->with('success', 'Kegiatan berhasil dihapus');
    }
}
