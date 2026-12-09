<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KabagController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProgresController;
use App\Http\Controllers\PublicTindakLanjutController;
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
    Route::get('/progres', [ProgresController::class, 'index'])
        ->middleware(RoleMiddleware::class.':admin,mandor,kabag')
        ->name('progres.index');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');

    Route::middleware(RoleMiddleware::class.':mandor')->group(function () {
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/export', [AuditController::class, 'export'])->name('audit.export');
        Route::post('/audit', [AuditController::class, 'store'])->name('audit.store');
        Route::delete('/audit/{audit}', [AuditController::class, 'destroy'])->name('audit.destroy');

        Route::get('/audit/dipping', [AuditController::class, 'dippingIndex'])->name('audit.dipping.index');
        Route::get('/audit/dipping/export', [AuditController::class, 'dippingExport'])->name('audit.dipping.export');
        Route::post('/audit/dipping', [AuditController::class, 'dippingStore'])->name('audit.dipping.store');
        Route::delete('/audit/dipping/{audit}', [AuditController::class, 'dippingDestroy'])->name('audit.dipping.destroy');

        Route::get('/audit/office', [AuditController::class, 'officeIndex'])->name('audit.office.index');
        Route::get('/audit/office/export', [AuditController::class, 'officeExport'])->name('audit.office.export');
        Route::post('/audit/office', [AuditController::class, 'officeStore'])->name('audit.office.store');
        Route::delete('/audit/office/{audit}', [AuditController::class, 'officeDestroy'])->name('audit.office.destroy');

        Route::get('/audit/field-support', [AuditController::class, 'fieldSupportIndex'])->name('audit.field-support.index');
        Route::get('/audit/field-support/export', [AuditController::class, 'fieldSupportExport'])->name('audit.field-support.export');
        Route::post('/audit/field-support', [AuditController::class, 'fieldSupportStore'])->name('audit.field-support.store');
        Route::delete('/audit/field-support/{audit}', [AuditController::class, 'fieldSupportDestroy'])->name('audit.field-support.destroy');

        Route::get('/audit/workshop', [AuditController::class, 'workshopIndex'])->name('audit.workshop.index');
        Route::get('/audit/workshop/export', [AuditController::class, 'workshopExport'])->name('audit.workshop.export');
        Route::post('/audit/workshop', [AuditController::class, 'workshopStore'])->name('audit.workshop.store');
        Route::delete('/audit/workshop/{audit}', [AuditController::class, 'workshopDestroy'])->name('audit.workshop.destroy');
    });

    Route::get('/temuan', [TemuanController::class, 'index'])->name('temuan.index');
    Route::get('/temuan/laporan-foto', [TemuanController::class, 'laporanFoto'])
        ->middleware(RoleMiddleware::class.':admin,mandor,kabag')
        ->name('temuan.laporan-foto');
    Route::middleware(RoleMiddleware::class.':mandor')->group(function () {
        Route::get('/temuan/buat', [TemuanController::class, 'create'])->name('temuan.create');
        Route::post('/temuan', [TemuanController::class, 'store'])->name('temuan.store');
    });
    Route::get('/temuan/{temuan}', [TemuanController::class, 'show'])->name('temuan.show');
    Route::post('/temuan/{temuan}/verifikasi', [TemuanController::class, 'verifikasi'])->name('temuan.verifikasi');

    Route::middleware(RoleMiddleware::class.':kabag')->prefix('/temuan/{temuan}/kabag')->name('kabag.')->group(function () {
        Route::post('/perintah', [KabagController::class, 'perintah'])->name('perintah');
        Route::post('/ganti-pic', [KabagController::class, 'gantiPic'])->name('ganti-pic');
        Route::post('/upload', [KabagController::class, 'upload'])->name('upload');
    });

    Route::middleware(RoleMiddleware::class.':admin')->prefix('/admin')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
        Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

        Route::get('/master/{entity}', [MasterController::class, 'index'])->name('master.index');
        Route::post('/master/{entity}', [MasterController::class, 'store'])->name('master.store');
        Route::post('/master/{entity}/{id}', [MasterController::class, 'update'])->name('master.update');
        Route::delete('/master/{entity}/{id}', [MasterController::class, 'destroy'])->name('master.destroy');
    });
});
