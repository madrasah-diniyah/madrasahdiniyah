<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Raport extends Model
{
    use HasFactory;

    protected $fillable = ['siswa_id', 'mapel', 'nilai', 'tahun_pelajaran'];

    protected $casts = ['nilai' => 'integer'];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
