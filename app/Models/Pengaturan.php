<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use HasFactory;

    protected $fillable = ['nama_madrasah', 'alamat', 'tahun_pelajaran', 'email', 'kkm', 'tanggal_raport'];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'nama_madrasah' => 'Pondok Madrasah Diniyah Miftahul Ulum',
            'alamat' => 'Sukorejo',
            'tahun_pelajaran' => '2026/2027',
            'email' => 'admin@miftahululum.sch.id',
            'kkm' => 70,
        ]);
    }
}
