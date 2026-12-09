<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aturan: satu akun Wali Kelas = satu kelas, satu kelas = satu Wali Kelas.
 *
 * - "Satu kelas satu wali" sudah dijamin oleh kolom kelas.wali_user_id (satu nilai per baris).
 * - "Satu akun satu kelas" dijamin dengan UNIQUE index pada kelas.wali_user_id
 *   (NULL boleh berulang, jadi kelas tanpa wali tidak bermasalah).
 *
 * Data lama yang sudah terlanjur ganda TIDAK dihapus begitu saja: penugasan tambahan
 * disalin dulu ke tabel arsip `wali_kelas_penugasan_lama`, baru dilepas dari kelasnya.
 * Penugasan yang dipertahankan = kelas dengan urutan terkecil milik wali tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wali_kelas_penugasan_lama')) {
            Schema::create('wali_kelas_penugasan_lama', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('kelas_id');
                $table->string('keterangan')->nullable();
                $table->timestamp('dicatat_pada')->nullable();
            });
        }

        $ganda = DB::table('kelas')
            ->select('wali_user_id')
            ->whereNotNull('wali_user_id')
            ->groupBy('wali_user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('wali_user_id');

        foreach ($ganda as $userId) {
            $daftar = DB::table('kelas')
                ->where('wali_user_id', $userId)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get(['id', 'nama']);

            $dipertahankan = $daftar->first();

            foreach ($daftar->skip(1) as $k) {
                DB::table('wali_kelas_penugasan_lama')->insert([
                    'user_id' => $userId,
                    'kelas_id' => $k->id,
                    'keterangan' => "Penugasan ganda dilepas otomatis; penugasan yang dipertahankan: {$dipertahankan->nama}",
                    'dicatat_pada' => now(),
                ]);
                DB::table('kelas')->where('id', $k->id)->update(['wali_user_id' => null]);
            }
        }

        if (! $this->indexAda()) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->unique('wali_user_id', 'kelas_wali_user_id_unique');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexAda()) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropUnique('kelas_wali_user_id_unique');
            });
        }

        // Kembalikan penugasan yang dilepas (hanya jika kelasnya masih tanpa wali).
        if (Schema::hasTable('wali_kelas_penugasan_lama')) {
            foreach (DB::table('wali_kelas_penugasan_lama')->get() as $r) {
                DB::table('kelas')->where('id', $r->kelas_id)->whereNull('wali_user_id')->update(['wali_user_id' => $r->user_id]);
            }
            Schema::drop('wali_kelas_penugasan_lama');
        }
    }

    private function indexAda(): bool
    {
        try {
            foreach (Schema::getIndexes('kelas') as $idx) {
                if (($idx['name'] ?? null) === 'kelas_wali_user_id_unique') {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }
};
