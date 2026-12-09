<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat aturan penugasan Wali Kelas:
 *  - satu akun Wali Kelas hanya boleh memegang satu kelas;
 *  - satu kelas hanya boleh punya satu Wali Kelas aktif.
 */
class PenugasanWaliKelas
{
    /**
     * Periksa apakah $user boleh ditugaskan ke $kelas.
     * Mengembalikan pesan kesalahan (bahasa Indonesia) atau null bila boleh.
     */
    public static function cekKonflik(?User $user, Kelas $kelas): ?string
    {
        $kelas->loadMissing('wali');

        // Kelas sudah dipegang Wali Kelas aktif lain?
        if ($kelas->punyaWaliAktif() && (! $user || $kelas->wali_user_id !== $user->id)) {
            return "Kelas {$kelas->nama} sudah memiliki Wali Kelas aktif ({$kelas->wali->name}). Satu kelas hanya boleh memiliki satu Wali Kelas.";
        }

        return null;
    }

    /** Pesan bila $user sudah memegang kelas lain selain $kecuali (null bila tidak ada). */
    public static function cekAkunSudahBertugas(User $user, ?int $kecualiKelasId = null): ?string
    {
        $lain = Kelas::where('wali_user_id', $user->id)
            ->when($kecualiKelasId, fn ($q) => $q->where('id', '!=', $kecualiKelasId))
            ->first();

        if ($lain) {
            return "Akun {$user->name} sudah menjadi Wali Kelas {$lain->nama}. Satu akun Wali Kelas hanya boleh memegang satu kelas.";
        }

        return null;
    }

    /**
     * Tetapkan $user sebagai wali $kelas. Penugasan lama milik $user (jika ada) dilepas
     * lebih dulu supaya tidak pernah ada dua penugasan aktif. Dijalankan dalam transaksi.
     */
    public static function pindahkan(User $user, Kelas $kelas): void
    {
        DB::transaction(function () use ($user, $kelas) {
            Kelas::where('wali_user_id', $user->id)->where('id', '!=', $kelas->id)->update(['wali_user_id' => null]);
            Kelas::where('id', $kelas->id)->update(['wali_user_id' => $user->id]);
        });
    }

    /** Lepas semua penugasan kelas milik $user. */
    public static function lepas(User $user): void
    {
        Kelas::where('wali_user_id', $user->id)->update(['wali_user_id' => null]);
    }
}
