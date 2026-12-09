<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (! Schema::hasColumn('kelas', 'wali_user_id')) {
                $table->foreignId('wali_user_id')->nullable()->after('urutan')
                    ->constrained('users')->nullOnDelete();
            }
        });

        // Isi awal: bila nama wali yang tertulis di siswa sama dengan nama sebuah akun, pakai akun itu.
        foreach (DB::table('kelas')->get() as $k) {
            $nama = DB::table('siswas')
                ->where('kelas_id', $k->id)
                ->whereNotNull('wali_kelas')
                ->where('wali_kelas', '!=', '')
                ->select('wali_kelas', DB::raw('COUNT(*) as total'))
                ->groupBy('wali_kelas')
                ->orderByDesc('total')
                ->value('wali_kelas');

            if (! $nama) {
                continue;
            }
            $userId = DB::table('users')->where('name', $nama)->value('id');
            if ($userId) {
                DB::table('kelas')->where('id', $k->id)->update(['wali_user_id' => $userId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (Schema::hasColumn('kelas', 'wali_user_id')) {
                $table->dropConstrainedForeignId('wali_user_id');
            }
        });
    }
};
