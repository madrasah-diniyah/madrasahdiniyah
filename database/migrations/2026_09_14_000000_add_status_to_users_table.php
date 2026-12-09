<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kolom username & role diasumsikan sudah ada di database (dipakai oleh
     * AuthController & User::isAdmin() yang sudah berjalan). Kita cek dulu
     * dengan hasColumn supaya migration ini aman dijalankan tanpa error
     * "column already exists", dan hanya benar-benar menambah kolom yang
     * memang belum ada.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique()->after('name');
            }

            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('admin')->after('email');
            }

            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('Aktif')->after('role');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Hanya kolom 'status' yang kita drop di sini, karena itu satu-satunya
     * kolom yang pasti ditambahkan oleh migration ini. Kolom username/role
     * tidak di-drop supaya tidak merusak data yang mungkin sudah ada
     * sebelum migration ini dijalankan.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
