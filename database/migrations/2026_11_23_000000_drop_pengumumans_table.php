<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// Fitur Pengumuman dihapus: buang tabelnya juga.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pengumumans');
    }

    public function down(): void
    {
        // Tidak dikembalikan (fitur sudah dihapus).
    }
};
