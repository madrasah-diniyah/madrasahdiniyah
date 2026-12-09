<?php

namespace App\Http\Controllers;

use App\Http\Traits\RestrictsByKelas;
use App\Models\Raport;
use App\Models\Siswa;

class DashboardController extends Controller
{
    use RestrictsByKelas;

    public function index()
    {
        // Wali Kelas yang belum ditugaskan ke kelas mana pun: dashboard tetap bisa dibuka (kosong),
        // data siswa otomatis kosong lewat KelasWaliScope.
        $belumBertugas = $this->isWaliKelas() && ! $this->kelasDitugaskan();
        $kelasScope = $belumBertugas ? null : $this->kelasScope();

        $siswaQuery = Siswa::query();   // sudah dibatasi ke kelas wali oleh KelasWaliScope

        $totalSiswa = (clone $siswaQuery)->where('status', 'Aktif')->count();
        $jumlahKelas = $this->isWaliKelas()
            ? ($belumBertugas ? 0 : 1)
            : Siswa::distinct('kelas')->count('kelas');
        $totalSiswaSemua = max((clone $siswaQuery)->count(), 1);

        $raportQuery = Raport::query();
        if ($this->isWaliKelas()) {
            $raportQuery->whereHas('siswa');   // siswa sudah dibatasi ke kelas wali
        }
        $siswaSudahRaport = (clone $raportQuery)->distinct('siswa_id')->count('siswa_id');
        $raportPct = (int) round(($siswaSudahRaport / $totalSiswaSemua) * 100);

        $siswaTerbaru = (clone $siswaQuery)->latest()->take(3)->get();

        return view('dashboard', compact('totalSiswa', 'jumlahKelas', 'raportPct', 'siswaTerbaru'));
    }
}
