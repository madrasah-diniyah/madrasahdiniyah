<?php

namespace App\Http\Traits;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Pembatasan Data Raport per wali kelas: satu wali kelas hanya melihat kelas yang ia ampu
 * (tingkat + rombel, mis. "III Diniyah B"), bukan semua rombel di tingkat itu.
 *
 * Sumber kelas wali = Data Siswa > Wali Kelas (kolom kelas.wali_user_id).
 * Admin, dan guru yang tidak menjadi wali kelas, tidak dibatasi.
 */
trait RestrictsRaportByWali
{
    private ?array $batasRaportCache = null;
    private bool $batasRaportSudah = false;

    /**
     * null  = tidak dibatasi (Admin / guru biasa).
     * array = daftar kelas yang boleh dilihat, tiap item ['tingkat' => 'III Diniyah', 'rombel' => 'B'|null].
     *         Array kosong = tidak boleh melihat kelas apa pun.
     */
    protected function batasRaport(): ?array
    {
        if ($this->batasRaportSudah) {
            return $this->batasRaportCache;
        }
        $this->batasRaportSudah = true;

        $user = Auth::user();
        if (! $user || $user->role === 'admin') {
            return $this->batasRaportCache = null;
        }

        $kelasWali = Kelas::where('wali_user_id', $user->id)->orderBy('urutan')->get(['tingkat', 'rombel']);

        if ($kelasWali->isNotEmpty()) {
            return $this->batasRaportCache = $kelasWali
                ->map(fn ($k) => ['tingkat' => $k->tingkat, 'rombel' => $k->rombel])
                ->all();
        }

        if ($user->role === 'wali_murid') {
            // Akun lama yang belum dipilih sebagai wali di Data Siswa: pakai tingkat dari data akun.
            // Kalau itu pun kosong, jangan tampilkan apa pun (bukan menampilkan semuanya).
            return $this->batasRaportCache = $user->kelas
                ? [['tingkat' => $user->kelas, 'rombel' => null]]
                : [];
        }

        return $this->batasRaportCache = null;   // guru yang bukan wali kelas
    }

    protected function raportDibatasi(): bool
    {
        return $this->batasRaport() !== null;
    }

    /** Batasi query Siswa ke kelas wali. Query tanpa batas dibiarkan apa adanya. */
    protected function batasiSiswaRaport(Builder $query): Builder
    {
        $batas = $this->batasRaport();
        if ($batas === null) {
            return $query;
        }
        if ($batas === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($batas) {
            foreach ($batas as $b) {
                $q->orWhere(function (Builder $x) use ($b) {
                    $x->where('kelas', $b['tingkat']);
                    if ($b['rombel']) {
                        $x->where('rombel', $b['rombel']);
                    }
                });
            }
        });
    }

    /** Apakah kelas ini ($tingkat, $rombel) termasuk kelas yang boleh diakses user. */
    protected function bolehKelasRaport(?string $tingkat, ?string $rombel): bool
    {
        $batas = $this->batasRaport();
        if ($batas === null) {
            return true;
        }
        foreach ($batas as $b) {
            if ($b['tingkat'] === $tingkat && ($b['rombel'] === null || $b['rombel'] === $rombel)) {
                return true;
            }
        }

        return false;
    }

    protected function assertRaportAccess(Siswa $siswa): void
    {
        abort_unless(
            $this->bolehKelasRaport($siswa->kelas, $siswa->rombel),
            403,
            'Anda tidak memiliki akses ke data raport kelas ini.'
        );
    }
}
