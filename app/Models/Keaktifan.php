<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keaktifan extends Model
{
    use HasFactory;

    protected $fillable = ['siswa_id', 'tanggal', 'jenis', 'keterangan'];

    protected $casts = ['tanggal' => 'date'];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
