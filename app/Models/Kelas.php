<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['nama', 'tingkat', 'rombel', 'jenis_kelamin', 'urutan', 'wali_user_id'];

    /** Daftar bawaan (dipakai sebagai cadangan & oleh kode lama). Daftar sebenarnya: tingkatList(). */
    const TINGKAT_LIST = [
        'I Diniyah', 'II Diniyah', 'III Diniyah', 'IV Diniyah',
        'V Diniyah', 'VI Diniyah', 'VII Diniyah', 'VIII Diniyah',
    ];

    const TINGKAT_NAMA = [
        'I Diniyah' => 'I (Satu) Diniyah – Kelas 1 Ula',
        'II Diniyah' => 'II (Dua) Diniyah',
        'III Diniyah' => 'III (Tiga) Diniyah',
        'IV Diniyah' => 'IV (Empat) Diniyah',
        'V Diniyah' => 'V (Lima) Diniyah',
        'VI Diniyah' => 'VI (Enam) Diniyah',
        'VII Diniyah' => 'VII (Tujuh) Diniyah – Kelas 1 Wustho',
        'VIII Diniyah' => 'VIII (Delapan) Diniyah',
    ];

    /** Angkatan tertua = tingkat tertinggi. Ubah di sini jika pemetaan berubah. */
    const ANGKATAN_TINGKAT = [
        '2019' => 'VIII Diniyah',
        '2020' => 'VII Diniyah',
        '2021' => 'VI Diniyah',
        '2022' => 'V Diniyah',
        '2023' => 'IV Diniyah',
        '2024' => 'III Diniyah',
        '2025' => 'II Diniyah',
        '2026-2027' => 'I Diniyah',
    ];

    const JENIS_KELAMIN = ['Putra', 'Putri'];

    public static function jenisDariRombel(?string $rombel): ?string
    {
        return match (strtoupper((string) $rombel)) {
            'A' => 'Putra',
            'B' => 'Putri',
            default => null,
        };
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas_id');
    }

    /** Wali kelas = salah satu akun (tabel users). Ganti di sini, semua siswa kelas ini ikut. */
    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_user_id');
    }

    /** True bila kelas ini sudah dipegang akun Wali Kelas yang berstatus Aktif. */
    public function punyaWaliAktif(): bool
    {
        return $this->wali_user_id !== null
            && $this->wali !== null
            && $this->wali->role === User::ROLE_WALI_MURID
            && $this->wali->status === 'Aktif';
    }

    /**
     * Semua tingkat yang ada di tabel kelas, urut dari yang terendah.
     * Kelas baru (mis. "X Diniyah") otomatis ikut. Jika tabel kosong, pakai daftar bawaan.
     */
    public static function tingkatList(): array
    {
        try {
            $list = static::query()
                ->selectRaw('tingkat, MIN(urutan) as urut_min')
                ->groupBy('tingkat')
                ->orderBy('urut_min')
                ->pluck('tingkat')
                ->all();
        } catch (\Throwable $e) {
            $list = [];
        }

        return $list ?: self::TINGKAT_LIST;
    }

    public static function namaTingkat(?string $tingkat): string
    {
        return self::TINGKAT_NAMA[$tingkat] ?? (string) $tingkat;
    }

    public static function romawiKeAngka(string $romawi): int
    {
        $peta = ['I' => 1, 'V' => 5, 'X' => 10, 'L' => 50, 'C' => 100];
        $total = 0;
        $maks = 0;
        foreach (array_reverse(str_split(strtoupper(trim($romawi)))) as $huruf) {
            $nilai = $peta[$huruf] ?? 0;
            if ($nilai === 0) {
                return 0;
            }
            if ($nilai < $maks) {
                $total -= $nilai;
            } else {
                $total += $nilai;
                $maks = $nilai;
            }
        }

        return $total;
    }

    /** "x", "X", "x diniyah" -> "X Diniyah" */
    public static function normalisasiTingkat(string $input): string
    {
        $t = trim(preg_replace('/\s+/', ' ', $input));
        $t = trim(preg_replace('/\s*diniyah$/i', '', $t));
        $t = preg_match('/^[IVXLC]+$/i', $t) ? strtoupper($t) : ucwords(strtolower($t));

        return $t . ' Diniyah';
    }

    public static function urutanBaru(string $tingkat, string $rombel): int
    {
        $angka = self::romawiKeAngka(explode(' ', $tingkat)[0]);
        if ($angka === 0) {
            $angka = (int) ceil(((int) static::max('urutan')) / 10) + 1;
        }

        return $angka * 10 + (strtoupper($rombel) === 'A' ? 1 : 2);
    }

    public static function urutanTingkat(string $tingkat): int
    {
        $i = array_search($tingkat, self::TINGKAT_LIST, true);
        if ($i !== false) {
            return $i + 1;
        }
        $angka = self::romawiKeAngka(explode(' ', $tingkat)[0]);

        return $angka ?: 99;
    }
}