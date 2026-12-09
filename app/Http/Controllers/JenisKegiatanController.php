<?php

namespace App\Http\Controllers;

use App\Http\Traits\RestrictsByKelas;
use App\Models\JenisKegiatan;
use App\Models\NilaiKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kelola daftar jenis kegiatan (tambah, ubah nama, hapus).
 * Daftar ini dipakai form Nilai Kegiatan dan PDF raport, jadi perubahan langsung berlaku di keduanya.
 */
class JenisKegiatanController extends Controller
{
    use RestrictsByKelas;

    private function izin(): void
    {
        // Wali kelas hanya mengisi nilai, tidak boleh mengubah daftar kegiatan
        abort_if($this->isWaliKelas(), 403, 'Anda tidak memiliki akses untuk mengelola jenis kegiatan.');
    }

    public function store(Request $request)
    {
        $this->izin();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', 'unique:jenis_kegiatans,nama'],
        ], [
            'nama.unique' => 'Jenis kegiatan dengan nama tersebut sudah ada.',
        ]);

        $jenis = new JenisKegiatan();
        $jenis->nama = trim($data['nama']);
        $jenis->urutan = min(255, ((int) JenisKegiatan::max('urutan')) + 1);
        $jenis->save();

        return redirect()->route('nilai-kegiatan.index')
            ->with('success', "Kegiatan \"{$jenis->nama}\" berhasil ditambahkan");
    }

    public function update(Request $request, JenisKegiatan $jenisKegiatan)
    {
        $this->izin();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('jenis_kegiatans', 'nama')->ignore($jenisKegiatan->id)],
        ], [
            'nama.unique' => 'Jenis kegiatan dengan nama tersebut sudah ada.',
        ]);

        $jenisKegiatan->nama = trim($data['nama']);
        $jenisKegiatan->save();

        return redirect()->route('nilai-kegiatan.index')
            ->with('success', 'Nama kegiatan berhasil diperbarui');
    }

    public function destroy(JenisKegiatan $jenisKegiatan)
    {
        $this->izin();

        if (JenisKegiatan::count() <= 1) {
            return redirect()->route('nilai-kegiatan.index')
                ->with('error', 'Minimal harus ada satu jenis kegiatan.');
        }

        // Nilai milik kegiatan ini ikut dihapus (kolom jenis_kegiatan_id memakai restrictOnDelete,
        // jadi nilainya harus dihapus dulu sebelum jenisnya)
        $nama = $jenisKegiatan->nama;
        $jumlah = DB::transaction(function () use ($jenisKegiatan) {
            $n = NilaiKegiatan::where('jenis_kegiatan_id', $jenisKegiatan->id)->delete();
            $jenisKegiatan->delete();

            return $n;
        });

        return redirect()->route('nilai-kegiatan.index')
            ->with('success', "Kegiatan \"{$nama}\" dihapus beserta {$jumlah} nilai siswa.");
    }
}
