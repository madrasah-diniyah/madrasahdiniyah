<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturans', function (Blueprint $table) {
            $table->unsignedTinyInteger('kkm')->default(70)->after('tahun_pelajaran');
            $table->string('tanggal_raport')->nullable()->after('kkm');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturans', function (Blueprint $table) {
            $table->dropColumn(['kkm', 'tanggal_raport']);
        });
    }
};
