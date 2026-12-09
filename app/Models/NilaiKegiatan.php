<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiKegiatan extends Model
{
    protected $fillable = ['siswa_id', 'kelas_id', 'jenis_kegiatan_id', 'nilai', 'predikat', 'keterangan', 'tahun_pelajaran'];

    protected $casts = ['nilai' => 'integer'];

    const PREDIKAT = ['A', 'B', 'C'];

    const KETERANGAN = ['A' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Cukup'];

    public static function predikatDariNilai(int $nilai): string
    {
        return $nilai >= 85 ? 'A' : ($nilai >= 70 ? 'B' : 'C');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisKegiatan::class, 'jenis_kegiatan_id');
    }
}
