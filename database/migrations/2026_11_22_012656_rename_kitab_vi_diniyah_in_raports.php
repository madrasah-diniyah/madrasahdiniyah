<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ejaan nama kitab disamakan dengan template RAPORT KELAS VI. */
    private const RENAME = [
        'Idhohul Mubham' => 'Idohul Mubham',
        'Minhajul Mugits' => 'Minhatul Mugits',
    ];

    public function up(): void
    {
        $this->rename(self::RENAME);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::RENAME));
    }

    private function rename(array $peta): void
    {
        if (! Schema::hasTable('raports') || ! Schema::hasColumn('raports', 'mapel')) {
            return;
        }

        foreach ($peta as $lama => $baru) {
            // Lewati baris yang bentrok dengan nilai yang sudah memakai nama baru
            $sudahAda = DB::table('raports')->where('mapel', $baru)
                ->select('siswa_id', 'tahun_pelajaran')->get()
                ->map(fn ($r) => $r->siswa_id . '|' . $r->tahun_pelajaran)->all();

            foreach (DB::table('raports')->where('mapel', $lama)->get() as $r) {
                if (in_array($r->siswa_id . '|' . $r->tahun_pelajaran, $sudahAda, true)) {
                    continue;
                }
                DB::table('raports')->where('id', $r->id)->update(['mapel' => $baru]);
            }
        }
    }
};
