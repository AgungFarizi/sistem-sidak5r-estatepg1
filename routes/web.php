<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KabagController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PerpanjanganController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PublicTindakLanjutController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\TemuanController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('portal'))->name('portal');
Route::get('/portal-sistem', fn () => view('portal'))->name('portal.system');

// Halaman PIC (tanpa login, memakai link unik)
Route::get('/t/{token}', [PublicTindakLanjutController::class, 'show'])->name('pic.show');
Route::post('/t/{token}', [PublicTindakLanjutController::class, 'store'])->middleware('throttle:20,1')->name('pic.store');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Nilai 5R manual (1-5) per lokasi: mandor menilai, peran lain hanya melihat
    Route::redirect('/skor-5r', '/penilaian');
    Route::get('/penilaian', [PenilaianController::class, 'index'])->name('penilaian.index');
    Route::middleware(RoleMiddleware::class . ':mandor')->group(function () {
        Route::get('/penilaian/buat', [PenilaianController::class, 'create'])->name('penilaian.create');
        Route::post('/penilaian', [PenilaianController::class, 'store'])->name('penilaian.store');
    });
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');

    Route::get('/temuan', [TemuanController::class, 'index'])->name('temuan.index');
    Route::get('/temuan/export', [TemuanController::class, 'export'])->name('temuan.export');
    Route::get('/temuan/laporan-foto', [TemuanController::class, 'laporanFoto'])
        ->middleware(RoleMiddleware::class . ':admin,mandor,kabag')
        ->name('temuan.laporan-foto');
    Route::middleware(RoleMiddleware::class . ':mandor')->group(function () {
        Route::get('/temuan/buat', [TemuanController::class, 'create'])->name('temuan.create');
        Route::post('/temuan', [TemuanController::class, 'store'])->name('temuan.store');
    });
    Route::get('/temuan/{temuan}', [TemuanController::class, 'show'])->name('temuan.show');
    Route::post('/temuan/{temuan}/verifikasi', [TemuanController::class, 'verifikasi'])->name('temuan.verifikasi');

    Route::middleware(RoleMiddleware::class . ':kabag')->prefix('/temuan/{temuan}/kabag')->name('kabag.')->group(function () {
        Route::post('/perintah', [KabagController::class, 'perintah'])->name('perintah');
        Route::post('/ganti-pic', [KabagController::class, 'gantiPic'])->name('ganti-pic');
        Route::post('/upload', [KabagController::class, 'upload'])->name('upload');
        Route::post('/perpanjangan', [KabagController::class, 'ajukanPerpanjangan'])->name('perpanjangan');
    });

    Route::middleware(RoleMiddleware::class . ':admin')->prefix('/admin')->group(function () {
        Route::get('/perpanjangan', [PerpanjanganController::class, 'index'])->name('perpanjangan.index');
        Route::post('/perpanjangan/{perpanjangan}', [PerpanjanganController::class, 'putuskan'])->name('perpanjangan.putuskan');
        Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
        Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

        Route::get('/master/{entity}', [MasterController::class, 'index'])->name('master.index');
        Route::post('/master/{entity}', [MasterController::class, 'store'])->name('master.store');
        Route::post('/master/{entity}/{id}', [MasterController::class, 'update'])->name('master.update');
        Route::delete('/master/{entity}/{id}', [MasterController::class, 'destroy'])->name('master.destroy');
    });
});
