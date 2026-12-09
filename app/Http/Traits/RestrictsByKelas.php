<?php

namespace App\Http\Traits;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;

/**
 * Pembatasan akses per kelas untuk Wali Kelas.
 *
 * Sumber kebenaran = tabel kelas (kolom wali_user_id): satu akun, satu kelas
 * (tingkat + rombel). Pembatasan query data siswa juga dijaga otomatis oleh
 * App\Models\Scopes\KelasWaliScope; trait ini dipakai controller untuk mengunci
 * pilihan di tampilan dan menolak akses langsung (403).
 */
trait RestrictsByKelas
{
    protected function isWaliKelas(): bool
    {
        $user = Auth::user();

        return $user && $user->isWaliKelas();
    }

    /** Kelas yang ditugaskan ke Wali Kelas saat ini, atau null bila bukan wali / belum ditugaskan. */
    protected function kelasDitugaskan(): ?Kelas
    {
        return $this->isWaliKelas() ? Auth::user()->kelasDitugaskan : null;
    }

    /**
     * Tingkat kelas yang membatasi akses user saat ini (mis. "I Diniyah"),
     * atau null kalau user ini (Admin/Guru) tidak dibatasi per kelas.
     * Wali Kelas yang belum ditugaskan ke kelas mana pun ditolak (403), bukan dibiarkan bebas.
     */
    protected function kelasScope(): ?string
    {
        if (! $this->isWaliKelas()) {
            return null;
        }

        $kelas = $this->kelasDitugaskan();

        if (! $kelas) {
            abort(403, 'Akun Anda belum ditugaskan ke kelas mana pun. Hubungi admin madrasah.');
        }

        return $kelas->tingkat;
    }

    /** Rombel (A/B) yang membatasi akses user saat ini, atau null bila tidak dibatasi. */
    protected function rombelScope(): ?string
    {
        return $this->kelasScope() === null ? null : $this->kelasDitugaskan()->rombel;
    }

    /** Pastikan tingkat (dan rombel, bila diberikan) boleh diakses user saat ini. */
    protected function assertKelasAccess(?string $kelas, ?string $rombel = null): void
    {
        $scope = $this->kelasScope();

        if ($scope === null) {
            return;
        }

        if ($kelas !== $scope || ($rombel !== null && $rombel !== $this->rombelScope())) {
            abort(403, 'Anda tidak memiliki akses ke data kelas ini.');
        }
    }

    /** Pastikan siswa berada di kelas (tingkat + rombel) yang ditugaskan ke user saat ini. */
    protected function assertSiswaAccess(?Siswa $siswa): void
    {
        if ($this->kelasScope() === null) {
            return;
        }

        if (! $siswa) {
            abort(403, 'Anda tidak memiliki akses ke data kelas ini.');
        }

        $this->assertKelasAccess($siswa->kelas, $siswa->rombel);
    }
}
