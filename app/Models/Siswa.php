<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Scopes\KelasWaliScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    use HasFactory;

    const ROMBEL_LIST = ['A', 'B'];

    protected $fillable = ['nis', 'nisn', 'nama', 'jenis_kelamin', 'kelas', 'rombel', 'kelas_id', 'wali_kelas', 'status'];

    protected static function booted(): void
    {
        // Wali Kelas hanya boleh menjangkau siswa kelasnya sendiri, di semua query.
        static::addGlobalScope(new KelasWaliScope);
    }

    /** Rombel yang boleh dipilih user saat ini: semua untuk Admin, hanya rombel kelasnya untuk Wali Kelas. */
    public static function rombelTersedia(): array
    {
        $user = auth()->user();

        if ($user && $user->isWaliKelas()) {
            $rombel = $user->kelasDitugaskan?->rombel;

            return $rombel ? [$rombel] : [];
        }

        return self::ROMBEL_LIST;
    }

    public function getKelasRombelAttribute(): string
    {
        return trim($this->kelas . ' ' . ($this->rombel ?? ''));
    }

    /**
     * Wali kelas selalu mengikuti kelasnya (akun yang dipilih di Data Siswa > Wali Kelas).
     * Semua kode yang memakai $siswa->wali_kelas (tabel, cetak raport) otomatis ikut berganti.
     * Nilai lama di kolom siswas.wali_kelas hanya dipakai bila kelas belum punya wali.
     */
    public function getWaliKelasAttribute($value)
    {
        return $this->kelasRef?->wali?->name ?: $value;
    }

    public function kelasRef(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function nilaiKegiatans(): HasMany
    {
        return $this->hasMany(NilaiKegiatan::class);
    }

    public function raports(): HasMany
    {
        return $this->hasMany(Raport::class);
    }

    public function keaktifans(): HasMany
    {
        return $this->hasMany(Keaktifan::class);
    }

    public function rataRata(): int
    {
        $nilai = $this->raports->pluck('nilai');
        if ($nilai->isEmpty()) {
            return 0;
        }
        return (int) round($nilai->avg());
    }

    public function predikat(): array
    {
        $rata = $this->rataRata();
        if ($rata >= 85) {
            return ['label' => 'A - Sangat Baik', 'class' => 'A'];
        }
        if ($rata >= 70) {
            return ['label' => 'B - Baik', 'class' => 'B'];
        }
        return ['label' => 'C - Cukup', 'class' => 'C'];
    }
}