<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SiswaAngkatanController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\RaportController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\NilaiKegiatanController;
use App\Http\Controllers\KeaktifanController;
use App\Http\Controllers\JenisKegiatanController;
use App\Http\Controllers\CetakRaportController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/siswa/cari', [SiswaAngkatanController::class, 'cari'])->name('siswa.cari');
    Route::get('/siswa/export', [SiswaAngkatanController::class, 'export'])->name('siswa.export');
    Route::middleware('role.admin')->group(function () {
        Route::get('/siswa/import-angkatan', [SiswaAngkatanController::class, 'form'])->name('siswa.import-angkatan');
        Route::get('/siswa/import-angkatan/template', [SiswaAngkatanController::class, 'template'])->name('siswa.import-angkatan.template');
        Route::post('/siswa/import-angkatan/preview', [SiswaAngkatanController::class, 'preview'])->name('siswa.import-angkatan.preview');
        Route::post('/siswa/import-angkatan/simpan', [SiswaAngkatanController::class, 'commit'])->name('siswa.import-angkatan.commit');

        Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
        Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
        Route::post('/kelas/wali', [KelasController::class, 'updateWali'])->name('kelas.wali');
        Route::put('/kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
        Route::delete('/kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
    });
    Route::delete('/siswa/bulk-destroy', [SiswaController::class, 'bulkDestroy'])->name('siswa.bulk-destroy');
    Route::get('/siswa/import/template', [SiswaController::class, 'importTemplate'])->name('siswa.import.template');
    Route::post('/siswa/import', [SiswaController::class, 'import'])->name('siswa.import');
    Route::resource('siswa', SiswaController::class)->except(['show', 'create', 'edit']);

    Route::get('/raport/input', [RaportController::class, 'input'])->name('raport.input');
    Route::post('/raport/input', [RaportController::class, 'storeInput'])->name('raport.input.store');
    Route::get('/raport/nilai/{siswa}', [RaportController::class, 'nilai'])->name('raport.input.nilai');
    Route::get('/raport/import/template', [RaportController::class, 'importTemplate'])->name('raport.import.template');
    Route::post('/raport/import', [RaportController::class, 'import'])->name('raport.import');
    Route::get('/raport/data', [RaportController::class, 'data'])->name('raport.data');
    Route::get('/raport/{siswa}', [RaportController::class, 'show'])->name('raport.show');
    Route::delete('/raport/hapus/terpilih', [RaportController::class, 'bulkDestroy'])->name('raport.bulk-destroy');
    Route::delete('/raport/hapus/kelas', [RaportController::class, 'destroyKelas'])->name('raport.destroy-kelas');
    Route::delete('/raport/{siswa}', [RaportController::class, 'destroy'])->name('raport.destroy');

    Route::get('/nilai-kegiatan', [NilaiKegiatanController::class, 'index'])->name('nilai-kegiatan.index');
    Route::get('/nilai-kegiatan/siswa/{siswa}', [NilaiKegiatanController::class, 'nilaiSiswa'])->name('nilai-kegiatan.siswa');
    Route::delete('/nilai-kegiatan/siswa/{siswa}', [NilaiKegiatanController::class, 'destroySiswa'])->name('nilai-kegiatan.destroy-siswa');
    Route::get('/nilai-kegiatan/template', [NilaiKegiatanController::class, 'template'])->name('nilai-kegiatan.template');
    Route::post('/nilai-kegiatan/import', [NilaiKegiatanController::class, 'importPreview'])->name('nilai-kegiatan.import');
    Route::post('/nilai-kegiatan/import/simpan', [NilaiKegiatanController::class, 'importCommit'])->name('nilai-kegiatan.import.commit');
    Route::post('/nilai-kegiatan', [NilaiKegiatanController::class, 'store'])->name('nilai-kegiatan.store');
    Route::put('/nilai-kegiatan/{nilaiKegiatan}', [NilaiKegiatanController::class, 'update'])->name('nilai-kegiatan.update');
    Route::delete('/nilai-kegiatan/{nilaiKegiatan}', [NilaiKegiatanController::class, 'destroy'])->name('nilai-kegiatan.destroy');
    Route::post('/jenis-kegiatan', [JenisKegiatanController::class, 'store'])->name('jenis-kegiatan.store');
    Route::put('/jenis-kegiatan/{jenisKegiatan}', [JenisKegiatanController::class, 'update'])->name('jenis-kegiatan.update');
    Route::delete('/jenis-kegiatan/{jenisKegiatan}', [JenisKegiatanController::class, 'destroy'])->name('jenis-kegiatan.destroy');
    Route::get('/keaktifan', [KeaktifanController::class, 'index'])->name('keaktifan.index');
    Route::post('/keaktifan/absen', [KeaktifanController::class, 'simpanAbsen'])->name('keaktifan.absen');
    Route::get('/keaktifan/data', [KeaktifanController::class, 'data'])->name('keaktifan.data');
    Route::delete('/keaktifan/{keaktifan}', [KeaktifanController::class, 'destroy'])->name('keaktifan.destroy');

    Route::middleware('role.admin')->group(function () {
        Route::get('/cetak', [CetakRaportController::class, 'index'])->name('cetak.index');
        Route::get('/cetak/pdf', [CetakRaportController::class, 'pdf'])->name('cetak.pdf');
        Route::get('/cetak/pdf-semua', [CetakRaportController::class, 'pdfSemua'])->name('cetak.pdf.semua');
    });

    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update')->middleware('role.admin');

    Route::middleware('role.admin')->group(function () {
        Route::get('/akun', [AccountController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AccountController::class, 'store'])->name('akun.store');
        Route::put('/akun/{akun}', [AccountController::class, 'update'])->name('akun.update');
        Route::delete('/akun/{akun}', [AccountController::class, 'destroy'])->name('akun.destroy');
    });
});
