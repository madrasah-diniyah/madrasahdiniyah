<?php

use App\Models\Kelas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->string('tingkat', 30);
                $table->string('rombel', 5);
                $table->string('jenis_kelamin', 10);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();

                $table->unique(['tingkat', 'rombel']);
            });
        }

        Schema::table('siswas', function (Blueprint $table) {
            if (! Schema::hasColumn('siswas', 'kelas_id')) {
                $table->foreignId('kelas_id')->nullable()->after('rombel')
                    ->constrained('kelas')->restrictOnDelete();
            }
            if (! Schema::hasColumn('siswas', 'jenis_kelamin')) {
                $table->string('jenis_kelamin', 10)->nullable()->after('nama');
            }
        });

        Schema::table('siswas', function (Blueprint $table) {
            $table->string('wali_kelas')->nullable()->change();
        });

        $now = now();
        foreach (Kelas::TINGKAT_LIST as $i => $tingkat) {
            foreach (['A', 'B'] as $rombel) {
                $nama = "{$tingkat} {$rombel}";
                if (DB::table('kelas')->where('nama', $nama)->exists()) {
                    continue;
                }
                DB::table('kelas')->insert([
                    'nama' => $nama,
                    'tingkat' => $tingkat,
                    'rombel' => $rombel,
                    'jenis_kelamin' => Kelas::jenisDariRombel($rombel),
                    'urutan' => ($i + 1) * 10 + ($rombel === 'A' ? 1 : 2),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (DB::table('kelas')->get() as $k) {
            DB::table('siswas')
                ->whereNull('kelas_id')
                ->where('kelas', $k->tingkat)
                ->where('rombel', $k->rombel)
                ->update(['kelas_id' => $k->id, 'jenis_kelamin' => DB::raw("COALESCE(jenis_kelamin, '{$k->jenis_kelamin}')")]);
        }
    }

    public function down(): void
    {
        Schema::table('siswas', function (Blueprint $table) {
            if (Schema::hasColumn('siswas', 'kelas_id')) {
                $table->dropConstrainedForeignId('kelas_id');
            }
            if (Schema::hasColumn('siswas', 'jenis_kelamin')) {
                $table->dropColumn('jenis_kelamin');
            }
        });
        Schema::dropIfExists('kelas');
    }
};
