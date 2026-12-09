<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\PenugasanWaliKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    /** Pengelolaan kelas sekarang ada di halaman Data Siswa. */
    public function index()
    {
        return redirect()->route('siswa.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tingkat' => ['required', 'string', 'max:20'],
            'rombel' => ['required', Rule::in(Siswa::ROMBEL_LIST)],
            'wali_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $tingkat = Kelas::normalisasiTingkat($request->tingkat);
        $rombel = $request->rombel;

        if (Kelas::where('tingkat', $tingkat)->where('rombel', $rombel)->exists()) {
            return back()->withInput()->with('error', "Kelas {$tingkat} {$rombel} sudah ada.");
        }

        $waliId = $request->wali_user_id ?: null;
        if ($waliId && ($pesan = PenugasanWaliKelas::cekAkunSudahBertugas(User::findOrFail($waliId)))) {
            return back()->withInput()->with('error', $pesan);
        }

        Kelas::create([
            'nama' => "{$tingkat} {$rombel}",
            'tingkat' => $tingkat,
            'rombel' => $rombel,
            'jenis_kelamin' => Kelas::jenisDariRombel($rombel),
            'urutan' => Kelas::urutanBaru($tingkat, $rombel),
            'wali_user_id' => $waliId,
        ]);

        return redirect()->route('siswa.index', ['kelas' => $tingkat])
            ->with('success', "Kelas {$tingkat} {$rombel} berhasil ditambahkan");
    }

    /** Ganti wali kelas banyak kelas sekaligus: wali[<id kelas>] = <id akun>. */
    public function updateWali(Request $request)
    {
        $request->validate([
            'wali' => ['nullable', 'array'],
            'wali.*' => ['nullable', 'exists:users,id'],
        ]);

        $input = collect((array) $request->input('wali', []))
            ->mapWithKeys(fn ($userId, $kelasId) => [(int) $kelasId => $userId ? (int) $userId : null]);

        // 1) Satu akun tidak boleh dipilih untuk dua kelas dalam satu form.
        $ganda = $input->filter()->countBy()->filter(fn ($n) => $n > 1)->keys();
        if ($ganda->isNotEmpty()) {
            $nama = User::whereIn('id', $ganda)->pluck('name')->implode(', ');

            return back()->with('error', "{$nama} dipilih untuk lebih dari satu kelas. Satu akun Wali Kelas hanya boleh memegang satu kelas.");
        }

        try {
            DB::transaction(function () use ($input) {
                $kelasIds = $input->keys()->all();
                $kelasMap = Kelas::whereIn('id', $kelasIds)->get()->keyBy('id');

                // 2) Kosongkan dulu kelas yang ikut diubah (supaya tukar posisi A <-> B tidak bentrok).
                Kelas::whereIn('id', $kelasMap->keys())->update(['wali_user_id' => null]);

                // 3) Isi ulang; tolak bila akun masih memegang kelas lain di luar form ini.
                foreach ($input as $kelasId => $userId) {
                    if (! $userId || ! $kelasMap->has($kelasId)) {
                        continue;
                    }
                    $user = User::findOrFail($userId);
                    if ($pesan = PenugasanWaliKelas::cekAkunSudahBertugas($user, $kelasId)) {
                        throw new \RuntimeException($pesan);
                    }
                    Kelas::where('id', $kelasId)->update(['wali_user_id' => $userId]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Wali kelas berhasil diperbarui');
    }

    public function update(Request $request, Kelas $kelas)
    {
        $request->validate([
            'wali_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $waliId = $request->wali_user_id ? (int) $request->wali_user_id : null;

        if ($waliId) {
            $user = User::findOrFail($waliId);
            if ($pesan = PenugasanWaliKelas::cekAkunSudahBertugas($user, $kelas->id)) {
                return back()->with('error', $pesan);
            }
        }

        $kelas->update(['wali_user_id' => $waliId]);

        return back()->with('success', "Wali kelas {$kelas->nama} berhasil diperbarui");
    }

    public function destroy(Kelas $kelas)
    {
        if ($kelas->siswas()->exists()) {
            return back()->with('error', "Kelas {$kelas->nama} masih memiliki siswa, pindahkan atau hapus siswanya dulu.");
        }

        $kelas->delete();

        return back()->with('success', "Kelas {$kelas->nama} dihapus");
    }
}
