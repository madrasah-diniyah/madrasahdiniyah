<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();
        });

        $now = now();
        foreach (["Al-Miftah Lil ‘Ulum", 'Musyawarah', "Qiro’atul Qur’an", "Qiro’atul Kutub", 'Muhafadzoh'] as $i => $nama) {
            DB::table('jenis_kegiatans')->insert(['nama' => $nama, 'urutan' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        Schema::create('nilai_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('jenis_kegiatan_id')->constrained('jenis_kegiatans')->restrictOnDelete();
            $table->unsignedTinyInteger('nilai');
            $table->string('predikat', 2);
            $table->string('keterangan')->nullable();
            $table->string('tahun_pelajaran', 20);
            $table->timestamps();

            $table->unique(['siswa_id', 'jenis_kegiatan_id', 'tahun_pelajaran'], 'nilai_kegiatan_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_kegiatans');
        Schema::dropIfExists('jenis_kegiatans');
    }
};
